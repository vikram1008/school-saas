<?php

namespace App\Services\DataImport\Handlers;

use App\Helpers\Helpers;
use App\Models\AcademicYear;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\ImportBatch;
use App\Models\ImportBatchRow;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use Illuminate\Support\Carbon;

class FeeBalanceImportHandler extends AbstractImportHandler
{
    /** @var ?array<string, AcademicYear> */
    private ?array $commitYearsByKey = null;

    private ?AcademicYear $commitActiveYear = null;

    /** @var ?array<string, FeeHead> */
    private ?array $commitFeeHeadsByKey = null;

    /** @var ?array<string, StudentProfile> */
    private ?array $commitStudentsByAdmKey = null;

    public function type(): string
    {
        return ImportBatch::TYPE_FEE_BALANCES;
    }

    public function label(): string
    {
        return __('data_import.types.fee_balances.label');
    }

    public function description(): string
    {
        return __('data_import.types.fee_balances.description');
    }

    public function icon(): string
    {
        return 'cash';
    }

    public function color(): string
    {
        return 'success';
    }

    public function isModuleEnabled(): bool
    {
        return Helpers::hasModule('fees');
    }

    public function userCanAccess(TenantUser $user): bool
    {
        return $this->isModuleEnabled()
            && ($user->isSchoolAdmin() || $user->hasPermission('can_manage_fee_setup'));
    }

    public function requiredHeaderKeys(): array
    {
        return ['admission_number', 'fee_head', 'amount_due'];
    }

    public function columnSchema(): array
    {
        return [
            'admission_number' => ['label' => 'Admission Number', 'required' => true, 'aliases' => ['admission_no', 'adm_no'], 'group' => 'Matching Keys'],
            'academic_year' => ['label' => 'Academic Year', 'aliases' => ['session', 'year', 'academic_year_name'], 'placeholder' => 'e.g. 2026-2027 (defaults to active)', 'group' => 'Matching Keys'],
            'fee_head' => ['label' => 'Fee Head', 'required' => true, 'aliases' => ['fee_head_name', 'head'], 'group' => 'Matching Keys'],
            'period_label' => ['label' => 'Period Label', 'aliases' => ['period', 'installment', 'label'], 'placeholder' => 'Optional (defaults to Opening Balance)', 'group' => 'Matching Keys'],
            'amount_due' => ['label' => 'Opening Balance / Amount Due', 'required' => true, 'aliases' => ['opening_balance', 'balance', 'due_amount', 'amount'], 'group' => 'Amounts'],
            'amount_paid' => ['label' => 'Amount Already Paid', 'aliases' => ['paid_amount', 'paid'], 'group' => 'Amounts'],
            'fine_amount' => ['label' => 'Fine / Late Fee', 'aliases' => ['fine', 'late_fine'], 'group' => 'Amounts'],
            'due_date' => ['label' => 'Due Date', 'placeholder' => 'DD/MM/YYYY or YYYY-MM-DD', 'group' => 'Schedule & Status'],
            'status' => [
                'label' => 'Status',
                'input_type' => 'select',
                'options' => [
                    'pending' => 'Pending',
                    'partial' => 'Partial',
                    'overdue' => 'Overdue',
                    'paid' => 'Paid',
                    'waived' => 'Waived',
                ],
                'group' => 'Schedule & Status',
            ],
            'waive_reason' => ['label' => 'Waive Reason / Remarks', 'aliases' => ['remarks', 'notes', 'reason'], 'group' => 'Schedule & Status'],
        ];
    }

    public function referenceData(): array
    {
        $activeYear = AcademicYear::active();

        return [
            'active_year' => $activeYear?->name,
            'academic_years' => AcademicYear::orderByDesc('start_date')->pluck('name')->values()->all(),
            'fee_heads' => FeeHead::where('is_active', true)->orderBy('sort_order')->pluck('name')->values()->all(),
        ];
    }

