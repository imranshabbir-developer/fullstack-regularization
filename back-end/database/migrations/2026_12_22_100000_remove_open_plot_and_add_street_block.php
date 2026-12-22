<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Open Plot is removed from property type and usage.
 * Existing records that used it are kept and recorded as Others.
 * Revenue record numbers gain Street No. and Block No.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('properties')->where('property_type', 'OPEN_PLOT')->update(['property_type' => 'OTHER']);
        DB::table('properties')->where('usage_type', 'OPEN_PLOT')->update(['usage_type' => 'OTHER']);

        DB::statement("ALTER TABLE properties MODIFY COLUMN property_type ENUM('RESIDENTIAL','COMMERCIAL','RESIDENTIAL_CUM_COMMERCIAL','OTHER') NOT NULL DEFAULT 'RESIDENTIAL'");
        DB::statement("ALTER TABLE properties MODIFY COLUMN usage_type ENUM('RESIDENTIAL','COMMERCIAL','RESIDENTIAL_CUM_COMMERCIAL','OTHER') NOT NULL DEFAULT 'RESIDENTIAL'");

        Schema::table('properties', function (Blueprint $t) {
            if (! Schema::hasColumn('properties', 'street_no')) {
                $t->string('street_no', 60)->nullable()->after('survey_no');
            }
            if (! Schema::hasColumn('properties', 'block_no')) {
                $t->string('block_no', 60)->nullable()->after('street_no');
            }
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $t) {
            $columns = array_values(array_filter(
                ['street_no', 'block_no'],
                fn ($column) => Schema::hasColumn('properties', $column),
            ));
            if ($columns !== []) {
                $t->dropColumn($columns);
            }
        });

        DB::statement("ALTER TABLE properties MODIFY COLUMN property_type ENUM('OPEN_PLOT','RESIDENTIAL','COMMERCIAL','RESIDENTIAL_CUM_COMMERCIAL','OTHER') NOT NULL DEFAULT 'RESIDENTIAL'");
        DB::statement("ALTER TABLE properties MODIFY COLUMN usage_type ENUM('OPEN_PLOT','RESIDENTIAL','COMMERCIAL','RESIDENTIAL_CUM_COMMERCIAL','OTHER') NOT NULL DEFAULT 'RESIDENTIAL'");
    }
};
