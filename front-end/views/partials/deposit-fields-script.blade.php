@push('scripts')
<script>
(function () {
    var type = document.getElementById('instrument_type');
    if (!type) return;

    var wallets = { JAZZCASH: 'JazzCash', EASYPAISA: 'Easypaisa' };
    var walletNames = ['JazzCash', 'Easypaisa'];
    var bankBlock = document.querySelector('[data-bank-block]');
    var walletBlock = document.querySelector('[data-wallet-block]');
    var bankFields = bankBlock ? bankBlock.querySelectorAll('input, select') : [];
    var bankName = document.getElementById('bank_name');
    var branchName = document.getElementById('branch_name');
    var walletName = document.getElementById('wallet_name');
    var noLabel = document.querySelector('[data-instrument-no-label]');
    var dateLabel = document.querySelector('[data-instrument-date-label]');
    var walletHint = document.querySelector('[data-wallet-hint]');
    var bankHint = document.querySelector('[data-bank-hint]');

    function clearWalletPlaceholders() {
        if (bankName && walletNames.indexOf(bankName.value) !== -1) bankName.value = '';
        if (branchName && branchName.value === 'Mobile wallet') branchName.value = '';
    }

    function sync() {
        var wallet = wallets[type.value] || '';
        var isWallet = wallet !== '';

        if (bankBlock) bankBlock.hidden = isWallet;
        if (walletBlock) walletBlock.hidden = !isWallet;
        bankFields.forEach(function (el) { el.disabled = isWallet; });
        if (!isWallet) clearWalletPlaceholders();
        if (walletName) {
            walletName.value = type.value === 'JAZZCASH'
                ? (walletName.dataset.jazzcash || wallet)
                : (type.value === 'EASYPAISA' ? (walletName.dataset.easypaisa || wallet) : '');
        }
        if (walletHint) walletHint.hidden = !isWallet;
        if (bankHint) bankHint.hidden = isWallet;
        if (noLabel) noLabel.textContent = isWallet ? noLabel.dataset.wallet : noLabel.dataset.bank;
        if (dateLabel) dateLabel.textContent = isWallet ? dateLabel.dataset.wallet : dateLabel.dataset.bank;
    }

    type.addEventListener('change', sync);
    sync();
})();
</script>
@endpush