    public function buildLookupContext(array $options = []): array
    {
        $activeYear = AcademicYear::active();
        $yearsByName = [];
        foreach (AcademicYear::all(['id', 'name', 'start_date', 'end_date', 'is_active']) as $year) {
            if ($key = $this->normalizeLookupKey($year->name)) {
                $yearsByName[$key] = $year;
            }
        }

        $feeHeadsByName = [];
        foreach (FeeHead::all(['id', 'name', 'name_hi', 'is_active']) as $head) {
            if ($key = $this->normalizeLookupKey($head->name)) {
                $feeHeadsByName[$key] = $head;
            }
            if ($hiKey = $this->normalizeLookupKey($head->name_hi)) {
                $feeHeadsByName[$hiKey] = $head;
            }
        }

        $studentsByAdm = [];
        foreach (StudentProfile::with(['class:id,name', 'section:id,name'])->get(['id', 'admission_number', 'first_name', 'last_name', 'class_id', 'section_id']) as $student) {
            if ($key = $this->normalizeLookupKey($student->admission_number)) {
                $studentsByAdm[$key] = $student;
            }
        }

        $demandsByUniqueKey = [];
        $demandsByStudentYearHead = [];
        foreach (FeeDemand::with(['feeHead:id,name', 'academicYear:id,name'])->get() as $demand) {
            $periodKey = $this->normalizeLookupKey($demand->period_label);
            if ($periodKey !== null) {
                $demandsByUniqueKey[$demand->student_profile_id.'|'.$demand->fee_head_id.'|'.$periodKey] = $demand;
            }
            $demandsByStudentYearHead[$demand->student_profile_id.'|'.$demand->academic_year_id.'|'.$demand->fee_head_id][] = $demand;
        }

        return compact('activeYear', 'yearsByName', 'feeHeadsByName', 'studentsByAdm', 'demandsByUniqueKey', 'demandsByStudentYearHead');
    }

