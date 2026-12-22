<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Step 1 now records the Rs. 5,000 deposit, including JazzCash and Easypaisa.
 * Intake requests keep that deposit until the numbered application is created.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE fee_payments MODIFY COLUMN instrument_type ENUM('PAY_ORDER','BANKERS_CHEQUE','DEMAND_DRAFT','JAZZCASH','EASYPAISA') NOT NULL DEFAULT 'PAY_ORDER'");

        Schema::table('intake_requests', function (Blueprint $t) {
            $t->json('deposit_payload')->nullable()->after('district_id');
        });
    }

    public function down(): void
    {
        Schema::table('intake_requests', function (Blueprint $t) {
            $t->dropColumn('deposit_payload');
        });

        DB::statement("ALTER TABLE fee_payments MODIFY COLUMN instrument_type ENUM('PAY_ORDER','BANKERS_CHEQUE','DEMAND_DRAFT') NOT NULL DEFAULT 'PAY_ORDER'");
    }
};
