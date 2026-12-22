@extends('layouts.app')

@section('title', __('Processing fee'))
@section('heading', __('Processing fee — :no', ['no' => $application->application_no]))

@section('content')

@php $paid = $application->payment_status === 'PAID'; @endphp

<div class="page-head">
    <h1>{{ __('Rs. :amount processing fee', ['amount' => number_format((float) $feeAmount, 0)]) }}</h1>
    <p class="lede">
        {!! __('The applicant deposits the fee in favour of :payee, or pays through JazzCash / Easypaisa. Until the Deputy Administrator / District Officer confirms the deposit, the application stays <strong>pending</strong> and the department does not process it.', ['payee' => '<strong>'.e($payee).'</strong>']) !!}
    </p>
    <div class="inline-list mt-1">
        <a href="{{ route('applications.show', $application) }}" class="badge badge-neutral">&larr; {{ __('Case file') }}</a>
        <span class="badge badge-{{ $paid ? 'good' : 'warn' }}">
            {{ $paid ? __('Payment PAID') : __('Payment PENDING') }}
        </span>
        <span class="badge badge-{{ $application->statusTone() }}">{{ __($application->statusLabel()) }}</span>
    </div>
</div>

<div class="alert {{ $paid ? 'alert-good' : 'alert-warn' }}">
    @include('partials.icon', ['name' => $paid ? 'check' : 'alert'])
    <div>
        @if ($paid)
            <p class="mb-0">
                @if ($application->payment_confirmed_at)
                    {{ __('Payment confirmed on :date.', ['date' => \Illuminate\Support\Carbon::parse($application->payment_confirmed_at)->translatedFormat('d-m-Y')]) }}
                @else
                    {{ __('Payment confirmed.') }}
                @endif
                {{ __('The application may now be processed.') }}
            </p>
        @else
            <p class="mb-0">
                <strong>{{ __('This application will not be processed.') }}</strong>
                {{ __('Every departmental step — scrutiny, site inspection, rent assessment, notices, approval — is refused until the deposit is confirmed.') }}
            </p>
        @endif
    </div>
</div>

