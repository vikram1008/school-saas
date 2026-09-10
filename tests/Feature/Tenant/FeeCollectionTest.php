<?php

use App\Models\AcademicYear;
use App\Models\FeeCollection;
use App\Models\FeeHead;
use App\Models\StudentFeeOverride;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('generateReceiptNumber returns a valid receipt number format', function () {
    $receiptNo = FeeCollection::generateReceiptNumber();
    $prefix = 'RCP-'.date('Ym').'-';

    expect($receiptNo)->toStartWith($prefix)
        ->and(strlen($receiptNo))->toBe(strlen($prefix) + 4);
});

test('student fee override stores and correctly retrieves concession', function () {
    $user = TenantUser::create([
        'name' => 'Kavita Roy',
        'email' => 'kavita@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $user->id,
        'admission_number' => 'ADM-FEE-001',
        'first_name' => 'Kavita',
        'last_name' => 'Roy',
        'status' => 'active',
    ]);

    $year = AcademicYear::create([
        'name' => '2026-2027',
        'start_date' => '2026-04-01',
        'end_date' => '2027-03-31',
        'is_active' => true,
    ]);

    $feeHead = FeeHead::create([
        'name' => 'Tuition Fee',
        'fee_type' => 'tuition',
        'frequency' => 'monthly',
        'is_active' => true,
    ]);

    $override = StudentFeeOverride::create([
        'student_profile_id' => $student->id,
        'fee_head_id' => $feeHead->id,
        'academic_year_id' => $year->id,
        'amount' => 500.00,
        'reason' => 'Merit Scholarship',
    ]);

    expect((float) $override->amount)->toBe(500.00)
        ->and($override->reason)->toBe('Merit Scholarship')
        ->and($override->student->id)->toBe($student->id)
        ->and($override->feeHead->id)->toBe($feeHead->id);
});
