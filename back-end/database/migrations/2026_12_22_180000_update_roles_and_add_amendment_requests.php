<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Active hierarchy:
 * System Administrator, Chairman, Secretary, Administrator,
 * Deputy Administrator / District Officer, Applicant.
 *
 * Accounts, Legal, Auditor and Dealing Assistant are retired. Their rows stay
 * so historical entries keep the role that made them, and their accounts are
 * suspended.
 */
return new class extends Migration
{
    private const RETIRED = ['DEALING_ASSISTANT', 'ACCOUNTS_OFFICER', 'LEGAL_OFFICER', 'AUDITOR'];

    public function up(): void
    {
        $now = now();

        if (! Schema::hasTable('amendment_requests')) {
            Schema::create('amendment_requests', function (Blueprint $t) {
                $t->id();
                $t->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
                $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $t->string('requester_name', 150)->nullable();
                $t->string('requester_role', 40)->nullable();
                $t->string('action', 40);
                $t->json('changes');
                $t->text('reason');
                $t->string('status', 20)->default('PENDING');
                $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('reviewed_at')->nullable();
                $t->text('review_note')->nullable();
                $t->timestamps();
                $t->index(['status', 'created_at']);
            });
        }

        if (! Schema::hasColumn('audit_logs', 'application_id')) {
            Schema::table('audit_logs', function (Blueprint $t) {
                $t->unsignedBigInteger('application_id')->nullable()->index()->after('auditable_id');
            });
        }

        $amendId = DB::table('permissions')->where('code', 'records.amend')->value('id');
        if (! $amendId) {
            $amendId = DB::table('permissions')->insertGetId([
                'code'       => 'records.amend',
                'name'       => 'Amend saved entries within 3 working days, or request the Chairman after that',
                'module'     => 'approvals',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('permissions')->where('code', 'records.correct')->update([
            'name' => 'Correct records at any time (Chairman)',
            'updated_at' => $now,
        ]);

        $processing = [
            'applications.view_all', 'applications.create', 'applications.update', 'applications.submit',
            'applications.scrutinise', 'applications.return_deficient', 'applications.reject_ineligible',
            'applications.assign',
            'documents.upload', 'documents.view', 'documents.download', 'documents.verify', 'documents.waive',
            'fee.record', 'fee.verify', 'fee.view',
            'assessment.view', 'assessment.propose', 'assessment.rate_inputs', 'assessment.fix_rent',
            'assessment.extend_sla', 'assessment.reassess',
            'notices.issue', 'notices.view', 'objections.record', 'objections.decide',
            'hearings.schedule', 'hearings.record',
            'arrears.view', 'arrears.generate', 'arrears.receipt', 'arrears.instalments', 'arrears.remit',
            'litigation.view', 'litigation.manage',
            'approvals.do_decision', 'approvals.administrator', 'approvals.remand',
            'nominees.manage', 'agreements.execute', 'orders.issue',
            'penalties.impose', 'ejectment.initiate', 'tenancy.cancel',
            'reports.deep', 'reports.executive', 'reports.registers', 'reports.export',
            'records.amend',
        ];

        $districtProcessing = array_values(array_diff($processing, ['applications.view_all']));
        $districtProcessing[] = 'applications.view_district';

        $grants = [
            'CHAIRMAN' => array_merge($processing, [
                'approvals.chairman', 'records.correct', 'audit.view',
            ]),
            'SECRETARY' => $processing,
            'ADMINISTRATOR' => $processing,
            'DISTRICT_OFFICER' => $districtProcessing,
            'APPLICANT' => ['records.amend'],
            'SYSTEM_ADMIN' => ['records.amend', 'records.correct', 'audit.view'],
        ];

        foreach ($grants as $roleCode => $codes) {
            $roleId = DB::table('roles')->where('code', $roleCode)->value('id');
            if (! $roleId) {
                continue;
            }
            $permissionIds = DB::table('permissions')->whereIn('code', array_unique($codes))->pluck('id');
            foreach ($permissionIds as $permissionId) {
                $exists = DB::table('role_permission')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permissionId)
                    ->exists();
                if (! $exists) {
                    DB::table('role_permission')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // Entry logs are reviewed by the Chairman and the System Administrator.
        $auditId = DB::table('permissions')->where('code', 'audit.view')->value('id');
        $secretaryId = DB::table('roles')->where('code', 'SECRETARY')->value('id');
        if ($auditId && $secretaryId) {
            DB::table('role_permission')->where('role_id', $secretaryId)->where('permission_id', $auditId)->delete();
        }

        $descriptions = [
            'SYSTEM_ADMIN' => ['System Administrator', 1, 'Super Admin. Technical administration and review of entry logs.'],
            'CHAIRMAN' => ['Chairman, ETPB', 10, 'Super authority over every application. Can amend records at any time and approves amendments requested after the 3-working-day window.'],
            'SECRETARY' => ['Secretary to the Board', 15, 'Supervises applications and can check and complete the process on behalf of the Deputy Administrator / District Officer.'],
            'ADMINISTRATOR' => ['Administrator', 20, 'Supervises applications and can check and complete the process on behalf of the Deputy Administrator / District Officer.'],
            'DISTRICT_OFFICER' => ['Deputy Administrator / District Officer', 40, 'Receives applications submitted by applicants, checks them, and completes the remaining process.'],
            'APPLICANT' => ['Applicant / Occupant', 100, 'Files the application, which is sent to the Deputy Administrator / District Officer.'],
        ];

        foreach ($descriptions as $code => [$name, $level, $description]) {
            DB::table('roles')->where('code', $code)->update([
                'name' => $name,
                'hierarchy_level' => $level,
                'description' => $description,
                'is_active' => true,
                'updated_at' => $now,
            ]);
        }

        $retiredIds = DB::table('roles')->whereIn('code', self::RETIRED)->pluck('id');
        DB::table('roles')->whereIn('id', $retiredIds)->update([
            'is_active' => false,
            'updated_at' => $now,
        ]);

        if ($retiredIds->isNotEmpty()) {
            $retiredUsers = DB::table('user_role')->whereIn('role_id', $retiredIds)->pluck('user_id');
            $activeRoleUsers = DB::table('user_role')
                ->join('roles', 'roles.id', '=', 'user_role.role_id')
                ->where('roles.is_active', true)
                ->pluck('user_role.user_id');
            $suspend = $retiredUsers->diff($activeRoleUsers);
            if ($suspend->isNotEmpty()) {
                DB::table('users')->whereIn('id', $suspend)->update([
                    'status' => 'SUSPENDED',
                    'updated_at' => $now,
                ]);
            }
            DB::table('role_permission')->whereIn('role_id', $retiredIds)->delete();
        }

        DB::table('audit_logs')->insert([
            'table_name' => 'roles',
            'event' => 'roles_updated',
            'user_name' => 'System',
            'user_role' => 'SYSTEM_ADMIN',
            'description' => 'Role hierarchy updated. Accounts, Legal, Auditor and Dealing Assistant were retired. Active roles: System Administrator, Chairman, Secretary, Administrator, Deputy Administrator / District Officer, Applicant.',
            'created_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('amendment_requests');

        if (Schema::hasColumn('audit_logs', 'application_id')) {
            Schema::table('audit_logs', function (Blueprint $t) {
                $t->dropColumn('application_id');
            });
        }
    }
};
