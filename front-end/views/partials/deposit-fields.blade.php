@php
    $deposit = $deposit ?? [];
    $feeAmount = $feeAmount ?? '5000.00';
    $defaultName = $defaultName ?? '';
    $defaultCnic = $defaultCnic ?? '';
    $defaultContact = $defaultContact ?? '';
    $defaultDistrict = $defaultDistrict ?? null;
    $selectedType = old('instrument_type', $deposit['instrument_type'] ?? 'PAY_ORDER');
    $isWallet = \App\Models\FeePayment::isWallet($selectedType);
@endphp

<div class="grid-2">
    <div class="field">
        <label for="instrument_type">{{ __('What did you use?') }} <span class="req">*</span></label>
        <select id="instrument_type" name="instrument_type" class="select @error('instrument_type') is-invalid @enderror">
            @foreach (\App\Models\FeePayment::TYPES as $value => $label)
                <option value="{{ $value }}" @selected($selectedType === $value)>{{ __($label) }}</option>
            @endforeach
        </select>
        <p class="hint" data-bank-hint @if ($isWallet) hidden @endif>{!! __('Drawn in favour of :payee.', ['payee' => '<strong>'.e(__('Chairman ETPB')).'</strong>']) !!}</p>
        <p class="hint" data-wallet-hint @if (! $isWallet) hidden @endif>{{ __('Paid through JazzCash or Easypaisa. Enter the wallet transaction ID.') }}</p>
        @error('instrument_type')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="instrument_no">
            <span data-instrument-no-label
                  data-bank="{{ __('Its number') }}"
                  data-wallet="{{ __('Transaction ID') }}">{{ $isWallet ? __('Transaction ID') : __('Its number') }}</span>
            <span class="req">*</span>
        </label>
        <input type="text" id="instrument_no" name="instrument_no" class="input @error('instrument_no') is-invalid @enderror"
               value="{{ old('instrument_no', $deposit['instrument_no'] ?? '') }}" maxlength="60">
        @error('instrument_no')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="instrument_date">
            <span data-instrument-date-label
                  data-bank="{{ __('Date on it') }}"
                  data-wallet="{{ __('Payment date') }}">{{ $isWallet ? __('Payment date') : __('Date on it') }}</span>
            <span class="req">*</span>
        </label>
        <input type="date" id="instrument_date" name="instrument_date" class="input @error('instrument_date') is-invalid @enderror"
               value="{{ old('instrument_date', $deposit['instrument_date'] ?? '') }}" max="{{ now()->toDateString() }}">
        @error('instrument_date')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="amount">{{ __('Amount (Rs.)') }} <span class="req">*</span></label>
        <input type="text" id="amount" name="amount" class="input @error('amount') is-invalid @enderror" inputmode="decimal"
               value="{{ old('amount', $deposit['amount'] ?? $feeAmount) }}">
        @error('amount')<p class="error-text">{{ $message }}</p>@enderror
    </div>
</div>

<fieldset class="group" data-bank-block @if ($isWallet) hidden @endif>
    <legend>{{ __('The bank') }}</legend>
    <div class="field">
        <label for="bank_name">{{ __('Bank') }} <span class="req">*</span></label>
        <input type="text" id="bank_name" name="bank_name" class="input @error('bank_name') is-invalid @enderror"
               value="{{ old('bank_name', $deposit['bank_name'] ?? '') }}" maxlength="150"
               @disabled($isWallet)>
        @error('bank_name')<p class="error-text">{{ $message }}</p>@enderror
    </div>
    <div class="grid-3">
        <div class="field">
            <label for="branch_name">{{ __('Branch') }} <span class="req">*</span></label>
            <input type="text" id="branch_name" name="branch_name" class="input @error('branch_name') is-invalid @enderror"
                   value="{{ old('branch_name', $deposit['branch_name'] ?? '') }}" maxlength="150"
                   @disabled($isWallet)>
            @error('branch_name')<p class="error-text">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="branch_code">{{ __('Branch code') }}</label>
            <input type="text" id="branch_code" name="branch_code" class="input"
                   value="{{ old('branch_code', $deposit['branch_code'] ?? '') }}" maxlength="30"
                   @disabled($isWallet)>
        </div>
        <div class="field">
            <label for="district_id">{{ __('District') }}</label>
            <select id="district_id" name="district_id" class="select" @disabled($isWallet)>
                <option value="">{{ __('Select') }}</option>
                @foreach ($districts as $d)
                    <option value="{{ $d->id }}"
                        @selected((int) old('district_id', $deposit['district_id'] ?? $defaultDistrict) === (int) $d->id)>
                        {{ __($d->name) }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</fieldset>

<fieldset class="group" data-wallet-block @if (! $isWallet) hidden @endif>
    <legend>{{ __('The wallet') }}</legend>
    <div class="field">
        <label for="wallet_name">{{ __('Wallet') }}</label>
        <input type="text" id="wallet_name" class="input" value="{{ $isWallet ? __(\App\Models\FeePayment::label($selectedType)) : '' }}"
               data-jazzcash="{{ __('JazzCash') }}" data-easypaisa="{{ __('Easypaisa') }}" readonly>
        <p class="hint">{{ __('Bank, branch and district do not apply to a wallet payment.') }}</p>
    </div>
</fieldset>

<fieldset class="group">
    <legend>{{ __('Who deposited it') }}</legend>
    <div class="grid-3">
        <div class="field">
            <label for="depositor_name">{{ __('Name') }} <span class="req">*</span></label>
            <input type="text" id="depositor_name" name="depositor_name" class="input @error('depositor_name') is-invalid @enderror"
                   value="{{ old('depositor_name', $deposit['depositor_name'] ?? $defaultName) }}" maxlength="150">
            @error('depositor_name')<p class="error-text">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="depositor_cnic">{{ __('CNIC') }} <span class="req">*</span></label>
            <input type="text" id="depositor_cnic" name="depositor_cnic" class="input @error('depositor_cnic') is-invalid @enderror"
                   value="{{ old('depositor_cnic', $deposit['depositor_cnic'] ?? $defaultCnic) }}"
                   inputmode="numeric" pattern="[0-9]{13}" maxlength="13">
            @error('depositor_cnic')<p class="error-text">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="depositor_contact">{{ __('Contact') }} <span class="req">*</span></label>
            <input type="text" id="depositor_contact" name="depositor_contact" class="input @error('depositor_contact') is-invalid @enderror"
                   value="{{ old('depositor_contact', $deposit['depositor_contact'] ?? $defaultContact) }}" maxlength="20">
            @error('depositor_contact')<p class="error-text">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="field">
        <label for="submission_date">{{ __('Date you deposited it') }} <span class="req">*</span></label>
        <input type="date" id="submission_date" name="submission_date" class="input @error('submission_date') is-invalid @enderror"
               value="{{ old('submission_date', $deposit['submission_date'] ?? now()->toDateString()) }}"
               max="{{ now()->toDateString() }}">
        @error('submission_date')<p class="error-text">{{ $message }}</p>@enderror
    </div>
</fieldset>
