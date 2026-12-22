@extends('layouts.app')

@section('title', __('Amendment requests'))
@section('heading', __('Amendment requests'))

@section('content')

@php
    $fieldLabels = [
        'full_name' => __('Name'), 'parentage_type' => __('Parentage'), 'parentage_name' => __('Parentage name'),
        'cnic' => __('CNIC'), 'contact' => __('Contact'), 'email' => __('Email'), 'postal_address' => __('Address'),
        'property_no' => __('Property no.'), 'sub_unit_no' => __('Sub-unit no.'), 'property_type' => __('Property type'),
        'usage_type' => __('Usage'), 'address' => __('Property address'), 'city' => __('City or town'),
        'khewat_no' => __('Khewat no.'), 'khatooni_no' => __('Khatooni no.'), 'khasra_no' => __('Khasra / Survey No.'),
        'survey_no' => __('Property Number'), 'street_no' => __('Street No.'), 'block_no' => __('Block No.'),
        'number_of_floors' => __('Number of floors'),
        'possession_description' => __('How possession began'), 'court_name' => __('Name of Court'),
        'judicial_reference' => __('Case reference'), 'judgment_gist' => __('Gist of Decision'),
    ];
    $groupLabels = [
        'applicant' => __('Applicant'),
        'property' => __('Property'),
        'possession' => __('Possession'),
    ];
    $statusLabels = [
        'PENDING' => __('Pending'),
        'APPROVED' => __('Allowed'),
        'REJECTED' => __('Not allowed'),
    ];
@endphp

<div class="page-head">
    <h1>{{ __('Amendment requests') }}</h1>
    <p class="lede">
        {{ __('Changes requested after the 3-working-day amendment period. A requested change takes place only after you allow it.') }}
    </p>
    <div class="inline-list mt-1">
        @foreach (['PENDING' => __('Pending'), 'APPROVED' => __('Allowed'), 'REJECTED' => __('Not allowed'), 'ALL' => __('All')] as $key => $label)
            <a href="{{ route('amendments.index', ['status' => $key]) }}"
               class="badge {{ $status === $key ? 'badge-info' : 'badge-neutral' }}">
                {{ $label }}
                @if ($key !== 'ALL') ({{ (int) ($counts[$key] ?? 0) }}) @endif
            </a>
        @endforeach
    </div>
</div>

@if ($requests->isEmpty())
    <div class="card">
        <div class="empty">
            @include('partials.icon', ['name' => 'check'])
            <p class="mb-0">{{ __('There are no amendment requests in this list.') }}</p>
        </div>
    </div>
@endif

@foreach ($requests as $item)
    @php $changes = json_decode((string) $item->changes, true) ?: []; @endphp
    <div class="card">
        <div class="card-head">
            <h3>
                <a href="{{ route('applications.show', $item->application_id) }}">{{ $item->application_no }}</a>
                @if ($item->applicant_name) — {{ $item->applicant_name }} @endif
            </h3>
            <span class="badge badge-{{ $item->status === 'PENDING' ? 'warn' : ($item->status === 'APPROVED' ? 'good' : 'danger') }}">
                {{ $statusLabels[$item->status] ?? $item->status }}
            </span>
        </div>
        <div class="card-body">
            <p class="mb-2 text-[.85rem]">
                <strong>{{ __('Requested by') }}:</strong>
                {{ $item->requester_name ? __($item->requester_name) : '—' }}
                @if ($item->requester_role)
                    ({{ __(ucwords(strtolower(str_replace('_', ' ', $item->requester_role)))) }})
                @endif
                &middot; {{ \Illuminate\Support\Carbon::parse($item->created_at)->translatedFormat('d-m-Y H:i') }}
            </p>
            <p class="mb-3 text-[.85rem]"><strong>{{ __('Reason') }}:</strong> {{ $item->reason }}</p>

            <div class="table-wrap">
                <table class="data">
                    <thead>
                    <tr><th>{{ __('Section') }}</th><th>{{ __('Field') }}</th><th>{{ __('Current value') }}</th><th>{{ __('Requested value') }}</th></tr>
                    </thead>
                    <tbody>
                    @if ($item->action === 'correct_particulars')
                        @foreach ($changes as $group => $fields)
                            @foreach ((array) $fields as $field => $change)
                                <tr>
                                    <td>{{ $groupLabels[$group] ?? $group }}</td>
                                    <td>{{ $fieldLabels[$field] ?? $field }}</td>
                                    <td>{{ ($change['old'] ?? null) === null || $change['old'] === '' ? '—' : $change['old'] }}</td>
                                    <td><strong>{{ ($change['new'] ?? null) === null || $change['new'] === '' ? '—' : $change['new'] }}</strong></td>
                                </tr>
                            @endforeach
                        @endforeach
                    @else
                        <tr>
                            <td>{{ __('Saved entry') }}</td>
                            <td>{{ __($changes['label'] ?? $item->action) }}</td>
                            <td>{{ $changes['title'] ?? ('#' . ($changes['record_id'] ?? '')) }}</td>
                            <td><strong>{{ __('Remove this entry') }}</strong></td>
                        </tr>
                    @endif
                    </tbody>
                </table>
            </div>

            @if ($item->reviewed_at)
                <p class="hint mt-3 mb-0">
                    {{ __('Decided on :date', ['date' => \Illuminate\Support\Carbon::parse($item->reviewed_at)->translatedFormat('d-m-Y H:i')]) }}
                    @if ($item->review_note) — {{ $item->review_note }} @endif
                </p>
            @endif
        </div>

        @if ($item->status === 'PENDING')
            <div class="card-foot">
                <form method="POST" action="{{ route('amendments.decide', $item->id) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div class="field mb-0 grow min-w-[220px]">
                        <label for="note-{{ $item->id }}">{{ __('Note (optional)') }}</label>
                        <input type="text" id="note-{{ $item->id }}" name="review_note" maxlength="2000" class="input">
                    </div>
                    <button type="submit" name="decision" value="APPROVE" class="btn btn-primary btn-sm">
                        @include('partials.icon', ['name' => 'check']) {{ __('Allow change') }}
                    </button>
                    <button type="submit" name="decision" value="REJECT" class="btn btn-outline btn-sm">
                        {{ __('Do not allow') }}
                    </button>
                </form>
            </div>
        @endif
    </div>
@endforeach

@if ($requests->hasPages())
    <div class="mt-3">{{ $requests->links() }}</div>
@endif

@endsection
