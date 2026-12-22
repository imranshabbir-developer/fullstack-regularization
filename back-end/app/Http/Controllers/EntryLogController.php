<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\User;
use App\Services\WorkflowService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Entry logs for the Chairman and the System Administrator.
 */
class EntryLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->hasRole('CHAIRMAN', 'SYSTEM_ADMIN'), 403, __('Entry logs are available to the Chairman and the System Administrator.'));

        $applicationId = $request->integer('application') ?: null;
        $userId = $request->integer('user') ?: null;
        $event = trim($request->string('event')->toString());

        $audit = DB::table('audit_logs')
            ->when($applicationId, fn ($q) => $q->where('application_id', $applicationId))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($event !== '', fn ($q) => $q->where('event', $event))
            ->orderByDesc('created_at')
            ->limit(2000)
            ->get()
            ->map(fn ($log) => (object) [
                'source' => 'audit',
                'id' => $log->id,
                'when' => $log->created_at,
                'user_id' => $log->user_id,
                'user_name' => $log->user_name,
                'user_role' => $log->user_role,
                'event' => $log->event,
                'application_id' => $log->application_id,
                'record' => trim(($log->table_name ?? class_basename((string) $log->auditable_type)) . ($log->auditable_id ? ' #' . $log->auditable_id : '')),
                'description' => $log->description,
                'old_values' => $log->old_values,
                'new_values' => $log->new_values,
                'ip_address' => $log->ip_address,
            ]);

        $history = collect();
        if ($event === '' || $event === 'status') {
            $history = DB::table('application_status_history as h')
                ->leftJoin('users as u', 'u.id', '=', 'h.actor_id')
                ->when($applicationId, fn ($q) => $q->where('h.application_id', $applicationId))
                ->when($userId, fn ($q) => $q->where('h.actor_id', $userId))
                ->orderByDesc('h.occurred_at')
                ->limit(2000)
                ->get(['h.*', 'u.name as actor_name'])
                ->map(fn ($h) => (object) [
                    'source' => 'status',
                    'id' => $h->id,
                    'when' => $h->occurred_at,
                    'user_id' => $h->actor_id,
                    'user_name' => $h->actor_name,
                    'user_role' => $h->actor_role,
                    'event' => 'status',
                    'application_id' => $h->application_id,
                    'record' => __('Status') . ': ' . ($h->from_status ? __(WorkflowService::LABELS[$h->from_status] ?? $h->from_status) . ' → ' : '')
                        . __(WorkflowService::LABELS[$h->to_status] ?? $h->to_status),
                    'description' => trim(($h->action ? $h->action . '. ' : '') . (string) $h->remarks),
                    'old_values' => $h->from_status ? json_encode(['status' => $h->from_status]) : null,
                    'new_values' => json_encode(['status' => $h->to_status, 'action' => $h->action]),
                    'ip_address' => $h->ip_address,
                ]);
        }

        /** @var Collection $all */
        $all = $audit->concat($history)->sortByDesc(fn ($row) => Carbon::parse($row->when)->timestamp)->values();

        $applicationNumbers = Application::withTrashed()
            ->whereIn('id', $all->pluck('application_id')->filter()->unique())
            ->pluck('application_no', 'id');

        $page = max(1, $request->integer('page', 1));
        $perPage = 25;
        $logs = new LengthAwarePaginator(
            $all->forPage($page, $perPage)->values(),
            $all->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $events = DB::table('audit_logs')->select('event')->distinct()->orderBy('event')->pluck('event')
            ->push('status')->unique()->values();

        return view('admin.audit', [
            'logs' => $logs,
            'events' => $events,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'filters' => [
                'event' => $event,
                'user' => $userId,
                'application' => $applicationId,
            ],
            'applications' => Application::orderByDesc('id')->limit(500)->get(['id', 'application_no']),
            'applicationNumbers' => $applicationNumbers,
            'logins' => DB::table('login_attempts')->orderByDesc('attempted_at')->limit(25)->get(),
            'audience' => $user->hasRole('CHAIRMAN') ? __('Chairman') : __('System Administrator'),
        ]);
    }
}
