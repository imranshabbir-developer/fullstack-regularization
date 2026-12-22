@php
    $channelType = $channelType ?? ($payment->instrument_type ?? ($payload['instrument_type'] ?? null));
    $channelBank = $channelBank ?? ($payment->bank_name ?? ($payload['bank_name'] ?? null));
    $channelBranch = $channelBranch ?? ($payment->branch_name ?? ($payload['branch_name'] ?? null));
    $channelCode = $channelCode ?? ($payment->branch_code ?? ($payload['branch_code'] ?? null));
    $isWalletChannel = \App\Models\FeePayment::isWallet($channelType);
@endphp
@if ($isWalletChannel)
    {{ __(\App\Models\FeePayment::label($channelType)) }}
@else
    {{ $channelBank }}
    @if (filled($channelBranch) || filled($channelCode))
        <div class="faint" style="font-size:.8rem">
            {{ $channelBranch }}@if (filled($channelCode)) &middot; {{ __('code :code', ['code' => $channelCode]) }}@endif
        </div>
    @endif
@endif
