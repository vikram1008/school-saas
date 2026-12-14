<?php

use App\Services\LoginCredentialService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('login_id', 32)->nullable()->after('name');
            $table->unique('login_id');
            $table->string('email')->nullable()->change();
        });

        $connectionName = $this->getConnection() ?: Schema::getConnection()->getName();
        $db = DB::connection($connectionName);

        $users = $db->table('users')
            ->whereIn('role', ['student', 'parent'])
            ->whereNull('login_id')
            ->get(['id', 'name', 'email', 'role', 'created_at']);

        if ($users->isEmpty()) {
            return;
        }

        $service = app(LoginCredentialService::class);
        $studentProfiles = $db->table('student_profiles')
            ->whereIn('user_id', $users->where('role', 'student')->pluck('id'))
            ->get(['user_id', 'first_name', 'last_name', 'admission_year'])
            ->keyBy('user_id');

        $parentProfiles = $db->table('parent_profiles')
            ->whereIn('user_id', $users->where('role', 'parent')->pluck('id'))
            ->get(['user_id', 'first_name', 'last_name'])
            ->keyBy('user_id');

        foreach ($users as $user) {
            if ($user->role === 'student') {
                $profile = $studentProfiles->get($user->id);
                [$firstName, $lastName] = $this->resolveNames($profile?->first_name, $profile?->last_name, $user->name);
                $year = $profile?->admission_year ? (int) $profile->admission_year : null;
                $loginId = $service->generateUniqueLoginIdForConnection($connectionName, 'ST', $firstName, $lastName, $year);
                $clearSyntheticEmail = is_string($user->email) && str_ends_with($user->email, '.student');
            } else {
                $profile = $parentProfiles->get($user->id);
                [$firstName, $lastName] = $this->resolveNames($profile?->first_name, $profile?->last_name, $user->name);
                $loginId = $service->generateUniqueLoginIdForConnection($connectionName, 'PR', $firstName, $lastName, null);
                $clearSyntheticEmail = is_string($user->email) && str_ends_with($user->email, '@parent.local');
            }

            $update = ['login_id' => $loginId];
            if ($clearSyntheticEmail) {
                $update['email'] = null;
            }

            $db->table('users')->where('id', $user->id)->update($update);
        }
    }

    public function down(): void
    {
        $connectionName = $this->getConnection() ?: Schema::getConnection()->getName();

        if (Schema::connection($connectionName)->hasIndex('users', 'users_login_id_unique')) {
            Schema::connection($connectionName)->table('users', function (Blueprint $table): void {
                $table->dropUnique(['login_id']);
            });
        }

        if (Schema::connection($connectionName)->hasColumn('users', 'login_id')) {
            Schema::connection($connectionName)->table('users', function (Blueprint $table): void {
                $table->dropColumn('login_id');
            });
        }
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveNames(?string $firstName, ?string $lastName, ?string $fullName): array
    {
        if (filled($firstName)) {
            return [(string) $firstName, (string) ($lastName ?? '')];
        }

        $parts = preg_split('/\s+/', trim((string) $fullName), 2, PREG_SPLIT_NO_EMPTY) ?: [];

        return [$parts[0] ?? '', $parts[1] ?? ''];
    }
};
