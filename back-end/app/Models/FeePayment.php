<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeePayment extends Model
{

    use SoftDeletes;
    protected $table = 'fee_payments';

    protected $guarded = ['id'];

    /** Instruments accepted for the Rs. 5,000 processing fee. */
    public const TYPES = [
        'PAY_ORDER'      => 'Pay order',
        'BANKERS_CHEQUE' => "Banker's cheque",
        'DEMAND_DRAFT'   => 'Demand draft',
        'JAZZCASH'       => 'JazzCash',
        'EASYPAISA'      => 'Easypaisa',
    ];

    public const WALLETS = ['JAZZCASH', 'EASYPAISA'];

    /** @return list<string> */
    public static function typeKeys(): array
    {
        return array_keys(self::TYPES);
    }

    public static function label(?string $type): string
    {
        return self::TYPES[$type] ?? ucwords(strtolower(str_replace('_', ' ', (string) $type)));
    }

    public static function isWallet(?string $type): bool
    {
        return in_array($type, self::WALLETS, true);
    }

    public static function channelLabel(?string $type): string
    {
        return self::isWallet($type) ? 'Wallet' : 'Bank';
    }

    /**
     * Bank name and branch for a bank instrument; wallet name only for JazzCash / Easypaisa.
     *
     * @param  array<string, mixed>|self  $payment
     */
    public static function channelSummary(array|self $payment): string
    {
        $type = is_array($payment) ? ($payment['instrument_type'] ?? null) : $payment->instrument_type;
        if (self::isWallet($type)) {
            return self::label($type);
        }

        $bank = is_array($payment) ? ($payment['bank_name'] ?? '') : $payment->bank_name;
        $branch = is_array($payment) ? ($payment['branch_name'] ?? '') : $payment->branch_name;
        $code = is_array($payment) ? ($payment['branch_code'] ?? null) : $payment->branch_code;
        $line = trim((string) $bank);
        if (filled($branch)) {
            $line = $line === '' ? (string) $branch : $line.', '.$branch;
        }
        if (filled($code)) {
            $line .= ' ('.$code.')';
        }

        return $line;
    }

    /**
     * Wallet payments have no bank branch. Fill those columns so the existing
     * fee_payments row (and Accounts screens) stay complete.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalize(array $data): array
    {
        $type = $data['instrument_type'] ?? null;
        if (! self::isWallet($type)) {
            return $data;
        }

        $data['bank_name'] = filled($data['bank_name'] ?? null) ? $data['bank_name'] : self::TYPES[$type];
        $data['branch_name'] = filled($data['branch_name'] ?? null) ? $data['branch_name'] : 'Mobile wallet';

        return $data;
    }

    /**
     * Shared validation for recording a deposit, including wallet payments.
     *
     * @return array<string, mixed>
     */
    public static function validationRules(): array
    {
        return [
            'instrument_type'   => ['required', \Illuminate\Validation\Rule::in(self::typeKeys())],
            'instrument_no'     => ['required', 'string', 'max:60'],
            'instrument_date'   => ['required', 'date', 'before_or_equal:today'],
            'amount'            => ['required', 'numeric', 'min:0'],
            'bank_name'         => ['nullable', 'required_unless:instrument_type,JAZZCASH,EASYPAISA', 'string', 'max:150'],
            'branch_name'       => ['nullable', 'required_unless:instrument_type,JAZZCASH,EASYPAISA', 'string', 'max:150'],
            'branch_code'       => ['nullable', 'string', 'max:30'],
            'district_id'       => ['nullable', 'integer', 'exists:districts,id'],
            'depositor_name'    => ['required', 'string', 'max:150'],
            'depositor_cnic'    => ['required', 'digits:13'],
            'depositor_contact' => ['required', 'string', 'max:20'],
            'submission_date'   => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    protected function casts(): array
    {
        return [
            'instrument_date' => 'date',
            'submission_date' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }
}