    public function evaluateBatch(array $rows, array $options = []): array
    {
        $ctx = $this->buildLookupContext($options);
        $seenDemandKeys = [];
        $evaluated = [];

        foreach ($rows as $entry) {
            $rowNumber = (int) $entry['row_number'];
            $rawData = $entry['data'];
            $normalized = $this->normalizeRowKeys($rawData);
            $errors = [];
            $collisions = [];

            $admNumber = $normalized['admission_number'];
            $admKey = $this->normalizeLookupKey($admNumber);
            /** @var ?StudentProfile $student */
            $student = $admKey ? ($ctx['studentsByAdm'][$admKey] ?? null) : null;

            if ($admNumber === null) {
                $errors[] = 'Admission number is required.';
            } elseif (! $student) {
                $errors[] = "Student with admission number \"{$admNumber}\" was not found.";
            }

            /** @var ?AcademicYear $academicYear */
            $academicYear = $ctx['activeYear'];
            if ($normalized['academic_year'] !== null) {
                $yearKey = $this->normalizeLookupKey($normalized['academic_year']);
                $academicYear = $yearKey ? ($ctx['yearsByName'][$yearKey] ?? null) : null;
                if (! $academicYear) {
                    $errors[] = "Academic year \"{$normalized['academic_year']}\" was not found.";
                }
            } elseif (! $academicYear) {
                $errors[] = 'Academic year is required because no active academic year is configured.';
            } else {
                $normalized['academic_year'] = $academicYear->name;
            }

            $feeHeadRaw = $normalized['fee_head'];
            $feeHeadKey = $this->normalizeLookupKey($feeHeadRaw);
            /** @var ?FeeHead $feeHead */
            $feeHead = $feeHeadKey ? ($ctx['feeHeadsByName'][$feeHeadKey] ?? null) : null;
            if ($feeHeadRaw === null) {
                $errors[] = 'Fee head is required.';
            } elseif (! $feeHead) {
                $errors[] = "Fee head \"{$feeHeadRaw}\" was not found.";
            } else {
                $normalized['fee_head'] = $feeHead->name;
            }

            $rawAmountDue = $normalized['amount_due'];
            $amountDue = null;
            if ($rawAmountDue === null) {
                $errors[] = 'Opening balance / amount due is required.';
            } else {
                $cleanedDue = str_replace([',', '₹', ' '], '', $rawAmountDue);
                if (! is_numeric($cleanedDue) || (float) $cleanedDue < 0) {
                    $errors[] = "Amount due \"{$rawAmountDue}\" must be a non-negative number.";
                } else {
                    $amountDue = round((float) $cleanedDue, 2);
                    $normalized['amount_due'] = number_format($amountDue, 2, '.', '');
                }
            }

            $amountPaid = 0.0;
            if ($normalized['amount_paid'] !== null) {
                $cleanedPaid = str_replace([',', '₹', ' '], '', $normalized['amount_paid']);
                if (! is_numeric($cleanedPaid) || (float) $cleanedPaid < 0) {
                    $errors[] = "Amount paid \"{$normalized['amount_paid']}\" must be a non-negative number.";
                } else {
                    $amountPaid = round((float) $cleanedPaid, 2);
                    $normalized['amount_paid'] = number_format($amountPaid, 2, '.', '');
                }
            }

            if ($amountDue !== null && $amountPaid > $amountDue) {
                $errors[] = 'Amount paid cannot exceed amount due.';
            }

            if ($normalized['fine_amount'] !== null) {
                $cleanedFine = str_replace([',', '₹', ' '], '', $normalized['fine_amount']);
                if (! is_numeric($cleanedFine) || (float) $cleanedFine < 0) {
                    $errors[] = "Fine amount \"{$normalized['fine_amount']}\" must be a non-negative number.";
                } else {
                    $normalized['fine_amount'] = number_format((float) $cleanedFine, 2, '.', '');
                }
            }

            $dueDateResult = $this->parseDateStrict($normalized['due_date']);
            if (! $dueDateResult['valid']) {
                $errors[] = "Invalid due date \"{$normalized['due_date']}\". Use DD/MM/YYYY or YYYY-MM-DD.";
            } else {
                $normalized['due_date'] = $dueDateResult['value'];
            }

            if ($normalized['status'] !== null) {
                $statusToken = $this->normalizeEnumToken($normalized['status']);
                if (! in_array($statusToken, ['pending', 'partial', 'paid', 'waived', 'overdue'], true)) {
                    $errors[] = "Invalid status \"{$normalized['status']}\". Allowed: pending, partial, paid, overdue, waived.";
                } else {
                    $normalized['status'] = $statusToken;
                }
            }

            // Collision check
            $matchedModelType = null;
            $matchedModelId = null;
            $canUpdate = false;

            if ($student && $academicYear && $feeHead) {
                $explicitPeriod = $normalized['period_label'];
                $effectivePeriod = $explicitPeriod ?: $this->defaultPeriodLabel($academicYear);
                $effectivePeriodKey = $this->normalizeLookupKey($effectivePeriod);
                $uniqueKey = $student->id.'|'.$feeHead->id.'|'.$effectivePeriodKey;

                if (isset($seenDemandKeys[$uniqueKey])) {
                    $collisions[] = $this->makeCollision(
                        'fee_head',
                        'Fee Balance Entry',
                        "{$student->admission_number} / {$academicYear->name} / {$feeHead->name} ({$effectivePeriod})",
                        'file',
                        'duplicate_in_file',
                        null,
                        "Duplicate fee balance row in uploaded file for {$student->full_name} ({$student->admission_number}) — {$feeHead->name} [{$effectivePeriod}] (first appeared at Row {$seenDemandKeys[$uniqueKey]})."
                    );
                } else {
                    $seenDemandKeys[$uniqueKey] = $rowNumber;
                }

                /** @var ?FeeDemand $exactMatch */
                $exactMatch = $ctx['demandsByUniqueKey'][$uniqueKey] ?? null;

                if ($exactMatch) {
                    $matchedModelType = 'fee_demand';
                    $matchedModelId = $exactMatch->id;
                    $canUpdate = ! isset($seenDemandKeys[$uniqueKey]) || $seenDemandKeys[$uniqueKey] === $rowNumber;
                    $collisions[] = $this->makeCollision(
                        'fee_head',
                        'Existing Fee Demand',
                        "{$feeHead->name} — {$exactMatch->period_label}",
                        'database',
                        'unique',
                        $exactMatch->id,
                        $this->formatDemandSummary($student, $exactMatch)
                    );
                } elseif ($explicitPeriod === null) {
                    $yearHeadDemands = $ctx['demandsByStudentYearHead'][$student->id.'|'.$academicYear->id.'|'.$feeHead->id] ?? [];
                    if (count($yearHeadDemands) === 1) {
                        /** @var FeeDemand $singleExisting */
                        $singleExisting = $yearHeadDemands[0];
                        $matchedModelType = 'fee_demand';
                        $matchedModelId = $singleExisting->id;
                        $canUpdate = $seenDemandKeys[$uniqueKey] === $rowNumber;
                        $collisions[] = $this->makeCollision(
                            'fee_head',
                            'Existing Fee Demand',
                            "{$feeHead->name} ({$academicYear->name})",
                            'database',
                            'unique',
                            $singleExisting->id,
                            $this->formatDemandSummary($student, $singleExisting)
                        );
                    } elseif (count($yearHeadDemands) > 1) {
                        $collisions[] = $this->makeCollision(
                            'period_label',
                            'Multiple Existing Demands',
                            "{$feeHead->name} ({$academicYear->name})",
                            'database',
                            'unique',
                            null,
                            "Student {$student->full_name} ({$student->admission_number}) already has ".count($yearHeadDemands)." demands for {$feeHead->name} in {$academicYear->name}. Specify a distinct Period Label (via Fix) or skip."
                        );
                    }
                }
            }

            $evaluated[] = $this->finalizeEvaluatedRow(
                rowNumber: $rowNumber,
                rawData: $rawData,
                normalizedData: $normalized,
                errors: $errors,
                collisions: $collisions,
                matchedModelType: $matchedModelType,
                matchedModelId: $matchedModelId,
                canUpdate: $canUpdate,
                canCreateOnCollision: false,
                currentResolution: $entry['current_resolution'] ?? null
            );
        }

        return $evaluated;
    }

