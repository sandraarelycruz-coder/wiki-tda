<?php

namespace App\Http\Controllers\Api\Carrera;

use App\Http\Controllers\Controller;
use App\Models\Carrera;
use App\Models\WikiCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CatalogoController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'buscar' => 'nullable|string|max:150', 'facultad' => 'nullable|string|max:100',
            'estado' => ['nullable', Rule::in(['Activa', 'En revisión', 'Inactiva'])],
        ]);
        $query = Carrera::query()->select('carreras.*')
            ->selectSub(DB::table('projects')->leftJoin('event_subjects', 'projects.event_subject_id', '=', 'event_subjects.id')
                ->whereRaw('COALESCE(projects.carrera_id,event_subjects.carrera_id) = carreras.id')->where('projects.estado', true)->selectRaw('count(*)'), 'proyectos')
            ->selectSub(DB::table('wiki_articles')->where(function ($articles) {
                $articles->whereColumn('wiki_articles.carrera_id', 'carreras.id')
                    ->orWhere(fn ($legacy) => $legacy->whereNull('wiki_articles.carrera_id')
                        ->whereColumn('wiki_articles.category_id', 'carreras.wiki_category_id'));
            })
                ->where('estado', true)->selectRaw('count(*)'), 'articulos');
        if ($term = $filters['buscar'] ?? '') {
            $query->where(fn ($q) => $q->whereLike('name', "%$term%")->orWhereLike('code', "%$term%"));
        }
        if ($faculty = $filters['facultad'] ?? '') {
            $query->where('facultad', $faculty);
        }
        if ($state = $filters['estado'] ?? '') {
            $query->where('estado', $state !== 'Inactiva');
            if ($state !== 'Inactiva') $query->where('en_revision', $state === 'En revisión');
        }
        return response()->json(['listado' => $query->orderBy('name')->orderBy('id')->paginate(6),
            'facultades' => Carrera::whereNotNull('facultad')->distinct()->orderBy('facultad')->pluck('facultad')]);
    }

    public function save(Request $request, ?int $id = null)
    {
        abort_unless($request->user()->hasRole('admin') || $request->user()->can('academic_manage'), 403);
        $data = $request->validate([
            'name' => 'required|string|min:3|max:150',
            'code' => ['required','string','min:3','max:20',Rule::unique('carreras')->ignore($id)],
            'facultad' => 'nullable|string|max:100', 'referente' => 'nullable|string|max:150',
            'correo' => 'nullable|email|max:255', 'modalidad' => 'nullable|string|max:40',
            'semestres' => 'nullable|integer|min:1|max:40', 'descripcion' => 'nullable|string|max:5000',
            'situacion' => ['required', Rule::in(['Activa','Inactiva','En revisión'])],
            'visible_fesol' => 'required|boolean', 'wiki_habilitada' => 'required|boolean',
            'plan' => 'nullable|file|mimes:pdf|max:15360',
        ]);
        $newPath = $request->file('plan')?->store('planes', 'local');
        abort_if($newPath === false, 500);
        $oldPath = null;
        try {
            $career = DB::transaction(function () use ($data, $id, $newPath, &$oldPath) {
                $career = $id ? Carrera::lockForUpdate()->findOrFail($id) : new Carrera();
                $state = $data['situacion'];
                unset($data['situacion'], $data['plan']);
                $career->forceFill($data);
                $career->estado = $state !== 'Inactiva';
                $career->en_revision = $state === 'En revisión';
                if ($newPath) {
                    $oldPath = $career->plan_path;
                    $career->plan_path = $newPath;
                }
                $career->save();
                if ($career->wiki_habilitada && !$career->wiki_category_id) {
                    $category = WikiCategory::create(['name' => mb_substr($career->name, 0, 100),
                        'slug' => 'carrera-'. $career->id .'-'. \Illuminate\Support\Str::random(8)]);
                    $career->wiki_category_id = $category->id;
                    $career->save();
                }
                return $career;
            });
        } catch (\Throwable $error) {
            if ($newPath) Storage::disk('local')->delete($newPath);
            throw $error;
        }
        if ($oldPath) Storage::disk('local')->delete($oldPath);
        return response()->json($career, $id ? 200 : 201);
    }

    public function plan(Carrera $carrera)
    {
        abort_unless($carrera->plan_path && Storage::disk('local')->exists($carrera->plan_path), 404);
        return Storage::disk('local')->download($carrera->plan_path, 'plan-de-estudios.pdf');
    }
}
