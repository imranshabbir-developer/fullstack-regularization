@if (auth()->user()->hasRole('CHAIRMAN', 'SYSTEM_ADMIN'))
    @php
        $recentEntryLogs = \Illuminate\Support\Facades\DB::table('audit_logs')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();
        $recentStatusLogs = \Illuminate\Support\Facades\DB::table('application_status_history as h')
            ->leftJoin('users as u', 'u.id', '=', 'h.actor_id')
            ->leftJoin('applications as a', 'a.id', '=', 'h.application_id')
            ->orderByDesc('h.occurred_at')
            ->limit(8)
            ->get(['h.*', 'u.name as actor_name', 'a.application_no']);
        $pendingAmendmentCount = auth()->user()->hasRole('CHAIRMAN')
            ? \Illuminate\Support\Facades\DB::table('amendment_requests')->where('status', 'PENDING')->count()
            : 0;
    @endphp

    @if (auth()->user()->hasRole('CHAIRMAN'))
        <div class="card mt-[1.15rem]">
            <div class="card-head">
                <h3>{{ __('Amendment requests') }}</h3>
                <span class="badge badge-{{ $pendingAmendmentCount > 0 ? 'warn' : 'neutral' }}">
                    {{ __(':count pending', ['count' => $pendingAmendmentCount]) }}
                </span>
            </div>
            <div class="card-body">
                <p class="mb-3">
                    {{ __('Changes requested after the 3-working-day amendment period wait here for your decision.') }}
                </p>
                <a href="{{ route('amendments.index') }}" class="btn btn-primary btn-sm">{{ __('Review amendment requests') }}</a>
            </div>
        </div>
    @endif

    <div class="card mt-[1.15rem]">
        <div class="card-head">
            <h3>{{ __('Entry logs') }} — {{ auth()->user()->hasRole('CHAIRMAN') ? __('Chairman') : __('System Administrator') }}</h3>
            <a href="{{ route('admin.audit') }}" class="btn btn-outline btn-sm">{{ __('View all entry logs') }}</a>
        </div>

        @if ($recentEntryLogs->isEmpty() && $recentStatusLogs->isEmpty())
            <div class="empty">
                <p class="mb-0">{{ __('No entries have been recorded yet.') }}</p>
            </div>
        @else
            <div class="table-wrap border-0 rounded-none">
                <table class="data">
                    <thead>
                    <tr><th>{{ __('When') }}</th><th>{{ __('Who') }}</th><th>{{ __('Event') }}</th><th>{{ __('Detail') }}</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($recentEntryLogs as $log)
                        <tr>
                            <td class="nowrap">{{ \Illuminate\Support\Carbon::parse($log->created_at)->translatedFormat('d-m-Y H:i') }}</td>
                            <td>
                                {{ $log->user_name ? __($log->user_name) : __('System') }}
                                @if ($log->user_role)
                                    <div class="faint text-[.75rem]">{{ __(ucwords(strtolower(str_replace('_', ' ', $log->user_role)))) }}</div>
                                @endif
                            </td>
                            <td><span class="badge badge-neutral">{{ __(ucfirst(str_replace('_', ' ', $log->event ?? ''))) }}</span></td>
                            <td class="text-[.82rem]">
                                {{ $log->description }}
                                @if ($log->application_id)
                                    <div><a href="{{ route('admin.audit', ['application' => $log->application_id]) }}">{{ __('Logs of this entry') }}</a></div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    @foreach ($recentStatusLogs as $log)
                        <tr>
                            <td class="nowrap">{{ \Illuminate\Support\Carbon::parse($log->occurred_at)->translatedFormat('d-m-Y H:i') }}</td>
                            <td>
                                {{ $log->actor_name ? __($log->actor_name) : __('System') }}
                                @if ($log->actor_role)
                                    <div class="faint text-[.75rem]">{{ __(ucwords(strtolower(str_replace('_', ' ', $log->actor_role)))) }}</div>
                                @endif
                            </td>
                            <td><span class="badge badge-info">{{ __('Status') }}</span></td>
                            <td class="text-[.82rem]">
                                @if ($log->application_no)
                                    <a href="{{ route('applications.show', $log->application_id) }}">{{ $log->application_no }}</a>:
                                @endif
                                {{ $log->from_status ? __(\App\Services\WorkflowService::LABELS[$log->from_status] ?? $log->from_status) . ' → ' : '' }}{{ __(\App\Services\WorkflowService::LABELS[$log->to_status] ?? $log->to_status) }}
                                @if ($log->remarks) — {{ $log->remarks }} @endif
                                <div><a href="{{ route('admin.audit', ['application' => $log->application_id]) }}">{{ __('Logs of this entry') }}</a></div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endif
