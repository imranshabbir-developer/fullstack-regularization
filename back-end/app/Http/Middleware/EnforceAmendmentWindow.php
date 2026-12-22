<?php

namespace App\Http\Middleware;

use App\Services\AmendmentWindow;
use App\Services\EntryLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Removing a saved document or assessment entry after 3 working days is an
 * amendment. It is held for the Chairman instead of being applied.
 */
class EnforceAmendmentWindow
{
    public function __construct(private readonly AmendmentWindow $window)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $name = (string) $request->route()?->getName();

        $targets = [
            'documents.destroy' => ['action' => 'delete_document', 'parameter' => 'document', 'label' => 'Remove document'],
            'assessment.rates.destroy' => ['action' => 'delete_rate_input', 'parameter' => 'input', 'label' => 'Remove rate input'],
            'assessment.comparables.destroy' => ['action' => 'delete_comparable', 'parameter' => 'comparable', 'label' => 'Remove comparable property'],
        ];

        if (! $user || ! isset($targets[$name]) || $this->window->isExempt($user)) {
            return $next($request);
        }

        $target = $targets[$name];
        $model = $request->route()->parameter($target['parameter']);
        if (! is_object($model) || $this->window->isOpen($model->created_at)) {
            return $next($request);
        }

        $applicationId = $model->application_id ?? $model->round?->application_id ?? null;
        if (! $applicationId) {
            return $next($request);
        }

        $pending = DB::table('amendment_requests')
            ->where('application_id', $applicationId)
            ->where('action', $target['action'])
            ->where('status', 'PENDING')
            ->where('changes->record_id', $model->id)
            ->exists();

        if (! $pending) {
            $deadline = $this->window->deadline($model->created_at);
            DB::table('amendment_requests')->insert([
                'application_id' => $applicationId,
                'requested_by' => $user->id,
                'requester_name' => $user->name,
                'requester_role' => $user->primaryRole()?->code,
                'action' => $target['action'],
                'changes' => json_encode([
                    'record_id' => $model->id,
                    'label' => $target['label'],
                    'title' => $model->title ?? $model->property_description ?? $model->source_name ?? ('#' . $model->id),
                    'entered_at' => (string) $model->created_at,
                    'locked_after' => $deadline->toDateTimeString(),
                ], JSON_UNESCAPED_UNICODE),
                'reason' => $target['label'] . ' requested after the amendment period ended on ' . $deadline->format('d-m-Y') . '.',
                'status' => 'PENDING',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            EntryLogger::write(
                'amendment_requested',
                $target['label'] . ' was requested after the 3-working-day amendment period and sent to the Chairman.',
                $user,
                (int) $applicationId,
                $model->getTable(),
                (int) $model->id,
                auditableType: $model::class,
            );
        }

        return back()->with('warning', __(
            'This entry is locked because 3 working days have passed since it was saved. The requested change has been sent to the Chairman and will take place only if the Chairman allows it.'
        ));
    }
}
