<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\Application;
use App\Models\PossessionDetail;
use App\Models\Property;
use App\Services\AmendmentWindow;
use App\Services\EntryLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Amendment of saved particulars.
 *
 * The Chairman can correct a record at any time. Every other role may amend
 * an entry for 3 working days after it was saved. After that the entry is
 * locked, and the proposed amendment is sent to the Chairman. It is applied
 * only when the Chairman allows it.
 */
class CorrectionController extends Controller
{
    private const TYPES = ['RESIDENTIAL', 'COMMERCIAL', 'RESIDENTIAL_CUM_COMMERCIAL', 'OTHER'];

    public function __construct(private readonly AmendmentWindow $window)
    {
    }

    /** Field => validation rules, grouped by the record they belong to. */
    public static function fields(): array
    {
        return [
            'applicant' => [
                'full_name'      => ['required', 'string', 'max:150'],
                'parentage_type' => ['required', Rule::in(['FATHER', 'HUSBAND'])],
                'parentage_name' => ['required', 'string', 'max:150'],
                'cnic'           => ['required', 'digits:13'],
                'contact'        => ['required', 'string', 'max:20'],
                'email'          => ['nullable', 'email', 'max:150'],
                'postal_address' => ['required', 'string', 'max:500'],
            ],
            'property' => [
                'property_no'      => ['nullable', 'string', 'max:60'],
                'sub_unit_no'      => ['nullable', 'string', 'max:60'],
                'property_type'    => ['required', Rule::in(self::TYPES)],
                'usage_type'       => ['required', Rule::in(self::TYPES)],
                'address'          => ['required', 'string', 'max:500'],
                'city'             => ['nullable', 'string', 'max:120'],
                'khewat_no'        => ['nullable', 'string', 'max:40'],
                'khatooni_no'      => ['nullable', 'string', 'max:40'],
                'khasra_no'        => ['nullable', 'string', 'max:40'],
                'survey_no'        => ['nullable', 'string', 'max:60'],
                'street_no'        => ['nullable', 'string', 'max:60'],
                'block_no'         => ['nullable', 'string', 'max:60'],
                'number_of_floors' => ['nullable', 'integer', 'min:0', 'max:100'],
            ],
            'possession' => [
                'possession_description' => ['nullable', 'string', 'max:2000'],
                'court_name'             => ['nullable', 'string', 'max:200'],
                'judicial_reference'     => ['nullable', 'string', 'max:150'],
                'judgment_gist'          => ['nullable', 'string', 'max:700'],
            ],
        ];
    }

    public static function authorise(Request $request, Application $application): void
    {
        $user = $request->user();

        abort_unless(
            $user->hasAnyPermission('records.amend', 'records.correct'),
            403,
            __('You do not hold the permission required for this action.'),
        );

        if ($user->hasPermission('applications.view_all')) {
            return;
        }

        if ($user->hasPermission('applications.view_district')
            && (int) $application->district_id === (int) $user->district_id) {
            return;
        }

        if ((int) $application->applicant?->user_id === (int) $user->id) {
            return;
        }

        abort(403, __('This application is outside your jurisdiction.'));
    }

    public function edit(Request $request, Application $application): View
    {
        self::authorise($request, $application);
        $application->load(['applicant', 'property', 'possession']);

        $history = DB::table('audit_logs')
            ->whereIn('event', ['corrected', 'amendment_applied'])
            ->where(function ($q) use ($application) {
                $q->where('application_id', $application->id)
                  ->orWhere(fn ($w) => $w->where('auditable_type', Application::class)->where('auditable_id', $application->id))
                  ->orWhere(fn ($w) => $w->where('auditable_type', Applicant::class)->where('auditable_id', $application->applicant_id))
                  ->orWhere(fn ($w) => $w->where('auditable_type', Property::class)->where('auditable_id', $application->property_id))
                  ->orWhere(fn ($w) => $w->where('auditable_type', PossessionDetail::class)
                                         ->where('auditable_id', $application->possession?->id ?? 0));
            })
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        $windows = [];
        foreach ([
            'applicant' => $application->applicant,
            'property' => $application->property,
            'possession' => $application->possession,
        ] as $group => $model) {
            if (! $model) {
                continue;
            }
            $windows[$group] = [
                'entered_at' => $model->created_at,
                'deadline' => $model->created_at ? $this->window->deadline($model->created_at) : null,
                'open' => $this->window->canAmendDirectly($request->user(), $model->created_at),
            ];
        }

        $requests = DB::table('amendment_requests')
            ->where('application_id', $application->id)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return view('corrections.edit', [
            'application' => $application,
            'history'     => $history,
            'types'       => self::TYPES,
            'windows'     => $windows,
            'requests'    => $requests,
            'isChairman'  => $this->window->isExempt($request->user()),
        ]);
    }

