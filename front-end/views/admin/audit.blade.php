@extends('layouts.app')

@section('title', __('Entry logs'))
@section('heading', __('Entry logs'))

@section('content')

<div class="page-head">
    <h1>{{ __('Entry logs') }} — {{ $audience }}</h1>
    <p class="lede">
        {{ __('A record of who made each entry, amendment and status change. Entries cannot be edited or deleted from this screen.') }}
    </p>
</div>

<div class="card">
    <div class="card-head"><h3>{{ __(':count entries', ['count' => number_format($logs->total())]) }}</h3></div>
    <div class="card-body tight">
        <form method="GET" action="{{ route('admin.audit') }}" class="flex flex-wrap items-end gap-3">
            <div class="field mb-0 min-w-[160px]">
                <label for="event">{{ __('Event') }}</label>
                <select id="event" name="event" class="select">
                    <option value="">{{ __('All events') }}</option>
                    @foreach ($events as $e)
                        <option value="{{ $e }}" @selected(($filters['event'] ?? '') === $e)>{{ __(ucfirst(str_replace('_', ' ', $e ?? ''))) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field mb-0 min-w-[180px]">
                <label for="user">{{ __('User') }}</label>
                <select id="user" name="user" class="select">
                    <option value="">{{ __('Everyone') }}</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((int) ($filters['user'] ?? 0) === (int) $u->id)>{{ __($u->name) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field mb-0 min-w-[220px]">
                <label for="application">{{ __('Application') }}</label>
                <select id="application" name="application" class="select">
                    <option value="">{{ __('All applications') }}</option>
                    @foreach ($applications as $app)
                        <option value="{{ $app->id }}" @selected((int) ($filters['application'] ?? 0) === (int) $app->id)>{{ $app->application_no }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary btn-sm" type="submit">{{ __('Apply') }}</button>
            <a class="btn btn-ghost btn-sm" href="{{ route('admin.audit') }}">{{ __('Reset') }}</a>
        </form>
    </div>

    @if ($logs->isEmpty())
        <div class="empty">
            @include('partials.icon', ['name' => 'shield'])
            <p class="mb-0">{{ __('No entries match these filters.') }}</p>
        </div>
    @else
        <div class="table-wrap border-0 rounded-none">
            <table class="data">
                <thead>
                <tr>
                    <th>{{ __('When') }}</th>
                    <th>{{ __('Who') }}</th>
                    <th>{{ __('Event') }}</th>
                    <th>{{ __('Application') }}</th>
                    <th>{{ __('Record') }}</th>
                    <th>{{ __('Detail') }}</th>
                    <th>IP</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($logs as $log)
                    @php
                        $old = json_decode((string) $log->old_values, true);
                        $new = json_decode((string) $log->new_values, true);
                    @endphp
                    <tr>
                        <td class="nowrap">{{ \Illuminate\Support\Carbon::parse($log->when)->translatedFormat('d-m-Y H:i') }}</td>
                        <td>
                            {{ $log->user_name ? __($log->user_name) : __('System') }}
                            @if ($log->user_role)
                                <div class="faint text-[.75rem]">
                                    {{ __(ucwords(strtolower(str_replace('_', ' ', $log->user_role)))) }}
                                </div>
                            @endif
                        </td>
                        <td><span class="badge badge-neutral">{{ __(ucfirst(str_replace('_', ' ', $log->event ?? ''))) }}</span></td>
                        <td class="text-[.8rem]">
                            @if ($log->application_id && isset($applicationNumbers[$log->application_id]))
                                <a href="{{ route('applications.show', $log->application_id) }}">{{ $applicationNumbers[$log->application_id] }}</a>
                                <div><a class="faint text-[.75rem]" href="{{ route('admin.audit', ['application' => $log->application_id]) }}">{{ __('Logs of this entry') }}</a></div>
                            @else
                                —
                            @endif
                        </td>
                        <td class="text-[.8rem]">{{ $log->record ?: '—' }}</td>
                        <td class="text-[.82rem]">
                            <div>{{ $log->description }}</div>
                            @if (is_array($new) && $new !== [])
                                <details class="mt-1">
                                    <summary class="cursor-pointer">{{ __('View entered values') }}</summary>
                                    @foreach ($new as $field => $value)
                                        <div class="faint">
                                            @if (is_array($value) && array_key_exists('new', $value))
                                                {{ __(ucwords(str_replace('_', ' ', (string) $field))) }}:
                                                <span class="line-through">{{ is_scalar($value['old'] ?? null) || ($value['old'] ?? null) === null ? ($value['old'] ?? '—') : json_encode($value['old']) }}</span>
                                                &rarr; <strong>{{ is_scalar($value['new']) || $value['new'] === null ? ($value['new'] ?? '—') : json_encode($value['new']) }}</strong>
                                            @elseif (is_array($value))
                                                {{ __(ucwords(str_replace('_', ' ', (string) $field))) }}: {{ json_encode($value, JSON_UNESCAPED_UNICODE) }}
                                            @else
                                                {{ __(ucwords(str_replace('_', ' ', (string) $field))) }}:
                                                @if (is_array($old) && array_key_exists($field, $old) && (string) $old[$field] !== (string) $value)
                                                    <span class="line-through">{{ $old[$field] ?? '—' }}</span> &rarr;
                                                @endif
                                                <strong>{{ $value ?? '—' }}</strong>
                                            @endif
                                        </div>
                                    @endforeach
                                </details>
                            @endif
                        </td>
                        <td class="nowrap faint text-[.78rem]">{{ $log->ip_address }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="card-foot">{{ $logs->links() }}</div>
        @endif
    @endif
</div>

<div class="card">
    <div class="card-head"><h3>{{ __('Recent sign-in attempts') }}</h3></div>
    <div class="table-wrap border-0 rounded-none">
        <table class="data">
            <thead>
            <tr><th>{{ __('When') }}</th><th>{{ __('Identifier') }}</th><th>{{ __('Result') }}</th><th>{{ __('Reason') }}</th><th>IP</th></tr>
            </thead>
            <tbody>
            @forelse ($logins as $a)
                <tr>
                    <td class="nowrap">{{ \Illuminate\Support\Carbon::parse($a->attempted_at)->translatedFormat('d-m-Y H:i') }}</td>
                    <td class="text-[.82rem]">{{ $a->identifier }}</td>
                    <td>
                        <span class="badge badge-{{ $a->successful ? 'good' : 'danger' }}">
                            {{ $a->successful ? __('Success') : __('Failed') }}
                        </span>
                    </td>
                    <td class="faint text-[.8rem]">{{ $a->failure_reason ? __($a->failure_reason) : '—' }}</td>
                    <td class="nowrap faint text-[.78rem]">{{ $a->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="row-muted">{{ __('No sign-in attempts recorded.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