<div class="grid-2" style="gap:1.15rem;align-items:start">
    <div>
        <div class="card">
            <div class="card-head">
                <h3>{{ __('Instruments on record') }}</h3>
                <span class="badge badge-neutral">{{ $payments->count() }}</span>
            </div>

            @if ($payments->isEmpty())
                <div class="empty">
                    @include('partials.icon', ['name' => 'cash'])
                    <p class="mb-0">{{ __('No deposit recorded.') }}</p>
                    <p class="hint">{{ __('The application cannot be submitted or processed without it.') }}</p>
                </div>
            @else
                <div class="card-body">
                    @foreach ($payments as $p)
                        <div class="inline-list">
                            <strong>{{ __(\App\Models\FeePayment::label($p->instrument_type)) }}
                                {{ $p->instrument_no }}</strong>
                            <span class="badge badge-{{ $p->status === 'VERIFIED' ? 'good' : ($p->status === 'PENDING' ? 'warn' : 'danger') }}">
                                {{ $p->status === 'VERIFIED' ? __('Confirmed') : __(ucfirst(strtolower($p->status))) }}
                            </span>
                        </div>

                        <dl class="kv mt-1">
                            <dt>{{ __('Amount') }}</dt>
                            <dd><strong>Rs. {{ number_format((float) $p->amount, 2) }}</strong></dd>
                            <dt>{{ __('In favour of') }}</dt><dd>{{ $p->payee }}</dd>
                            <dt>{{ \App\Models\FeePayment::isWallet($p->instrument_type) ? __('Payment date') : __('Instrument date') }}</dt>
                            <dd>{{ \Illuminate\Support\Carbon::parse($p->instrument_date)->translatedFormat('d-m-Y') }}</dd>
                            <dt>{{ __('Date of submission') }}</dt>
                            <dd>{{ \Illuminate\Support\Carbon::parse($p->submission_date)->translatedFormat('d-m-Y') }}</dd>
                            <dt>{{ __(\App\Models\FeePayment::channelLabel($p->instrument_type)) }}</dt>
                            <dd>
                                @include('partials.fee-channel', ['payment' => $p])
                            </dd>
                            <dt>{{ __('Depositor') }}</dt>
                            <dd>
                                {{ $p->depositor_name }}
                                <div class="faint" style="font-size:.8rem">
                                    {{ $p->depositor_cnic }} &middot; {{ $p->depositor_contact }}
                                </div>
                            </dd>
                            @if ($p->bank_confirmation_ref)
                                <dt>{{ \App\Models\FeePayment::isWallet($p->instrument_type) ? __('Wallet confirmation') : __('Bank confirmation') }}</dt><dd>{{ $p->bank_confirmation_ref }}</dd>
                            @endif
                        </dl>

                        @if ($p->verification_remarks)
                            <p class="muted" style="font-size:.85rem;white-space:pre-wrap">{{ $p->verification_remarks }}</p>
                        @endif

                        @if ($p->status === 'PENDING')
                            @can('do', 'fee.verify')
                                <form method="POST" action="{{ route('fee.confirm', $p) }}" class="mt-2">
                                    @csrf
                                    <fieldset class="group">
                                        <legend>{{ __('Deposit confirmation') }}</legend>
                                        <div class="grid-2">
                                            <div class="field">
                                                <label for="dec_{{ $p->id }}">{{ __('Decision') }}</label>
                                                <select id="dec_{{ $p->id }}" name="decision" class="select">
                                                    <option value="VERIFIED">{{ \App\Models\FeePayment::isWallet($p->instrument_type) ? __('Confirmed with the wallet') : __('Confirmed with the bank') }}</option>
                                                    <option value="BOUNCED">{{ __('Bounced') }}</option>
                                                    <option value="REJECTED">{{ __('Rejected') }}</option>
                                                </select>
                                            </div>
                                            <div class="field">
                                                <label for="ref_{{ $p->id }}">{{ \App\Models\FeePayment::isWallet($p->instrument_type) ? __('Wallet confirmation reference') : __('Bank confirmation reference') }}</label>
                                                <input type="text" id="ref_{{ $p->id }}" name="bank_confirmation_ref" class="input">
                                            </div>
                                        </div>
                                        <div class="field">
                                            <label for="vr_{{ $p->id }}">{{ __('Remarks') }} <span class="req">*</span></label>
                                            <textarea id="vr_{{ $p->id }}" name="verification_remarks" class="textarea"
                                                      style="min-height:70px" required minlength="10"
                                                      placeholder="{{ __('How the instrument was confirmed, or why it was refused.') }}"></textarea>
                                        </div>
                                        <button class="btn btn-primary btn-sm" type="submit">{{ __('Record decision') }}</button>
                                    </fieldset>
                                </form>
                            @else
                                <p class="hint">{{ __('Awaiting confirmation by the Deputy Administrator / District Officer.') }}</p>
                            @endcan
                        @endif

                        @if (! $loop->last)<hr class="divider">@endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div>
        @can('do', 'fee.record')
            <div class="card">
                <div class="card-head"><h3>{{ __('Record a deposit') }}</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('fee.store', $application) }}">
                        @csrf

                        @include('partials.deposit-fields', [
                            'deposit' => [],
                            'feeAmount' => $feeAmount,
                            'districts' => $districts,
                            'defaultName' => $application->applicant?->full_name,
                            'defaultCnic' => $application->applicant?->cnic,
                            'defaultContact' => $application->applicant?->contact,
                            'defaultDistrict' => $application->district_id,
                        ])

                        <button class="btn btn-primary" type="submit" style="width:100%">
                            @include('partials.icon', ['name' => 'cash']) {{ __('Record deposit') }}
                        </button>
                        <p class="hint mt-1">
                            {!! __('Recording is not payment. The status changes to <strong>paid</strong> only when the Deputy Administrator / District Officer confirms the bank instrument or wallet payment.') !!}
                        </p>
                    </form>
                </div>
            </div>
        @endcan
    </div>
</div>

@include('partials.deposit-fields-script')
@endsection
