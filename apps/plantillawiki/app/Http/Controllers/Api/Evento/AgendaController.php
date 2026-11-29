<?php

namespace App\Http\Controllers\Api\Evento;

use App\Http\Controllers\Controller;
use App\Models\Carrera;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AgendaController extends Controller
{
    public function index()
    {
        $activities = DB::table('event_activities as a')->join('events as e', 'a.event_id', '=', 'e.id')
            ->where('e.estado', true)->select('a.*')
            ->selectSub(DB::table('activity_registrations')->selectRaw('count(*)')->whereColumn('activity_id', 'a.id'), 'registered')
            ->orderBy('activity_date')->orderBy('starts')->orderBy('a.id')->get();
        return response()->json([
            'activities' => $activities,
            'editions' => Event::where('estado', true)->orderByDesc('is_active')->orderByDesc('start_date')->get(['id','cicle_name','start_date']),
            'careers' => Carrera::where('estado', true)->orderBy('name')->get(['id','name']),
        ]);
    }

    public function save(Request $request, ?int $id = null)
    {
        abort_unless($request->user()->hasAnyRole(['admin','coordinador']) || $request->user()->can('academic_manage'), 403);
        $data = $request->validate([
            'event_id' => ['nullable','integer',Rule::exists('events','id')->where('estado',true)],
            'carrera_id' => 'nullable|integer|exists:carreras,id',
            'title'=>'required|string|max:150', 'kind'=>'required|string|max:60',
            'activity_date'=>'required|date_format:Y-m-d', 'starts'=>'required|date_format:H:i',
            'ends'=>'required|date_format:H:i|after:starts',
            'modality'=>['required',Rule::in(['Presencial','Virtual','Híbrida'])],
            'venue'=>'nullable|string|max:250', 'description'=>'nullable|string|max:5000',
            'speaker'=>'required|string|max:150', 'capacity'=>'required|integer|min:1|max:100000',
            'preregistration'=>'required|boolean', 'certificate'=>'required|boolean',
            'status'=>['required',Rule::in(['Confirmado','Pendiente','Sin sala'])],
            'material'=>'nullable|file|mimes:png,jpg,jpeg,pdf|max:15360',
        ]);
        unset($data['material']);
        $path = $request->file('material')?->store('agenda','local');
        abort_if($path === false, 500);
        $old = null;
        try {
            $result = DB::transaction(function () use ($request,$id,$data,$path,&$old) {
                if (empty($data['event_id'])) {
                    DB::statement('LOCK TABLE events IN SHARE ROW EXCLUSIVE MODE');
                    $edition = Event::where('estado',true)->orderByDesc('is_active')->orderByDesc('start_date')->first();
                    $edition ??= Event::create(['coordinador_id'=>$request->user()->id,'cicle_name'=>'FESOL 2026','start_date'=>$data['activity_date'],'is_active'=>true]);
                    $data['event_id'] = $edition->id;
                }
                if ($path) $data['material'] = $path;
                if (!$id) return DB::table('event_activities')->insertGetId($data);
                $row = DB::table('event_activities')->where('id',$id)->lockForUpdate()->first();
                abort_unless($row,404);
                abort_if(DB::table('activity_registrations')->where('activity_id',$id)->count() > $data['capacity'],422,'El cupo es inferior al número de inscritos.');
                if ($path) $old = $row->material;
                DB::table('event_activities')->where('id',$id)->update($data);
                return $id;
            });
        } catch (\Throwable $e) {
            if ($path) Storage::disk('local')->delete($path);
            throw $e;
        }
        if ($old) Storage::disk('local')->delete($old);
        return response()->json(['id'=>$result],$id ? 200 : 201);
    }

    public function material(int $id)
    {
        $path = DB::table('event_activities')->where('id',$id)->value('material');
        abort_unless($path && Storage::disk('local')->exists($path),404);
        return Storage::disk('local')->download($path,'material-de-apoyo.'.pathinfo($path,PATHINFO_EXTENSION));
    }
}
