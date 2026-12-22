@extends('layouts.app')

@section('title', __('Submit application'))
@section('heading', __('Step 5 of 5 — Submit your application'))

@section('content')

@php
    $recorded = $application->feePayments->isNotEmpty();
    $confirmed = $application->payment_status === 'PAID';
@endphp

<div class="container-narrow">
    @include('partials.wizard-steps')

    <div class="page-head">
        <h1>{{ __('Submit your application') }}</h1>
        <p class="lede">
            {{ __('The Rs. 5,000 deposit was recorded with your particulars. Capture biometric verification, then submit.') }}
        </p>
    </div>

    <div class="alert {{ $confirmed ? 'alert-good' : 'alert-warn' }}">
        @include('partials.icon', ['name' => $confirmed ? 'check' : 'alert'])
        <div>
            <p class="mb-0">
                {{ __('Payment status:') }} <strong>{{ __($application->payment_status ?? '') }}</strong>.
                @if ($confirmed)
                    {{ __('The Deputy Administrator / District Officer has confirmed your deposit and the department can now process your application.') }}
                @elseif ($recorded)
                    {{ __('Your deposit is recorded and stays PENDING until the Deputy Administrator / District Officer confirms it.') }}
                @else
                    {{ __('No deposit is on file yet. Record the Rs. :amount deposit before you submit.', ['amount' => number_format((float) $feeAmount, 0)]) }}
                @endif
            </p>
        </div>
    </div>

    @if ($recorded)
        <div class="card">
            <div class="card-head"><h3>{{ __('What you have recorded') }}</h3></div>
            <div class="card-body">
                @foreach ($application->feePayments as $p)
                    <dl class="kv">
                        <dt>{{ __('Instrument') }}</dt>
                        <dd>{{ __(\App\Models\FeePayment::label($p->instrument_type)) }}
                            {{ $p->instrument_no }}</dd>
                        <dt>{{ __('Amount') }}</dt><dd>Rs. {{ number_format((float) $p->amount, 2) }}</dd>
                        <dt>{{ __(\App\Models\FeePayment::channelLabel($p->instrument_type)) }}</dt>
                        <dd>@include('partials.fee-channel', ['payment' => $p])</dd>
                        <dt>{{ __('Status') }}</dt>
                        <dd>
                            <span class="badge badge-{{ $p->status === 'VERIFIED' ? 'good' : 'warn' }}">
                                {{ $p->status === 'VERIFIED' ? __('Confirmed') : __(ucfirst(strtolower($p->status))) }}
                            </span>
                        </dd>
                    </dl>
                    @if (! $loop->last)<hr class="divider">@endif
                @endforeach
            </div>
        </div>
    @endif

    @if (! $confirmed && ! $recorded && ! $canRecordFee)
        <div class="alert alert-info">
            @include('partials.icon', ['name' => 'info'])
            <div><p class="mb-0">{{ __('The deposit is recorded by the applicant or the Deputy Administrator / District Officer. You can still capture the biometric below.') }}</p></div>
        </div>
    @endif

    @if (! $confirmed && ! $recorded && $canRecordFee)
        <div class="card">
            <div class="card-head"><h3>{{ __('Record your deposit') }}</h3></div>
            <div class="card-body">
                <form method="POST" action="{{ route('fee.store', $application) }}" novalidate>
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
                    <button class="btn btn-primary" type="submit">
                        @include('partials.icon', ['name' => 'cash']) {{ __('Record my deposit') }}
                    </button>
                </form>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-head">
            <h3>{{ __('Biometric verification') }} <span class="req">*</span></h3>
            <div class="card-actions"><span class="badge badge-{{ $hasBiometric ? 'good' : 'warn' }}">
                {{ $hasBiometric ? __('Captured') : __('Required') }}
            </span></div>
        </div>
        <div class="card-body">
            <p class="muted text-[.9rem]">
                {{ __('Biometric verification is mandatory. Upload a clear photo of your thumb impression (or a scan from the office biometric device).') }}
            </p>
            @if ($hasBiometric)
                <div class="alert alert-good">
                    @include('partials.icon', ['name' => 'check'])
                    <div><p class="mb-0">{{ __('Thumb impression is on file for this applicant.') }}</p></div>
                </div>
            @endif
            <form method="POST" action="{{ route('apply.biometric.store', $application) }}"
                  enctype="multipart/form-data" class="mt-2">
                @csrf
                <div class="field">
                    <label for="thumb">{{ __('Thumb impression image') }} <span class="req">*</span></label>
                    @include('partials.file-dropzone', [
                        'name' => 'thumb',
                        'id' => 'thumb',
                        'required' => true,
                        'accept' => '.jpg,.jpeg,.png,.webp',
                        'title' => __('Drop thumb impression photo here or click to browse'),
                        'subtitle' => __('JPEG, PNG or WebP from phone or biometric device'),
                        'hint' => __('A clear photo of the thumb impression is required before submit.'),
                    ])
                </div>
                <button type="submit" class="btn btn-outline mt-2">
                    @include('partials.icon', ['name' => 'check'])
                    {{ $hasBiometric ? __('Replace biometric') : __('Save biometric') }}
                </button>
            </form>
        </div>
    </div>

    <div class="alert alert-info">
        @include('partials.icon', ['name' => 'info'])
        <div><p class="mb-0">{{ __($paymentApiNote ?? '') }}</p></div>
    </div>

    <div class="card">
        <div class="card-head"><h3>{{ __('Submit your application') }}</h3></div>
        <div class="card-body">
            @unless ($canSubmit)
                <div class="alert alert-info">
                    @include('partials.icon', ['name' => 'info'])
                    <div><p class="mb-0">{{ __('Only the applicant or the Deputy Administrator / District Officer can submit the application.') }}</p></div>
                </div>
            @endunless
            @unless ($hasBiometric)
                <div class="alert alert-danger">
                    @include('partials.icon', ['name' => 'alert'])
                    <div><p class="mb-0">{{ __('Capture biometric verification above before you can submit.') }}</p></div>
                </div>
            @endunless
            @if ($readiness['allowed'])
                <div class="alert alert-good">
                    @include('partials.icon', ['name' => 'check'])
                    <div><p class="mb-0">{{ __('You can submit now. Your application will be stored and sent for processing.') }}</p></div>
                </div>
                @if (! empty($missingDocs))
                    <div class="alert alert-warn mt-3">
                        @include('partials.icon', ['name' => 'alert'])
                        <div>
                            <strong>{{ __('Recommended evidence not yet attached') }}</strong>
                            <span class="faint">{{ __('(you may still submit; the District Officer can ask for these later):') }}</span>
                            <ul class="mb-0">
                                @foreach ($missingDocs as $docName)
                                    <li>{{ __($docName ?? '') }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif
            @else
                <div class="alert alert-warn">
                    @include('partials.icon', ['name' => 'alert'])
                    <div>
                        <strong>{{ __('Before you can submit:') }}</strong>
                        <ul>
                            @foreach ($readiness['reasons'] as $reason)
                                <li>{{ __($reason ?? '') }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('apply.submit', $application) }}">
                @csrf
                <div class="wizard-actions mt-0 pt-0 border-0">
                    <a href="{{ route('apply.occupants', $application) }}" class="btn btn-ghost">{{ __('Back') }}</a>
                    <a href="{{ route('apply.evidence', $application) }}" class="btn btn-outline">
                        {{ __('Add more documents') }}
                    </a>
                    <span class="spacer"></span>
                    <button type="submit" class="btn btn-primary btn-lg"
                            @disabled(! $readiness['allowed'] || ! $hasBiometric || ! $canSubmit)>
                        @include('partials.icon', ['name' => 'check']) {{ __('Submit my application') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('partials.deposit-fields-script')
@endsection
