<?php

/**
 * Post-setup sanity check for a fresh clone.
 * Exit 0 only when the current schema, roles and demo dataset are present.
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$users = (int) DB::table('users')->count();
$apps = (int) DB::table('applications')->count();
$roles = (int) DB::table('roles')->count();
$fees = (int) DB::table('fee_payments')->whereNull('deleted_at')->count();
$perms = (int) DB::table('permissions')->count();
$districts = (int) DB::table('districts')->count();

$requiredEmails = [
    'admin@etpb.gov.pk',
    'chairman@etpb.gov.pk',
    'secretary@etpb.gov.pk',
    'admin.lhr@etpb.gov.pk',
    'do.lhr@etpb.gov.pk',
    'imran.shabbir@example.com',
    'demo.applicant@example.com',
    'sohan.lal@example.com',
];

$missing = [];
foreach ($requiredEmails as $email) {
    if (! DB::table('users')->where('email', $email)->where('status', 'ACTIVE')->exists()) {
        $missing[] = $email;
    }
}

$activeRoles = DB::table('roles')->where('is_active', true)->pluck('code')->sort()->values()->all();
$expectedRoles = ['ADMINISTRATOR', 'APPLICANT', 'CHAIRMAN', 'DISTRICT_OFFICER', 'SECRETARY', 'SYSTEM_ADMIN'];

$schemaProblems = [];
if (! Schema::hasTable('amendment_requests')) {
    $schemaProblems[] = 'table amendment_requests';
}
if (! Schema::hasColumn('audit_logs', 'application_id')) {
    $schemaProblems[] = 'column audit_logs.application_id';
}
foreach (['street_no', 'block_no'] as $column) {
    if (! Schema::hasColumn('properties', $column)) {
        $schemaProblems[] = "column properties.{$column}";
    }
}
if (! DB::table('permissions')->where('code', 'records.amend')->exists()) {
    $schemaProblems[] = 'permission records.amend';
}

$pending = collect(glob(database_path('migrations/*.php')))
    ->map(fn ($file) => pathinfo($file, PATHINFO_FILENAME))
    ->diff(DB::table('migrations')->pluck('migration'))
    ->values()
    ->all();

echo "users={$users}\n";
echo "applications={$apps}\n";
echo "roles={$roles}\n";
echo 'active_roles=' . implode(',', $activeRoles) . "\n";
echo "permissions={$perms}\n";
echo "districts={$districts}\n";
echo "fee_payments={$fees}\n";
echo 'accounts_present=' . (count($requiredEmails) - count($missing)) . '/' . count($requiredEmails) . "\n";
echo 'amendment_requests=' . (Schema::hasTable('amendment_requests') ? DB::table('amendment_requests')->count() : 'missing') . "\n";
echo 'audit_logs=' . DB::table('audit_logs')->count() . "\n";

$ok = $users >= 8
    && $apps >= 5
    && $roles >= 6
    && $perms >= 40
    && $districts >= 100
    && $fees >= 5
    && $missing === []
    && $activeRoles === $expectedRoles
    && $schemaProblems === []
    && $pending === [];

if (! $ok) {
    if ($missing !== []) {
        fwrite(STDERR, 'Missing active accounts: ' . implode(', ', $missing) . "\n");
    }
    if ($activeRoles !== $expectedRoles) {
        fwrite(STDERR, 'Active roles do not match: ' . implode(', ', $activeRoles) . "\n");
    }
    if ($schemaProblems !== []) {
        fwrite(STDERR, 'Missing schema: ' . implode(', ', $schemaProblems) . "\n");
    }
    if ($pending !== []) {
        fwrite(STDERR, 'Migrations not applied: ' . implode(', ', $pending) . "\n");
    }
    fwrite(STDERR, "Seed verification FAILED — re-run setup-laptop.bat, or: php artisan migrate:fresh --seed --force\n");
    exit(1);
}

echo "Seed verification OK — database is ready for demo.\n";
exit(0);