    public function beginCommitSession(): void
    {
        $this->commitYearsByKey = [];
        $this->commitActiveYear = null;
        foreach (AcademicYear::all(['id', 'name', 'is_active', 'start_date', 'end_date']) as $year) {
            if ($year->is_active && $this->commitActiveYear === null) {
                $this->commitActiveYear = $year;
            }
            if ($key = $this->normalizeLookupKey($year->name)) {
                $this->commitYearsByKey[$key] = $year;
            }
        }

        $this->commitFeeHeadsByKey = [];
        foreach (FeeHead::all(['id', 'name', 'name_hi', 'is_active']) as $head) {
            if ($key = $this->normalizeLookupKey($head->name)) {
                $this->commitFeeHeadsByKey[$key] = $head;
            }
            if ($hiKey = $this->normalizeLookupKey($head->name_hi)) {
                $this->commitFeeHeadsByKey[$hiKey] = $head;
            }
        }

        $this->commitStudentsByAdmKey = [];
        StudentProfile::query()
            ->select(['id', 'admission_number', 'first_name', 'last_name'])
            ->chunkById(500, function ($students): void {
                foreach ($students as $student) {
                    if ($key = $this->normalizeLookupKey($student->admission_number)) {
                        $this->commitStudentsByAdmKey[$key] = $student;
                    }
                }
            });
    }

    public function endCommitSession(): void
    {
        $this->commitYearsByKey = null;
        $this->commitActiveYear = null;
        $this->commitFeeHeadsByKey = null;
        $this->commitStudentsByAdmKey = null;
    }

