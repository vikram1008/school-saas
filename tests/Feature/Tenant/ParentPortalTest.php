<?php

use App\Http\Controllers\Tenant\ParentPortalController;
use App\Models\FeeCollection;
use App\Models\ParentProfile;
use App\Models\ParentStudentLink;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('migrate', [
        '--path' => 'database/migrations/tenant',
        '--database' => 'tenant',
    ]);
});

test('parent can view fee receipt for their own child', function () {
    $parentUser = TenantUser::create([
        'name' => 'Parent User',
        'email' => 'parent@school.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Rajesh',
        'last_name' => 'Sharma',
        'relation' => 'father',
        'is_active' => true,
    ]);

    $studentUser = TenantUser::create([
        'name' => 'Aarav Sharma',
        'email' => 'aarav@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $student = StudentProfile::create([
        'user_id' => $studentUser->id,
        'admission_number' => 'ADM-PP-001',
        'first_name' => 'Aarav',
        'last_name' => 'Sharma',
        'status' => 'active',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parent->id,
        'student_profile_id' => $student->id,
        'relation' => 'father',
        'is_primary' => true,
    ]);

    $collection = FeeCollection::create([
        'receipt_number' => FeeCollection::generateReceiptNumber(),
        'student_profile_id' => $student->id,
        'collected_by' => $parentUser->id,
        'payment_mode' => 'cash',
        'total_amount' => 1500.00,
        'collection_date' => now()->toDateString(),
    ]);

    Auth::guard('tenant')->login($parentUser);

    $controller = app(ParentPortalController::class);
    $view = $controller->childFeeReceipt($student->id, $collection);
    $html = $view->render();

    expect($view->name())->toBe('tenant.fees.collections.receipt')
        ->and($view->getData()['feeCollection']->id)->toBe($collection->id)
        ->and($html)->toContain($collection->receipt_number)
        ->and($html)->toContain('Rupees One Thousand Five Hundred Only')
        ->and($html)->toContain('Back to Fees')
        ->and($html)->not->toContain('Collect More');
});

test('parent cannot view fee receipt belonging to another student', function () {
    $parentUser = TenantUser::create([
        'name' => 'Parent User',
        'email' => 'parent2@school.test',
        'password' => Hash::make('password'),
        'role' => 'parent',
        'is_active' => true,
    ]);

    $parent = ParentProfile::create([
        'user_id' => $parentUser->id,
        'first_name' => 'Suresh',
        'last_name' => 'Verma',
        'relation' => 'father',
        'is_active' => true,
    ]);

    $ownStudentUser = TenantUser::create([
        'name' => 'Own Student',
        'email' => 'own@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $ownStudent = StudentProfile::create([
        'user_id' => $ownStudentUser->id,
        'admission_number' => 'ADM-PP-002',
        'first_name' => 'Own',
        'last_name' => 'Student',
        'status' => 'active',
    ]);

    ParentStudentLink::create([
        'parent_profile_id' => $parent->id,
        'student_profile_id' => $ownStudent->id,
        'relation' => 'father',
        'is_primary' => true,
    ]);

    $otherStudentUser = TenantUser::create([
        'name' => 'Other Student',
        'email' => 'other@student.test',
        'password' => Hash::make('password'),
        'role' => 'student',
        'is_active' => true,
    ]);

    $otherStudent = StudentProfile::create([
        'user_id' => $otherStudentUser->id,
        'admission_number' => 'ADM-PP-003',
        'first_name' => 'Other',
        'last_name' => 'Student',
        'status' => 'active',
    ]);

    $otherCollection = FeeCollection::create([
        'receipt_number' => FeeCollection::generateReceiptNumber(),
        'student_profile_id' => $otherStudent->id,
        'collected_by' => $parentUser->id,
        'payment_mode' => 'upi',
        'total_amount' => 2000.00,
        'collection_date' => now()->toDateString(),
    ]);

    Auth::guard('tenant')->login($parentUser);

    $controller = app(ParentPortalController::class);

    expect(fn () => $controller->childFeeReceipt($ownStudent->id, $otherCollection))
        ->toThrow(HttpException::class);

    expect(fn () => $controller->childFeeReceipt($otherStudent->id, $otherCollection))
        ->toThrow(HttpException::class);
});
