<?php

namespace App\Http\Controllers;

use App\Http\Controllers\CorrectionController;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\AssessmentComparable;
use App\Models\AssessmentRateInput;
use App\Services\EntryLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Amendments requested after the 3-working-day window. Only the Chairman
 * decides them, and an approved change is applied when it is allowed.
 */
class AmendmentRequestController extends Controller
{
    public function index(Request $request): View
    {
        $this->onlyChairman($request);

        $status = $request->string('status')->toString() ?: 'PENDING';

        $requests = DB::table('amendment_requests as r')
            ->leftJoin('applications as a', 'a.id', '=', 'r.application_id')
            ->leftJoin('applicants as ap', 'ap.id', '=', 'a.applicant_id')
            ->when($status !== 'ALL', fn ($q) => $q->where('r.status', $status))
            ->orderByDesc('r.created_at')
            ->select('r.*', 'a.application_no', 'ap.full_name as applicant_name')
            ->paginate(15)
            ->withQueryString();

        return view('amendments.index', [
            'requests' => $requests,
            'status' => $status,
            'counts' => DB::table('amendment_requests')
                ->select('status', DB::raw('count(*) as n'))
                ->groupBy('status')
                ->pluck('n', 'status'),
        ]);
    }

    public function decide(Request $request, int $amendment): RedirectResponse
    {
        $this->onlyChairman($request);

        $data = $request->validate([
            'decision' => ['required', 'in:APPROVE,REJECT'],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $row = DB::table('amendment_requests')->where('id', $amendment)->first();
        abort_unless($row, 404);

        if ($row->status !== 'PENDING') {
            return back()->with('warning', __('This amendment request has already been decided.'));
        }

        $chairman = $request->user();
        $changes = json_decode((string) $row->changes, true) ?: [];

        if ($data['decision'] === 'REJECT') {
            DB::table('amendment_requests')->where('id', $row->id)->update([
                'status' => 'REJECTED',
                'reviewed_by' => $chairman->id,
                'reviewed_at' => now(),
                'review_note' => $data['review_note'] ?? null,
                'updated_at' => now(),
            ]);

            EntryLogger::write(
                'amendment_rejected',
                'The Chairman did not allow amendment request #' . $row->id . '.' . (($data['review_note'] ?? '') !== '' ? ' ' . $data['review_note'] : ''),
                $chairman,
                (int) $row->application_id,
                'amendment_requests',
                (int) $row->id,
            );

            return back()->with('status', __('The amendment was not allowed. The record is unchanged.'));
        }

        $application = Application::with(['applicant', 'property', 'possession'])->find($row->application_id);
        abort_unless($application, 404);

        $conflict = null;

        try {
        DB::transaction(function () use ($row, $changes, $application, $chairman, $data) {
            if ($row->action === 'correct_particulars') {
                $records = [
                    'applicant' => $application->applicant,
                    'property' => $application->property,
                    'possession' => $application->possession,
                ];
                $allowed = CorrectionController::fields();

                foreach ($changes as $group => $fields) {
                    $model = $records[$group] ?? null;
                    if (! $model || ! isset($allowed[$group]) || ! is_array($fields)) {
                        continue;
                    }

                    $new = [];
                    $old = [];
                    foreach ($fields as $field => $change) {
                        if (! array_key_exists($field, $allowed[$group]) || ! is_array($change)) {
                            continue;
                        }
                        if ((string) ($model->{$field} ?? '') !== (string) ($change['old'] ?? '')) {
                            throw new \RuntimeException(__('The record changed after this amendment was requested. The Chairman can review the current record before allowing another change.'));
                        }
                        $old[$field] = $change['old'] ?? null;
                        $new[$field] = $change['new'] ?? null;
                    }

                    if ($new !== []) {
                        $model->forceFill($new + ['updated_by' => $chairman->id])->save();
                        EntryLogger::write(
                            'amendment_applied',
                            'The Chairman allowed amendment request #' . $row->id . ' from ' . ($row->requester_name ?: 'a user') . '. Reason: ' . $row->reason,
                            $chairman,
                            (int) $application->id,
                            $model->getTable(),
                            (int) $model->id,
                            $old,
                            $new,
                            $model::class,
                        );
                    }
                }
            } elseif (in_array($row->action, ['delete_document', 'delete_rate_input', 'delete_comparable'], true)) {
                $id = (int) ($changes['record_id'] ?? 0);
                $model = match ($row->action) {
                    'delete_document' => ApplicationDocument::find($id),
                    'delete_rate_input' => AssessmentRateInput::find($id),
                    'delete_comparable' => AssessmentComparable::find($id),
                };

                if ($model) {
                    if ($row->action === 'delete_document' && $model->status === 'VERIFIED') {
                        throw new \RuntimeException(__('A verified document is part of the record and cannot be removed. Upload a corrected copy instead.'));
                    }
                    $model->delete();
                }

                EntryLogger::write(
                    'amendment_applied',
                    'The Chairman allowed amendment request #' . $row->id . ': ' . ($changes['label'] ?? $row->action) . '.',
                    $chairman,
                    (int) $application->id,
                    'amendment_requests',
                    (int) $row->id,
                );
            }

            DB::table('amendment_requests')->where('id', $row->id)->update([
                'status' => 'APPROVED',
                'reviewed_by' => $chairman->id,
                'reviewed_at' => now(),
                'review_note' => $data['review_note'] ?? null,
                'updated_at' => now(),
            ]);
        });
        } catch (\RuntimeException $e) {
            $conflict = $e->getMessage();
        }

        if ($conflict !== null) {
            return back()->with('error', $conflict);
        }

        return back()->with('status', __('The Chairman allowed the amendment, and the change has been applied.'));
    }

    private function onlyChairman(Request $request): void
    {
        abort_unless($request->user()?->hasRole('CHAIRMAN'), 403, __('Only the Chairman can decide amendment requests.'));
    }
}
