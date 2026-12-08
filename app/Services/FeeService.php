<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\FeeCollection;
use App\Models\FeeCollectionItem;
use App\Models\FeeDemand;
use App\Models\FeeHead;
use App\Models\FeeStructure;
use App\Models\StudentFeeOverride;
use App\Models\StudentProfile;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FeeService
{
    /**
     * Generate fee demands for all active students
     * Called by scheduler monthly.
     */
    public function generateMonthlyDemands(): array
    {
        $activeYear = AcademicYear::active();
        if (! $activeYear) {
            return ['error' => 'No active academic year found.'];
        }

        $students = StudentProfile::where('status', 'active')
            ->whereNotNull('class_id')
            ->get();

        $now = Carbon::now();
        $generated = 0;
        $skipped = 0;

        foreach ($students as $student) {
            $structures = FeeStructure::with('feeHead')
                ->where('academic_year_id', $activeYear->id)
                ->where('class_id', $student->class_id)
                ->where('is_active', true)
                ->get();

            foreach ($structures as $structure) {
                $feeHead = $structure->feeHead;

                // Only generate for active fee heads applicable this month
                if (! $feeHead || ! $feeHead->is_active || ! $this->isDueThisMonth($feeHead->frequency, $now)) {
                    $skipped++;

                    continue;
                }

                $periodLabel = $this->getPeriodLabel($feeHead->frequency, $now);
                $periodDates = $this->getPeriodDates($feeHead->frequency, $now);

                // Check if demand already exists
                $exists = FeeDemand::where('student_profile_id', $student->id)
                    ->where('fee_head_id', $feeHead->id)
                    ->where('period_label', $periodLabel)
                    ->exists();

                if ($exists) {
                    $skipped++;

                    continue;
                }

                // Check student override
                $override = StudentFeeOverride::where('student_profile_id', $student->id)
                    ->where('fee_head_id', $feeHead->id)
                    ->where('academic_year_id', $activeYear->id)
                    ->first();

                $amount = $override ? $override->amount : $structure->amount;
                $dueDay = min(max(1, (int) $structure->due_day), $now->daysInMonth);
                $dueDate = $now->copy()->day($dueDay)->startOfDay();

                FeeDemand::create([
                    'student_profile_id' => $student->id,
                    'fee_head_id' => $feeHead->id,
                    'academic_year_id' => $activeYear->id,
                    'period_label' => $periodLabel,
                    'period_start' => $periodDates['start'],
                    'period_end' => $periodDates['end'],
                    'due_date' => $dueDate,
                    'amount_due' => $amount,
                    'amount_paid' => 0,
                    'balance' => $amount,
                    'fine_amount' => 0,
                    'status' => 'pending',
                ]);

                $generated++;
            }
        }

        return compact('generated', 'skipped');
    }

    /**
     * Collect fee payment against selected demands and/or direct fee items.
     *
     * @param  array<int, int|string>  $demandIds
     * @param  array<int|string, float|int|string>  $amounts
     * @param  array<int, array<string, mixed>>  $extraItems
     */
    public function collectPayment(
        StudentProfile $student,
        array $demandIds,
        array $amounts,
        string $paymentMode,
        string $collectionDate,
        int $collectedBy,
        ?string $reference = null,
        ?string $notes = null,
        array $extraItems = []
    ): FeeCollection {
        return DB::connection('tenant')->transaction(function () use (
            $student,
            $demandIds,
            $amounts,
            $paymentMode,
            $collectionDate,
            $collectedBy,
            $reference,
            $notes,
            $extraItems
        ): FeeCollection {
            $preparedItems = $this->preparePaymentItems($student, $demandIds, $amounts, $extraItems);
            $totalAmount = round(array_sum(array_column($preparedItems, 'amount')), 2);

            $collection = FeeCollection::create([
                'receipt_number' => FeeCollection::generateReceiptNumber(),
                'student_profile_id' => $student->id,
                'collected_by' => $collectedBy,
                'payment_mode' => $paymentMode,
                'payment_reference' => $reference,
                'total_amount' => $totalAmount,
                'collection_date' => $collectionDate,
                'notes' => $notes,
            ]);

            $this->persistCollectionItems($collection, $preparedItems);

            return $collection->load(['items.demand.feeHead', 'items.feeHead']);
        });
    }

    /**
     * Update an existing fee collection (school admin only) and reconcile demand balances.
     *
     * @param  array<int, int|string>  $demandIds
     * @param  array<int|string, float|int|string>  $amounts
     * @param  array<int, array<string, mixed>>  $extraItems
     */
    public function updateCollection(
        FeeCollection $collection,
        array $demandIds,
        array $amounts,
        string $paymentMode,
        string $collectionDate,
        ?string $reference = null,
        ?string $notes = null,
        array $extraItems = []
    ): FeeCollection {
        return DB::connection('tenant')->transaction(function () use (
            $collection,
            $demandIds,
            $amounts,
            $paymentMode,
            $collectionDate,
            $reference,
            $notes,
            $extraItems
        ): FeeCollection {
            $lockedCollection = FeeCollection::with(['student', 'items'])
                ->lockForUpdate()
                ->findOrFail($collection->id);

            // Revert prior demand allocations before validating and applying updated amounts
            foreach ($lockedCollection->items as $existingItem) {
                if (! $existingItem->fee_demand_id) {
                    continue;
                }

                $demand = FeeDemand::lockForUpdate()->find($existingItem->fee_demand_id);
                if (! $demand) {
                    continue;
                }

                $revertedPaid = max(0, round((float) $demand->amount_paid - (float) $existingItem->amount_paid, 2));
                $this->syncDemandBalances($demand, $revertedPaid);
            }

            $preparedItems = $this->preparePaymentItems(
                $lockedCollection->student,
                $demandIds,
                $amounts,
                $extraItems,
                rejectOverpayment: true
            );

            $totalAmount = round(array_sum(array_column($preparedItems, 'amount')), 2);

            $lockedCollection->items()->delete();

            $lockedCollection->update([
                'payment_mode' => $paymentMode,
                'payment_reference' => $reference,
                'total_amount' => $totalAmount,
                'collection_date' => $collectionDate,
                'notes' => $notes,
            ]);

            $this->persistCollectionItems($lockedCollection, $preparedItems);

            return $lockedCollection->fresh(['student', 'items.demand.feeHead', 'items.feeHead']);
        });
    }

    /**
     * Prepare and validate demand-linked and direct payment items.
     *
     * @param  array<int, int|string>  $demandIds
     * @param  array<int|string, float|int|string>  $amounts
     * @param  array<int, array<string, mixed>>  $extraItems
     * @return list<array<string, mixed>>
     */
    protected function preparePaymentItems(
        StudentProfile $student,
        array $demandIds,
        array $amounts,
        array $extraItems,
        bool $rejectOverpayment = false
    ): array {
        $preparedItems = [];

        foreach (array_values(array_unique($demandIds)) as $index => $demandId) {
            $demand = FeeDemand::with('feeHead')
                ->where('student_profile_id', $student->id)
                ->lockForUpdate()
                ->findOrFail($demandId);

            $rawAmount = $amounts[$demandId] ?? $amounts[(string) $demandId] ?? $amounts[$index] ?? 0;
            $amountPaid = round((float) $rawAmount, 2);
            $balance = round((float) $demand->balance, 2);

            if ($amountPaid <= 0 || $balance <= 0) {
                continue;
            }

            if ($rejectOverpayment && $amountPaid > $balance) {
                $headName = $demand->feeHead?->name ?? 'Selected demand';
                throw ValidationException::withMessages([
                    "amounts.{$demand->id}" => "{$headName} ({$demand->period_label}) amount cannot exceed remaining balance of ₹".number_format($balance, 2).'.',
                ]);
            }

            $appliedAmount = min($amountPaid, $balance);

            $preparedItems[] = [
                'type' => 'demand',
                'demand' => $demand,
                'fee_head_id' => $demand->fee_head_id,
                'item_name' => $demand->feeHead?->name,
                'item_name_hi' => $demand->feeHead?->name_hi,
                'period_label' => $demand->period_label,
                'amount' => $appliedAmount,
            ];
        }

        $extraHeadIds = collect($extraItems)
            ->pluck('fee_head_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $feeHeads = $extraHeadIds->isNotEmpty()
            ? FeeHead::whereIn('id', $extraHeadIds)->get()->keyBy('id')
            : collect();

        foreach ($extraItems as $extra) {
            $amount = round((float) ($extra['amount'] ?? 0), 2);
            if ($amount <= 0) {
                continue;
            }

            $feeHeadId = ! empty($extra['fee_head_id']) ? (int) $extra['fee_head_id'] : null;
            $feeHead = $feeHeadId ? $feeHeads->get($feeHeadId) : null;

            $customName = trim((string) ($extra['item_name'] ?? ''));
            $itemName = $customName !== '' ? $customName : ($feeHead?->name ?? '');

            if ($itemName === '') {
                continue;
            }

            $customNameHi = trim((string) ($extra['item_name_hi'] ?? ''));
            $itemNameHi = $customNameHi !== ''
                ? $customNameHi
                : ($feeHead && ($customName === '' || $customName === $feeHead->name) ? $feeHead->name_hi : null);

            $periodLabel = trim((string) ($extra['period_label'] ?? ''));

            $preparedItems[] = [
                'type' => 'direct',
                'demand' => null,
                'fee_head_id' => $feeHead?->id,
                'item_name' => $itemName,
                'item_name_hi' => $itemNameHi ?: null,
                'period_label' => $periodLabel !== '' ? $periodLabel : null,
                'amount' => $amount,
            ];
        }

        if ($preparedItems === []) {
            throw ValidationException::withMessages([
                'items' => 'Please select at least one pending demand or add a fee item to collect.',
            ]);
        }

        return $preparedItems;
    }

    /**
     * Persist collection items and apply demand balance updates.
     *
     * @param  list<array<string, mixed>>  $preparedItems
     */
    protected function persistCollectionItems(FeeCollection $collection, array $preparedItems): void
    {
        foreach ($preparedItems as $item) {
            /** @var ?FeeDemand $demand */
            $demand = $item['demand'];

            FeeCollectionItem::create([
                'fee_collection_id' => $collection->id,
                'fee_demand_id' => $demand?->id,
                'fee_head_id' => $item['fee_head_id'],
                'item_name' => $item['item_name'],
                'item_name_hi' => $item['item_name_hi'],
                'period_label' => $item['period_label'],
                'amount_paid' => $item['amount'],
            ]);

            if ($demand) {
                $newPaid = round((float) $demand->amount_paid + (float) $item['amount'], 2);
                $this->syncDemandBalances($demand, $newPaid);
            }
        }
    }

    /**
     * Recalculate a fee demand's paid total, balance, and lifecycle status.
     */
    protected function syncDemandBalances(FeeDemand $demand, float $newPaid): void
    {
        if ($demand->status === 'waived') {
            $demand->update([
                'amount_paid' => $newPaid,
                'balance' => 0,
                'status' => 'waived',
            ]);

            return;
        }

        $newBalance = max(0, round((float) $demand->amount_due - $newPaid, 2));

        if ($newBalance <= 0) {
            $newStatus = 'paid';
        } elseif ($newPaid > 0) {
            $newStatus = 'partial';
        } elseif ($demand->due_date && $demand->due_date->isPast()) {
            $newStatus = 'overdue';
        } else {
            $newStatus = 'pending';
        }

        $demand->update([
            'amount_paid' => $newPaid,
            'balance' => $newBalance,
            'status' => $newStatus,
        ]);
    }

    /**
     * Waive a fee demand.
     */
    public function waivedDemand(FeeDemand $demand, string $reason): void
    {
        $demand->update([
            'status' => 'waived',
            'balance' => 0,
            'waive_reason' => $reason,
        ]);
    }

    /**
     * Get student fee summary for a given academic year.
     */
    public function getStudentFeeSummary(StudentProfile $student, int $academicYearId): array
    {
        $demands = FeeDemand::with('feeHead')
            ->where('student_profile_id', $student->id)
            ->where('academic_year_id', $academicYearId)
            ->get();

        $academicYear = AcademicYear::find($academicYearId);
        $directPaid = FeeCollectionItem::directPaidForStudent($student->id, $academicYear);

        return [
            'total_due' => (float) $demands->sum('amount_due') + $directPaid,
            'total_paid' => (float) $demands->sum('amount_paid') + $directPaid,
            'total_balance' => (float) $demands->sum('balance'),
            'total_fine' => (float) $demands->sum('fine_amount'),
            'paid_count' => $demands->where('status', 'paid')->count(),
            'pending_count' => $demands->whereIn('status', ['pending', 'partial', 'overdue'])->count(),
            'demands' => $demands,
        ];
    }

    /**
     * Check if fee head is due this month.
     */
    private function isDueThisMonth(string $frequency, Carbon $now): bool
    {
        return match ($frequency) {
            'monthly' => true,
            'quarterly' => in_array($now->month, [4, 7, 10, 1]),
            'half_yearly' => in_array($now->month, [4, 10]),
            'yearly' => $now->month === 4, // April = start of Indian academic year
            'one_time' => false, // Generated manually
            default => false,
        };
    }

    /**
     * Get human-readable period label.
     */
    public function getPeriodLabel(string $frequency, Carbon $now): string
    {
        return match ($frequency) {
            'monthly' => $now->format('F Y'),           // "April 2025"
            'quarterly' => 'Q'.ceil($now->month / 3).' '.$now->year,
            'half_yearly' => ($now->month <= 6 ? 'H1 ' : 'H2 ').$now->year,
            'yearly' => $now->year.'-'.($now->year + 1),
            'one_time' => 'One Time '.$now->year,
            default => $now->format('F Y'),
        };
    }

    /**
     * Get period start and end dates.
     */
    private function getPeriodDates(string $frequency, Carbon $now): array
    {
        return match ($frequency) {
            'monthly' => [
                'start' => $now->copy()->startOfMonth(),
                'end' => $now->copy()->endOfMonth(),
            ],
            'quarterly' => [
                'start' => $now->copy()->firstOfQuarter(),
                'end' => $now->copy()->lastOfQuarter(),
            ],
            'half_yearly' => [
                'start' => $now->month <= 6
                    ? $now->copy()->month(1)->startOfMonth()
                    : $now->copy()->month(7)->startOfMonth(),
                'end' => $now->month <= 6
                    ? $now->copy()->month(6)->endOfMonth()
                    : $now->copy()->month(12)->endOfMonth(),
            ],
            'yearly' => [
                'start' => $now->copy()->month(4)->startOfMonth(),
                'end' => $now->copy()->addYear()->month(3)->endOfMonth(),
            ],
            default => [
                'start' => $now->copy()->startOfMonth(),
                'end' => $now->copy()->endOfMonth(),
            ],
        };
    }
}