    public function update(Request $request, Application $application): RedirectResponse
    {
        self::authorise($request, $application);
        $application->load(['applicant', 'property', 'possession']);
        $groups = self::fields();

        $rules = ['correction_reason' => ['required', 'string', 'min:20', 'max:2000']];
        foreach ($groups as $group => $fields) {
            if ($group === 'possession' && ! $application->possession) {
                continue;
            }
            foreach ($fields as $field => $r) {
                $rules["{$group}.{$field}"] = $r;
            }
        }

        $data = $request->validate($rules, [
            'correction_reason.required' => __('Record why the entry is being corrected.'),
            'correction_reason.min'      => __('Give the reason for the correction in at least 20 characters.'),
        ]);

        $records = [
            'applicant'  => $application->applicant,
            'property'   => $application->property,
            'possession' => $application->possession,
        ];

        $user = $request->user();
        $direct = [];
        $locked = [];

        foreach ($records as $group => $model) {
            if (! $model || ! isset($data[$group])) {
                continue;
            }

            $changes = [];
            foreach (array_keys($groups[$group]) as $field) {
                $value = $data[$group][$field] ?? null;
                $value = is_string($value) ? trim($value) : $value;
                $value = $value === '' ? null : $value;

                if ((string) ($model->{$field} ?? '') !== (string) ($value ?? '')) {
                    $changes[$field] = [
                        'old' => $model->{$field},
                        'new' => $value,
                    ];
                }
            }

            if ($changes === []) {
                continue;
            }

            if ($this->window->canAmendDirectly($user, $model->created_at)) {
                $direct[$group] = $changes;
            } else {
                $locked[$group] = $changes;
            }
        }

        if ($direct === [] && $locked === []) {
            return back()->withInput()->with('warning', __('Nothing was changed, so no correction was recorded.'));
        }

        $changed = 0;

        DB::transaction(function () use ($records, $direct, $locked, $data, $request, $user, $application, &$changed) {
            foreach ($direct as $group => $changes) {
                $model = $records[$group];
                $new = array_map(fn ($change) => $change['new'], $changes);
                $old = array_map(fn ($change) => $change['old'], $changes);
                $model->forceFill($new + ['updated_by' => $user->id])->save();
                $changed += count($new);

                EntryLogger::write(
                    'corrected',
                    $data['correction_reason'],
                    $user,
                    (int) $application->id,
                    $model->getTable(),
                    (int) $model->id,
                    $old,
                    $new,
                    $model::class,
                );
            }

            if ($locked !== []) {
                DB::table('amendment_requests')->insert([
                    'application_id' => $application->id,
                    'requested_by' => $user->id,
                    'requester_name' => $user->name,
                    'requester_role' => $user->primaryRole()?->code,
                    'action' => 'correct_particulars',
                    'changes' => json_encode($locked, JSON_UNESCAPED_UNICODE),
                    'reason' => $data['correction_reason'],
                    'status' => 'PENDING',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                EntryLogger::write(
                    'amendment_requested',
                    'Amendment requested after the 3-working-day period and sent to the Chairman. Reason: ' . $data['correction_reason'],
                    $user,
                    (int) $application->id,
                    'amendment_requests',
                    null,
                    null,
                    $locked,
                );
            }
        });

        if ($locked !== [] && $changed === 0) {
            return redirect()->route('corrections.edit', $application)->with('warning', __(
                'This entry is locked because 3 working days have passed since it was saved. The requested change has been sent to the Chairman and will take place only if the Chairman allows it.'
            ));
        }

        if ($locked !== []) {
            return redirect()->route('corrections.edit', $application)->with('warning', __(
                ':count field(s) were amended. The changes to locked entries were sent to the Chairman and will take place only if the Chairman allows them.',
                ['count' => $changed],
            ));
        }

        return redirect()->route('corrections.edit', $application)
            ->with('status', __(':count field(s) corrected and recorded in the audit log.', ['count' => $changed]));
    }
}