    public function commitRow(ImportBatchRow $row, array $options = []): array
    {
        $data = $row->normalized_data;
        $admKey = $this->normalizeLookupKey($data['admission_number']);

        if ($this->commitStudentsByAdmKey !== null) {
            $student = $admKey !== null ? ($this->commitStudentsByAdmKey[$admKey] ?? null) : null;
        } else {
            $student = StudentProfile::where('admission_number', $data['admission_number'])->first();
            if (! $student && $admKey !== null) {
                $student = StudentProfile::whereRaw('LOWER(admission_number) = ?', [$admKey])->first();
            }
        }
        $student ??= throw new \RuntimeException("Student \"{$data['admission_number']}\" not found.");

        $yearKey = $this->normalizeLookupKey($data['academic_year'] ?? null);
        if ($this->commitYearsByKey !== null) {
            $academicYear = $yearKey ? ($this->commitYearsByKey[$yearKey] ?? null) : $this->commitActiveYear;
        } else {
            $academicYear = $yearKey
                ? AcademicYear::all()->first(fn (AcademicYear $y): bool => $this->normalizeLookupKey($y->name) === $yearKey)
                : AcademicYear::active();
        }
        $academicYear ??= throw new \RuntimeException('Academic year not found.');

        $headKey = $this->normalizeLookupKey($data['fee_head']);
        if ($this->commitFeeHeadsByKey !== null) {
            $feeHead = $headKey !== null ? ($this->commitFeeHeadsByKey[$headKey] ?? null) : null;
        } else {
            $feeHead = FeeHead::all()->first(
                fn (FeeHead $h): bool => $this->normalizeLookupKey($h->name) === $headKey || $this->normalizeLookupKey($h->name_hi) === $headKey
            );
        }
        $feeHead ??= throw new \RuntimeException("Fee head \"{$data['fee_head']}\" not found.");

        $amountDue = round((float) $data['amount_due'], 2);
        $fineAmount = isset($data['fine_amount']) ? round((float) $data['fine_amount'], 2) : 0.0;
        $periodStart = $academicYear->start_date?->toDateString() ?? now()->toDateString();
        $periodEnd = $academicYear->end_date?->toDateString() ?? now()->toDateString();
        $dueDateStr = $data['due_date'] ?? $periodStart;
        $periodLabel = ! empty($data['period_label']) ? trim((string) $data['period_label']) : $this->defaultPeriodLabel($academicYear);

        if ($row->resolution === ImportBatchRow::RESOLUTION_UPDATE) {
            /** @var FeeDemand $demand */
            $demand = FeeDemand::findOrFail($row->matched_model_id);

            $amountPaid = $data['amount_paid'] !== null
                ? round((float) $data['amount_paid'], 2)
                : round((float) $demand->amount_paid, 2);

            if ($amountPaid > $amountDue) {
                $amountPaid = $amountDue;
            }

            $balance = max(0.0, round($amountDue - $amountPaid, 2));
            $status = $this->resolveDemandStatus($data['status'] ?? null, $amountPaid, $balance, $dueDateStr);
            if ($status === 'waived') {
                $balance = 0.0;
            }

            $demand->update([
                'academic_year_id' => $academicYear->id,
                'due_date' => $dueDateStr,
                'amount_due' => $amountDue,
                'amount_paid' => $amountPaid,
                'balance' => $balance,
                'fine_amount' => isset($data['fine_amount']) ? $fineAmount : $demand->fine_amount,
                'status' => $status,
                'waive_reason' => $data['waive_reason'] ?? $demand->waive_reason,
            ]);

            return [
                'execution_status' => ImportBatchRow::EXEC_UPDATED,
                'execution_message' => "Updated {$feeHead->name} ({$demand->period_label}) for {$student->full_name} ({$student->admission_number}) — Balance: ".Helpers::formatCurrency($balance, 2).'.',
                'created_record_id' => $demand->id,
                'created_credentials' => null,
            ];
        }

        $amountPaid = isset($data['amount_paid']) ? round((float) $data['amount_paid'], 2) : 0.0;
        $balance = max(0.0, round($amountDue - $amountPaid, 2));
        $status = $this->resolveDemandStatus($data['status'] ?? null, $amountPaid, $balance, $dueDateStr);
        if ($status === 'waived') {
            $balance = 0.0;
        }

        $demand = FeeDemand::create([
            'student_profile_id' => $student->id,
            'fee_head_id' => $feeHead->id,
            'academic_year_id' => $academicYear->id,
            'period_label' => $periodLabel,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'due_date' => $dueDateStr,
            'amount_due' => $amountDue,
            'amount_paid' => $amountPaid,
            'balance' => $balance,
            'fine_amount' => $fineAmount,
            'status' => $status,
            'waive_reason' => $status === 'waived' ? ($data['waive_reason'] ?? 'Opening balance waived on import') : ($data['waive_reason'] ?? null),
        ]);

        return [
            'execution_status' => ImportBatchRow::EXEC_CREATED,
            'execution_message' => "Created opening balance for {$student->full_name} ({$student->admission_number}) — {$feeHead->name}: ".Helpers::formatCurrency($balance, 2).'.',
            'created_record_id' => $demand->id,
            'created_credentials' => null,
        ];
    }

