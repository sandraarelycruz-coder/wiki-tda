<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Carrera;
use App\Models\Event;
use App\Models\Project;
use App\Models\WikiArticle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Datos reales para el resumen de administración de Wiki TDA.
 * No utiliza cifras de demostración ni requiere migraciones.
 */
class DashboardController extends Controller
{
    private const REVIEW_STATES = ['pending', 'pendiente', 'review', 'in_review', 'en_revision'];

    public function reviews(Request $request): JsonResponse
    {
        abort_unless($request->user()?->hasRole('admin') || $request->user()?->can('project_review'), 403);
        $projects = Project::query()->where('estado', true)->whereIn('status', self::REVIEW_STATES)
            ->select('projects.*')
            ->addSelect(['career_name'=>Carrera::select('name')->whereColumn('carreras.id','projects.carrera_id'),
                'edition_name'=>Event::select('cicle_name')->whereColumn('events.id','projects.event_id')])
            ->with(['eventSubject.carrera', 'eventSubject.event'])
            ->withCount(['members' => fn ($query) => $query->where('estado', true)])
            ->latest('created_at')->orderByDesc('id')->paginate(12);

        return response()->json($projects);
    }

    public function approve(Request $request, Project $project): JsonResponse
    {
        abort_unless($request->user()?->hasRole('admin') || $request->user()?->can('project_review'), 403);
        $updated = Project::whereKey($project->id)->where('estado', true)
            ->whereIn('status', self::REVIEW_STATES)->update(['status' => 'approved']);
        abort_unless($updated || ($project->fresh()?->status === 'approved'), 409);

        return response()->json(['status' => 'approved']);
    }
    public function summary(Request $request): JsonResponse
    {
        abort_unless($request->user()?->hasRole('admin'), 403);

        $nextEvent = Event::query()
            ->where('estado', true)
            ->whereDate('start_date', '>=', today())
            ->orderBy('start_date')
            ->first();

        // Si no hay uno futuro, mostrar el evento activo, si existe.
        $nextEvent ??= Event::query()
            ->where('estado', true)
            ->where('is_active', true)
            ->orderByDesc('start_date')
            ->first();

        $projects = Project::query()->where('estado', true);
        $articles = WikiArticle::query()->where('estado', true);

        $latestProjects = Project::query()
            ->with(['author:id,name', 'eventSubject.teacher'])
            ->where('estado', true)
            ->orderByDesc('updated_at')
            ->limit(30)
            ->get();

        $recentArticles = WikiArticle::query()
            ->with('author')
            ->where('estado', true)
            ->orderByDesc('updated_at')
            ->limit(30)
            ->get();

        $recentEvents = Event::query()
            ->with('coordinador')
            ->where('estado', true)
            ->orderByDesc('updated_at')
            ->limit(15)
            ->get();

        $recentCareers = Carrera::query()
            ->where('estado', true)
            ->orderByDesc('updated_at')
            ->limit(15)
            ->get();

        $activity = collect()
            ->concat($recentArticles->map(fn ($item) => $this->activity(
                'wiki-' . $item->id,
                $item->title,
                'Wiki',
                $item->author?->name,
                $item->is_published ? 'Publicado' : 'Borrador',
                $item->updated_at,
                '/wiki'
            )))
            ->concat($latestProjects->map(fn ($item) => $this->activity(
                'project-' . $item->id,
                $item->title,
                'Proyectos',
                $item->author?->name ?? $item->eventSubject?->teacher?->name,
                $this->projectStatus($item->status),
                $item->updated_at,
                '/proyecto'
            )))
            ->concat($recentEvents->map(fn ($item) => $this->activity(
                'event-' . $item->id,
                $item->cicle_name,
                'Eventos',
                $item->coordinador?->name,
                $item->is_active ? 'Activo' : 'Registrado',
                $item->updated_at,
                '/evento'
            )))
            ->concat($recentCareers->map(fn ($item) => $this->activity(
                'career-' . $item->id,
                $item->name,
                'Carreras',
                null,
                'Actualizada',
                $item->updated_at,
                '/carrera'
            )))
            ->filter(fn ($item) => $item['updated_at'] !== null)
            ->sortByDesc('updated_at')
            ->take(30)
            ->values();

        return response()->json([
            'data' => [
                'careers' => Carrera::query()->where('estado', true)->count(),
                'next_event' => $nextEvent ? [
                    'name' => $nextEvent->cicle_name,
                    'date' => $nextEvent->start_date?->toDateString(),
                    'active' => (bool) $nextEvent->is_active,
                ] : null,
                'projects' => $projects->count(),
                'projects_pending' => (clone $projects)->whereIn('status', self::REVIEW_STATES)->count(),
                'articles' => $articles->count(),
                'articles_draft' => (clone $articles)->where('is_published', false)->count(),
                'activity' => $activity,
                'recent_projects' => $latestProjects->take(10)->map(fn ($item) => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'status' => $this->projectStatus($item->status),
                ])->values(),
            ],
        ]);
    }

    private function activity(
        string $id,
        string $title,
        string $section,
        ?string $author,
        string $status,
        ?Carbon $updatedAt,
        string $route
    ): array {
        return [
            'id' => $id,
            'title' => $title,
            'section' => $section,
            'author' => $author ?: '—',
            'status' => $status,
            'updated_at' => $updatedAt?->toIso8601String(),
            'route' => $route,
        ];
    }

    private function projectStatus(?string $status): string
    {
        return match (strtolower((string) $status)) {
            'approved', 'aprobado', 'completed', 'complete' => 'Aprobado',
            'review', 'in_review', 'en_revision' => 'En revisión',
            'rejected', 'rechazado' => 'Rechazado',
            'pending', 'pendiente' => 'Pendiente',
            default => $status ?: 'Sin estado',
        };
    }
}
