<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', [
                'school_admin',
                'teacher',
                'accountant',
                'librarian',
                'receptionist',
                'parent',
                'student',
            ])->default('student')->change();
        });
    }

    public function down(): void
    {
        DB::table('users')
            ->where('role', 'receptionist')
            ->update(['role' => 'teacher']);

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', [
                'school_admin',
                'teacher',
                'accountant',
                'librarian',
                'parent',
                'student',
            ])->default('student')->change();
        });
    }
};