    public function rowPreviewSummary(ImportBatchRow $row): array
    {
        $d = $row->normalized_data;
        $adm = $d['admission_number'] ?? __('data_import.preview_helpers.no_adm_no');
        $head = $d['fee_head'] ?? __('data_import.preview_helpers.fee_head_missing');
        $year = $d['academic_year'] ?? __('data_import.preview_helpers.active_year');
        $due = isset($d['amount_due']) && is_numeric($d['amount_due'])
            ? Helpers::formatCurrency((float) $d['amount_due'], 2)
            : ($d['amount_due'] ?? '—');
        $paid = isset($d['amount_paid']) && is_numeric($d['amount_paid'])
            ? (float) $d['amount_paid']
            : 0.0;

        $badges = [
            ['label' => $adm, 'color' => 'primary'],
            ['label' => $year, 'color' => 'info'],
            ['label' => __('data_import.preview_helpers.due_prefix', ['amount' => $due]), 'color' => 'warning'],
        ];
        if ($paid > 0) {
            $badges[] = ['label' => __('data_import.preview_helpers.paid_prefix', ['amount' => Helpers::formatCurrency($paid, 2)]), 'color' => 'success'];
        }

        return [
            'primary' => $head,
            'secondary' => $d['period_label']
                ? __('data_import.preview_helpers.period_prefix', ['period' => $d['period_label']])
                : __('data_import.preview_helpers.opening_balance'),
            'badges' => $badges,
        ];
    }

    private function defaultPeriodLabel(AcademicYear $year): string
    {
        return "Opening Balance ({$year->name})";
    }

    private function resolveDemandStatus(?string $explicitStatus, float $amountPaid, float $balance, string $dueDate): string
    {
        if ($explicitStatus !== null && in_array($explicitStatus, ['pending', 'partial', 'paid', 'waived', 'overdue'], true)) {
            return $explicitStatus;
        }

        if ($balance <= 0) {
            return 'paid';
        }

        if ($amountPaid > 0) {
            return 'partial';
        }

        if (Carbon::parse($dueDate)->lt(now()->startOfDay())) {
            return 'overdue';
        }

        return 'pending';
    }

    private function formatDemandSummary(StudentProfile $student, FeeDemand $demand): string
    {
        return "Existing demand for {$student->full_name} ({$student->admission_number}): {$demand->feeHead?->name} [{$demand->period_label}] — Due: "
            .Helpers::formatCurrency((float) $demand->amount_due, 2)
            .', Balance: '.Helpers::formatCurrency((float) $demand->balance, 2)
            ." ({$demand->status}).";
    }
}
