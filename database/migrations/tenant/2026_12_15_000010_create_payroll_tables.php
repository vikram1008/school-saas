<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_components', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('name_hi', 120)->nullable();
            $table->string('code', 40)->unique();
            $table->enum('type', ['earning', 'deduction'])->default('earning');
            $table->enum('calculation_type', ['fixed', 'percentage_of_basic', 'percentage_of_gross'])->default('fixed');
            $table->decimal('default_value', 10, 2)->default(0);
            $table->boolean('is_taxable')->default(true);
            $table->boolean('is_statutory')->default(false);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'is_active', 'sort_order']);
        });

        $now = now();
        DB::table('salary_components')->insert([
            [
                'name' => 'Basic Salary',
                'name_hi' => 'मूल वेतन',
                'code' => 'BASIC',
                'type' => 'earning',
                'calculation_type' => 'fixed',
                'default_value' => 0,
                'is_taxable' => true,
                'is_statutory' => false,
                'is_system' => false,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'House Rent Allowance (HRA)',
                'name_hi' => 'मकान किराया भत्ता (HRA)',
                'code' => 'HRA',
                'type' => 'earning',
                'calculation_type' => 'percentage_of_basic',
                'default_value' => 40,
                'is_taxable' => true,
                'is_statutory' => false,
                'is_system' => false,
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Dearness Allowance (DA)',
                'name_hi' => 'महंगाई भत्ता (DA)',
                'code' => 'DA',
                'type' => 'earning',
                'calculation_type' => 'percentage_of_basic',
                'default_value' => 10,
                'is_taxable' => true,
                'is_statutory' => false,
                'is_system' => false,
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Conveyance Allowance',
                'name_hi' => 'यात्रा भत्ता',
                'code' => 'TA',
                'type' => 'earning',
                'calculation_type' => 'fixed',
                'default_value' => 1600,
                'is_taxable' => true,
                'is_statutory' => false,
                'is_system' => false,
                'is_active' => true,
                'sort_order' => 4,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Medical Allowance',
                'name_hi' => 'चिकित्सा भत्ता',
                'code' => 'MED',
                'type' => 'earning',
                'calculation_type' => 'fixed',
                'default_value' => 1250,
                'is_taxable' => false,
                'is_statutory' => false,
                'is_active' => true,
                'is_system' => false,
                'sort_order' => 5,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Provident Fund (PF)',
                'name_hi' => 'भविष्य निधि (PF)',
                'code' => 'PF',
                'type' => 'deduction',
                'calculation_type' => 'percentage_of_basic',
                'default_value' => 12,
                'is_taxable' => false,
                'is_statutory' => true,
                'is_system' => false,
                'is_active' => true,
                'sort_order' => 6,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Professional Tax / TDS',
                'name_hi' => 'व्यावसायिक कर / टीडीएस',
                'code' => 'PT',
                'type' => 'deduction',
                'calculation_type' => 'fixed',
                'default_value' => 200,
                'is_taxable' => false,
                'is_statutory' => true,
                'is_system' => false,
                'is_active' => true,
                'sort_order' => 7,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Salary Advance Recovery',
                'name_hi' => 'अग्रिम वेतन कटौती',
                'code' => 'ADV',
                'type' => 'deduction',
                'calculation_type' => 'fixed',
                'default_value' => 0,
                'is_taxable' => false,
                'is_statutory' => false,
                'is_system' => false,
                'is_active' => true,
                'sort_order' => 8,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        Schema::create('staff_salary_structures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_profile_id')
                ->constrained('staff_profiles')
                ->cascadeOnDelete();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->decimal('gross_salary', 12, 2)->default(0);
            $table->decimal('total_deductions', 12, 2)->default(0);
            $table->decimal('net_salary', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['staff_profile_id', 'effective_from']);
            $table->index(['staff_profile_id', 'is_active']);
        });

        Schema::create('staff_salary_structure_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_salary_structure_id')
                ->constrained('staff_salary_structures')
                ->cascadeOnDelete();
            $table->foreignId('salary_component_id')
                ->constrained('salary_components')
                ->restrictOnDelete();
            $table->enum('calculation_type', ['fixed', 'percentage_of_basic', 'percentage_of_gross'])->default('fixed');
            $table->decimal('rate_or_amount', 10, 2)->default(0);
            $table->decimal('monthly_amount', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['staff_salary_structure_id', 'salary_component_id'], 'unique_structure_component');
        });

        Schema::create('payroll_runs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('period_label', 50);
            $table->enum('status', ['draft', 'locked'])->default('draft');
            $table->unsignedTinyInteger('working_days')->default(0);
            $table->unsignedInteger('total_staff_count')->default(0);
            $table->decimal('total_gross', 14, 2)->default(0);
            $table->decimal('total_deductions', 14, 2)->default(0);
            $table->decimal('total_net', 14, 2)->default(0);
            $table->decimal('total_paid', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('generated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('generated_at')->nullable();
            $table->foreignId('locked_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();

            $table->unique(['year', 'month']);
            $table->index(['status', 'year', 'month']);
        });

        Schema::create('payroll_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_run_id')
                ->constrained('payroll_runs')
                ->cascadeOnDelete();
            $table->foreignId('staff_profile_id')
                ->constrained('staff_profiles')
                ->cascadeOnDelete();
            $table->foreignId('staff_salary_structure_id')
                ->nullable()
                ->constrained('staff_salary_structures')
                ->nullOnDelete();
            $table->string('payslip_number', 40)->unique();
            $table->decimal('working_days', 5, 2)->default(0);
            $table->decimal('present_days', 5, 2)->default(0);
            $table->decimal('late_days', 5, 2)->default(0);
            $table->decimal('half_days', 5, 2)->default(0);
            $table->decimal('paid_leave_days', 5, 2)->default(0);
            $table->decimal('unpaid_leave_days', 5, 2)->default(0);
            $table->decimal('absent_days', 5, 2)->default(0);
            $table->decimal('lop_days', 5, 2)->default(0);
            $table->decimal('payable_days', 5, 2)->default(0);
            $table->decimal('structure_gross', 12, 2)->default(0);
            $table->decimal('lop_deduction', 12, 2)->default(0);
            $table->decimal('bonus_adjustment', 12, 2)->default(0);
            $table->decimal('deduction_adjustment', 12, 2)->default(0);
            $table->string('adjustment_reason', 255)->nullable();
            $table->decimal('gross_earnings', 12, 2)->default(0);
            $table->decimal('structure_deductions', 12, 2)->default(0);
            $table->decimal('total_deductions', 12, 2)->default(0);
            $table->decimal('net_payable', 12, 2)->default(0);
            $table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid');
            $table->date('payment_date')->nullable();
            $table->string('payment_mode', 30)->nullable();
            $table->string('payment_reference', 120)->nullable();
            $table->string('payment_notes', 255)->nullable();
            $table->foreignId('paid_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->json('staff_snapshot')->nullable();
            $table->timestamps();

            $table->unique(['payroll_run_id', 'staff_profile_id']);
            $table->index(['staff_profile_id', 'payment_status']);
        });

        Schema::create('payroll_item_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_item_id')
                ->constrained('payroll_items')
                ->cascadeOnDelete();
            $table->foreignId('salary_component_id')
                ->nullable()
                ->constrained('salary_components')
                ->nullOnDelete();
            $table->string('name', 120);
            $table->string('name_hi', 120)->nullable();
            $table->enum('type', ['earning', 'deduction']);
            $table->decimal('amount', 12, 2)->default(0);
            $table->boolean('is_system_lop')->default(false);
            $table->boolean('is_adjustment')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['payroll_item_id', 'type', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_item_lines');
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('staff_salary_structure_items');
        Schema::dropIfExists('staff_salary_structures');
        Schema::dropIfExists('salary_components');
    }
};
