<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use App\Services\AmendmentWindow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AmendmentAndRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function payload(Application $app): array
    {
        $app->load(['applicant', 'property', 'possession']);
        $pick = fn ($model, array $fields) => collect($fields)->mapWithKeys(fn ($f) => [$f => $model?->{$f}])->all();

        $payload = [
            'applicant' => $pick($app->applicant, ['full_name', 'parentage_type', 'parentage_name', 'cnic', 'contact', 'email', 'postal_address']),
            'property' => $pick($app->property, ['property_no', 'sub_unit_no', 'property_type', 'usage_type', 'address', 'city',
                'khewat_no', 'khatooni_no', 'khasra_no', 'survey_no', 'street_no', 'block_no', 'number_of_floors']),
            'correction_reason' => 'Contact number was entered incorrectly and has been checked.',
        ];
        if ($app->possession) {
            $payload['possession'] = $pick($app->possession, ['possession_description', 'court_name', 'judicial_reference', 'judgment_gist']);
        }

        return $payload;
    }

    public function test_retired_roles_are_inactive_and_their_accounts_are_suspended(): void
    {
        foreach (['DEALING_ASSISTANT', 'ACCOUNTS_OFFICER', 'LEGAL_OFFICER', 'AUDITOR'] as $code) {
            $this->assertSame(0, (int) DB::table('roles')->where('code', $code)->value('is_active'));
        }

        $active = DB::table('roles')->where('is_active', true)->orderBy('hierarchy_level')->pluck('code')->all();
        $this->assertSame([
            'SYSTEM_ADMIN', 'CHAIRMAN', 'SECRETARY', 'ADMINISTRATOR', 'DISTRICT_OFFICER', 'APPLICANT',
        ], $active);

        foreach (['da.lhr@etpb.gov.pk', 'accounts.lhr@etpb.gov.pk', 'legal.lhr@etpb.gov.pk', 'audit@etpb.gov.pk'] as $email) {
            $this->assertDatabaseMissing('users', ['email' => $email, 'status' => 'ACTIVE']);
        }
    }

    public function test_working_day_deadline_skips_the_weekend(): void
    {
        $window = app(AmendmentWindow::class);

        // Monday 21 December 2026 + 3 working days = Thursday 24 December.
        $this->assertSame('2026-12-24 23:59:59', $window->deadline('2026-12-21 09:00:00')->format('Y-m-d H:i:s'));
        // Friday 18 December 2026 + 3 working days = Wednesday 23 December.
        $this->assertSame('2026-12-23 23:59:59', $window->deadline('2026-12-18 09:00:00')->format('Y-m-d H:i:s'));
    }

    public function test_district_officer_can_amend_within_three_working_days(): void
    {
        Carbon::setTestNow('2026-12-22 12:00:00');
        $app = Application::with(['applicant', 'property', 'possession'])->where('status', 'SCRUTINY')->firstOrFail();
        DB::table('applicants')->where('id', $app->applicant_id)->update(['created_at' => '2026-12-21 10:00:00']);
        DB::table('properties')->where('id', $app->property_id)->update(['created_at' => '2026-12-21 10:00:00']);
        DB::table('possession_details')->where('application_id', $app->id)->update(['created_at' => '2026-12-21 10:00:00']);

        $payload = $this->payload($app);
        $payload['applicant']['contact'] = '03001112222';

        $this->actingAs($this->user('do.lhr@etpb.gov.pk'))
            ->put(route('corrections.update', $app), $payload)
            ->assertRedirect(route('corrections.edit', $app))
            ->assertSessionHas('status');

        $this->assertSame('03001112222', $app->applicant->fresh()->contact);
        $this->assertSame(0, DB::table('amendment_requests')->count());
        $this->assertTrue(DB::table('audit_logs')->where('event', 'corrected')->where('application_id', $app->id)->exists());
        Carbon::setTestNow();
    }

    public function test_locked_amendment_waits_for_the_chairman_and_is_applied_when_allowed(): void
    {
        Carbon::setTestNow('2026-12-22 12:00:00');
        $app = Application::with(['applicant', 'property', 'possession'])->where('status', 'SCRUTINY')->firstOrFail();
        $original = $app->applicant->contact;
        DB::table('applicants')->where('id', $app->applicant_id)->update(['created_at' => '2026-12-01 10:00:00']);
        DB::table('properties')->where('id', $app->property_id)->update(['created_at' => '2026-12-01 10:00:00']);
        DB::table('possession_details')->where('application_id', $app->id)->update(['created_at' => '2026-12-01 10:00:00']);

        $payload = $this->payload($app);
        $payload['applicant']['contact'] = '03115556666';

        $this->actingAs($this->user('do.lhr@etpb.gov.pk'))
            ->put(route('corrections.update', $app), $payload)
            ->assertRedirect(route('corrections.edit', $app))
            ->assertSessionHas('warning');

        $this->assertSame($original, $app->applicant->fresh()->contact);
        $request = DB::table('amendment_requests')->where('application_id', $app->id)->first();
        $this->assertNotNull($request);
        $this->assertSame('PENDING', $request->status);

        $this->actingAs($this->user('secretary@etpb.gov.pk'))
            ->post(route('amendments.decide', $request->id), ['decision' => 'APPROVE'])
            ->assertForbidden();
        $this->assertSame($original, $app->applicant->fresh()->contact);

        $this->actingAs($this->user('chairman@etpb.gov.pk'))
            ->get(route('amendments.index'))
            ->assertOk()
            ->assertSee($app->application_no)
            ->assertSee('03115556666');

        $this->actingAs($this->user('chairman@etpb.gov.pk'))
            ->post(route('amendments.decide', $request->id), ['decision' => 'APPROVE'])
            ->assertSessionHas('status');

        $this->assertSame('03115556666', $app->applicant->fresh()->contact);
        $this->assertSame('APPROVED', DB::table('amendment_requests')->where('id', $request->id)->value('status'));
        $this->assertTrue(DB::table('audit_logs')->where('event', 'amendment_applied')->where('application_id', $app->id)->exists());
        Carbon::setTestNow();
    }

    public function test_chairman_can_amend_a_locked_entry_directly(): void
    {
        Carbon::setTestNow('2026-12-22 12:00:00');
        $app = Application::with(['applicant', 'property', 'possession'])->where('status', 'SCRUTINY')->firstOrFail();
        DB::table('applicants')->where('id', $app->applicant_id)->update(['created_at' => '2026-12-01 10:00:00']);
        $payload = $this->payload($app);
        $payload['applicant']['contact'] = '03220001111';

        $this->actingAs($this->user('chairman@etpb.gov.pk'))
            ->put(route('corrections.update', $app), $payload)
            ->assertSessionHas('status');

        $this->assertSame('03220001111', $app->applicant->fresh()->contact);
        $this->assertSame(0, DB::table('amendment_requests')->count());
        Carbon::setTestNow();
    }

    public function test_entry_logs_are_limited_to_chairman_and_system_administrator(): void
    {
        $this->actingAs($this->user('do.lhr@etpb.gov.pk'))
            ->post(route('applications.transition', Application::where('status', 'SCRUTINY')->firstOrFail()), [
                'to' => 'SITE_INSPECTION',
                'remarks' => 'Inspect the site.',
            ]);

        foreach (['chairman@etpb.gov.pk', 'admin@etpb.gov.pk'] as $email) {
            $this->actingAs($this->user($email))->get(route('admin.audit'))
                ->assertOk()
                ->assertSee('Entry logs')
                ->assertSee('District Officer Lahore');
            $this->actingAs($this->user($email))->get(route('dashboard'))
                ->assertOk()
                ->assertSee('View all entry logs');
        }

        $this->actingAs($this->user('secretary@etpb.gov.pk'))->get(route('admin.audit'))->assertForbidden();
        $this->actingAs($this->user('do.lhr@etpb.gov.pk'))->get(route('admin.audit'))->assertForbidden();
    }

    public function test_login_shortcuts_and_report_letterhead_match_the_current_roles(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('demo.applicant@example.com')
            ->assertSee('do.lhr@etpb.gov.pk')
            ->assertSee('chairman@etpb.gov.pk')
            ->assertSee('admin@etpb.gov.pk')
            ->assertDontSee('accounts.lhr@etpb.gov.pk')
            ->assertDontSee('legal.lhr@etpb.gov.pk')
            ->assertDontSee('audit@etpb.gov.pk')
            ->assertDontSee('da.lhr@etpb.gov.pk');

        $this->actingAs($this->user('chairman@etpb.gov.pk'))
            ->get(route('reports.executive'))
            ->assertOk();

        $html = $this->actingAs($this->user('chairman@etpb.gov.pk'))
            ->get(route('reports.executive', ['format' => 'pdf']));
        $html->assertOk();
    }
}
