<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Organisation;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function organisation(Request $request, Organisation $organisation): Response
    {
        Gate::authorize('view', $organisation);

        return Inertia::render('AuditLog', [
            'organization' => $organisation->only('id', 'name', 'slug'),
            'entries' => $this->entries(AuditLog::query()->where('organisation_id', $organisation->id)),
        ]);
    }

    public function project(Request $request, Organisation $organisation, Project $project): Response
    {
        Gate::authorize('view', $project);

        return Inertia::render('AuditLog', [
            'organization' => $organisation->only('id', 'name', 'slug'),
            'project' => $project->only('id', 'name'),
            'entries' => $this->entries(AuditLog::query()->where('organisation_id', $organisation->id)->where(function (Builder $query) use ($project): void {
                $query->where(fn (Builder $query) => $query->where('subject_type', Project::class)->where('subject_id', $project->id))
                    ->orWhere('metadata->project_id', $project->id)
                    ->orWhereIn('metadata->environment_id', $project->environments()->select('id'));
            })),
        ]);
    }

    /**
     * @param  Builder<AuditLog>  $query
     * @return array<int, array{id: string, action: string, actor: ?string, subject: ?string, created_at: string}>
     */
    private function entries(Builder $query): array
    {
        return $query->with('actor:id,name')->latest()->limit(100)->get()
            ->map(fn (AuditLog $entry): array => [
                'id' => $entry->id,
                'action' => $entry->event,
                'actor' => $entry->actor?->name,
                'subject' => $entry->subject_type ? class_basename($entry->subject_type) : null,
                'created_at' => $entry->created_at->toISOString(),
            ])->all();
    }
}
