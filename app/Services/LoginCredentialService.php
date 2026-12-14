<?php

namespace App\Services;

use App\Models\ParentProfile;
use App\Models\StudentProfile;
use App\Models\TenantUser;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LoginCredentialService
{
    /**
     * Unambiguous uppercase alphanumeric characters (excludes 0, O, 1, I).
     */
    private const RANDOM_ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const STUDENT_PREFIX = 'ST';

    private const PARENT_PREFIX = 'PR';

    /**
     * Generate a unique non-guessable Student Login ID (e.g. ST-RS26-7K4M).
     */
    public function generateStudentLoginId(?string $firstName, ?string $lastName = null, ?int $year = null): string
    {
        return $this->generateUniqueLoginIdForConnection(
            (new TenantUser)->getConnectionName() ?? 'tenant',
            self::STUDENT_PREFIX,
            $firstName,
            $lastName,
            $year
        );
    }

    /**
     * Generate a unique non-guessable Parent Login ID (e.g. PR-SS26-M3P8).
     */
    public function generateParentLoginId(?string $firstName, ?string $lastName = null, ?int $year = null): string
    {
        return $this->generateUniqueLoginIdForConnection(
            (new TenantUser)->getConnectionName() ?? 'tenant',
            self::PARENT_PREFIX,
            $firstName,
            $lastName,
            $year
        );
    }

    /**
     * Create a TenantUser with a guaranteed unique Login ID, retrying if a rare concurrent collision occurs.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createUserWithUniqueLoginId(
        string $role,
        string $name,
        ?string $firstName,
        ?string $lastName,
        string $plainPassword,
        ?int $year = null,
        array $attributes = [],
    ): TenantUser {
        $prefix = $role === 'parent' ? self::PARENT_PREFIX : self::STUDENT_PREFIX;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $loginId = $this->generateUniqueLoginIdForConnection(
                (new TenantUser)->getConnectionName() ?? 'tenant',
                $prefix,
                $firstName,
                $lastName,
                $year
            );

            try {
                return TenantUser::create(array_merge([
                    'name' => $name,
                    'login_id' => $loginId,
                    'email' => null,
                    'password' => Hash::make($plainPassword),
                    'role' => $role,
                    'is_active' => true,
                ], $attributes));
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        // Final fallback with longer random suffix
        $loginId = $this->buildCandidate($prefix, $firstName, $lastName, $year, 8);

        return TenantUser::create(array_merge([
            'name' => $name,
            'login_id' => $loginId,
            'email' => null,
            'password' => Hash::make($plainPassword),
            'role' => $role,
            'is_active' => true,
        ], $attributes));
    }

    /**
     * Generate a unique Login ID checked against the given database connection.
     */
    public function generateUniqueLoginIdForConnection(
        string $connectionName,
        string $rolePrefix,
        ?string $firstName,
        ?string $lastName = null,
        ?int $year = null,
    ): string {
        $db = DB::connection($connectionName);

        for ($attempt = 0; $attempt < 25; $attempt++) {
            $candidate = $this->buildCandidate($rolePrefix, $firstName, $lastName, $year, 4);
            if (! $db->table('users')->where('login_id', $candidate)->exists()) {
                return $candidate;
            }
        }

        for ($attempt = 0; $attempt < 25; $attempt++) {
            $candidate = $this->buildCandidate($rolePrefix, $firstName, $lastName, $year, 6);
            if (! $db->table('users')->where('login_id', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $this->buildCandidate($rolePrefix, $firstName, $lastName, $year, 8);
    }

    /**
     * Compute the deterministic default password for a StudentProfile.
     */
    public function defaultStudentPassword(StudentProfile $student): string
    {
        return $this->defaultStudentPasswordFromDetails(
            firstName: $student->first_name,
            dateOfBirth: $student->date_of_birth,
            admissionYear: $student->admission_year ? (int) $student->admission_year : null,
            admissionNumber: $student->admission_number,
        );
    }

    /**
     * Compute the deterministic default password from raw student attributes (Name + DOB/Year).
     */
    public function defaultStudentPasswordFromDetails(
        ?string $firstName,
        CarbonInterface|string|null $dateOfBirth = null,
        ?int $admissionYear = null,
        ?string $admissionNumber = null,
    ): string {
        $nameToken = $this->extractNameToken($firstName, 'Stud');

        if ($dateOfBirth !== null && $dateOfBirth !== '') {
            $dob = $dateOfBirth instanceof CarbonInterface
                ? $dateOfBirth
                : Carbon::parse((string) $dateOfBirth);

            return $nameToken.'@'.$dob->format('dmY');
        }

        $year = $admissionYear ?: (int) now()->year;
        $admClean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $admissionNumber) ?? '');
        $admTail = $admClean !== '' ? substr($admClean, -4) : '0001';

        return $nameToken.'@'.$year.$admTail;
    }

    /**
     * Compute the deterministic default password for a ParentProfile.
     */
    public function defaultParentPassword(ParentProfile $parent, ?StudentProfile $student = null): string
    {
        $year = $student?->admission_year
            ? (int) $student->admission_year
            : ($parent->created_at?->year ?? (int) now()->year);

        return $this->defaultParentPasswordFromDetails(
            firstName: $parent->first_name,
            mobile: $parent->mobile ?? $parent->phone,
            year: $year,
        );
    }

    /**
     * Compute the deterministic default password from raw parent attributes (Name + Mobile tail + Year).
     */
    public function defaultParentPasswordFromDetails(
        ?string $firstName,
        ?string $mobile = null,
        ?int $year = null,
    ): string {
        $nameToken = $this->extractNameToken($firstName, 'Prnt');
        $digits = preg_replace('/\D+/', '', (string) $mobile) ?? '';
        $tail = strlen($digits) >= 4
            ? substr($digits, -4)
            : str_pad($digits, 4, '0', STR_PAD_LEFT);
        $yr = substr((string) ($year ?: now()->year), -2);

        return $nameToken.'@'.$tail.$yr;
    }

    private function buildCandidate(
        string $rolePrefix,
        ?string $firstName,
        ?string $lastName,
        ?int $year,
        int $randomLength,
    ): string {
        $initials = $this->extractInitials($firstName, $lastName, $rolePrefix);
        $yr = substr((string) ($year ?: now()->year), -2);
        $suffix = $this->randomUnambiguousCode($randomLength);

        return "{$rolePrefix}-{$initials}{$yr}-{$suffix}";
    }

    private function extractInitials(?string $firstName, ?string $lastName, string $fallback): string
    {
        $firstClean = strtoupper(preg_replace('/[^A-Za-z]/', '', Str::ascii((string) $firstName)) ?? '');
        $lastClean = strtoupper(preg_replace('/[^A-Za-z]/', '', Str::ascii((string) $lastName)) ?? '');

        if ($firstClean !== '' && $lastClean !== '') {
            return substr($firstClean, 0, 1).substr($lastClean, 0, 1);
        }

        $combined = $firstClean.$lastClean;
        if (strlen($combined) >= 2) {
            return substr($combined, 0, 2);
        }

        if ($combined !== '') {
            return str_pad($combined, 2, 'X');
        }

        return substr(strtoupper($fallback), 0, 2);
    }

    private function extractNameToken(?string $firstName, string $fallback): string
    {
        $ascii = preg_replace('/[^A-Za-z]/', '', Str::ascii((string) $firstName)) ?? '';
        if ($ascii === '') {
            return $fallback;
        }

        return ucfirst(strtolower(substr($ascii, 0, 4)));
    }

    private function randomUnambiguousCode(int $length): string
    {
        $alphabet = self::RANDOM_ALPHABET;
        $maxIndex = strlen($alphabet) - 1;
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= $alphabet[random_int(0, $maxIndex)];
        }

        return $code;
    }
}
