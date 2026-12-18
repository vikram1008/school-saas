<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_vehicles', function (Blueprint $table): void {
            $table->id();
            $table->string('vehicle_code', 40)->unique();
            $table->string('registration_number', 40)->unique();
            $table->string('name', 120)->nullable();
            $table->string('vehicle_type', 30)->default('bus');
            $table->string('make_model', 120)->nullable();
            $table->unsignedSmallInteger('seating_capacity')->default(40);
            $table->string('fuel_type', 30)->default('diesel');
            $table->unsignedInteger('current_odometer')->default(0);
            $table->string('gps_device_id', 80)->nullable();
            $table->string('gps_tracking_url', 255)->nullable();
            $table->string('insurance_provider', 120)->nullable();
            $table->string('insurance_policy_number', 80)->nullable();
            $table->date('insurance_expiry_date')->nullable();
            $table->date('fitness_expiry_date')->nullable();
            $table->date('pollution_expiry_date')->nullable();
            $table->date('permit_expiry_date')->nullable();
            $table->date('road_tax_expiry_date')->nullable();
            $table->boolean('has_cctv')->default(false);
            $table->boolean('has_first_aid')->default(true);
            $table->boolean('has_fire_extinguisher')->default(true);
            $table->boolean('has_speed_governor')->default(false);
            $table->string('status', 30)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'vehicle_type']);
            $table->index('insurance_expiry_date');
            $table->index('fitness_expiry_date');
            $table->index('pollution_expiry_date');
            $table->index('permit_expiry_date');
        });

        Schema::create('transport_staff', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_profile_id')
                ->nullable()
                ->constrained('staff_profiles')
                ->nullOnDelete();
            $table->string('role', 30)->default('driver');
            $table->string('employee_code', 40)->nullable();
            $table->string('name', 120);
            $table->string('name_hi', 120)->nullable();
            $table->string('phone', 30);
            $table->string('emergency_phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('license_number', 60)->nullable();
            $table->string('license_type', 40)->nullable();
            $table->date('license_expiry_date')->nullable();
            $table->string('badge_number', 50)->nullable();
            $table->boolean('police_verified')->default(false);
            $table->date('police_verification_date')->nullable();
            $table->date('joining_date')->nullable();
            $table->string('status', 30)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['role', 'status']);
            $table->index('license_expiry_date');
        });

        Schema::create('transport_routes', function (Blueprint $table): void {
            $table->id();
            $table->string('route_code', 40)->unique();
            $table->string('name', 140);
            $table->string('name_hi', 140)->nullable();
            $table->foreignId('vehicle_id')
                ->nullable()
                ->constrained('transport_vehicles')
                ->nullOnDelete();
            $table->foreignId('driver_id')
                ->nullable()
                ->constrained('transport_staff')
                ->nullOnDelete();
            $table->foreignId('attendant_id')
                ->nullable()
                ->constrained('transport_staff')
                ->nullOnDelete();
            $table->string('start_point', 140)->nullable();
            $table->string('end_point', 140)->nullable();
            $table->string('morning_start_time', 10)->nullable();
            $table->string('afternoon_departure_time', 10)->nullable();
            $table->decimal('distance_km', 7, 2)->nullable();
            $table->decimal('default_monthly_fee', 10, 2)->default(0);
            $table->string('status', 30)->default('active');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'vehicle_id']);
        });

        Schema::create('transport_stops', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transport_route_id')
                ->constrained('transport_routes')
                ->cascadeOnDelete();
            $table->string('name', 140);
            $table->string('name_hi', 140)->nullable();
            $table->string('landmark', 160)->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->string('pickup_time', 10)->nullable();
            $table->string('drop_time', 10)->nullable();
            $table->decimal('distance_km', 7, 2)->nullable();
            $table->decimal('monthly_fee', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['transport_route_id', 'sort_order']);
        });

        Schema::create('transport_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')
                ->nullable()
                ->constrained('academic_years')
                ->nullOnDelete();
            $table->string('passenger_type', 20)->default('student');
            $table->foreignId('student_profile_id')
                ->nullable()
                ->constrained('student_profiles')
                ->cascadeOnDelete();
            $table->foreignId('staff_profile_id')
                ->nullable()
                ->constrained('staff_profiles')
                ->cascadeOnDelete();
            $table->foreignId('transport_route_id')
                ->constrained('transport_routes')
                ->cascadeOnDelete();
            $table->foreignId('pickup_stop_id')
                ->nullable()
                ->constrained('transport_stops')
                ->nullOnDelete();
            $table->foreignId('drop_stop_id')
                ->nullable()
                ->constrained('transport_stops')
                ->nullOnDelete();
            $table->string('trip_type', 20)->default('both');
            $table->string('seat_number', 20)->nullable();
            $table->string('pass_number', 40)->unique();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->decimal('monthly_fee', 10, 2)->default(0);
            $table->boolean('sync_fee_head')->default(true);
            $table->string('status', 30)->default('active');
            $table->text('notes')->nullable();
            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['academic_year_id', 'status']);
            $table->index(['transport_route_id', 'status']);
            $table->index(['passenger_type', 'student_profile_id', 'status'], 'ta_student_status_idx');
            $table->index(['passenger_type', 'staff_profile_id', 'status'], 'ta_staff_status_idx');
        });

        Schema::create('transport_fuel_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transport_vehicle_id')
                ->constrained('transport_vehicles')
                ->cascadeOnDelete();
            $table->date('log_date');
            $table->string('fuel_type', 30)->default('diesel');
            $table->decimal('quantity_liters', 8, 2);
            $table->decimal('rate_per_liter', 8, 2);
            $table->decimal('total_cost', 10, 2);
            $table->unsignedInteger('odometer_km')->nullable();
            $table->unsignedInteger('distance_covered_km')->nullable();
            $table->string('fuel_station', 140)->nullable();
            $table->string('receipt_number', 60)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['transport_vehicle_id', 'log_date']);
            $table->index('log_date');
        });

        Schema::create('transport_maintenance_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transport_vehicle_id')
                ->constrained('transport_vehicles')
                ->cascadeOnDelete();
            $table->date('service_date');
            $table->string('category', 40)->default('routine');
            $table->string('title', 160);
            $table->string('vendor_name', 140)->nullable();
            $table->string('invoice_number', 60)->nullable();
            $table->decimal('cost', 10, 2)->default(0);
            $table->unsignedInteger('odometer_km')->nullable();
            $table->date('next_service_date')->nullable();
            $table->unsignedInteger('next_service_odometer')->nullable();
            $table->string('status', 30)->default('completed');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['transport_vehicle_id', 'service_date'], 'tml_vehicle_service_date_idx');
            $table->index(['status', 'next_service_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_maintenance_logs');
        Schema::dropIfExists('transport_fuel_logs');
        Schema::dropIfExists('transport_allocations');
        Schema::dropIfExists('transport_stops');
        Schema::dropIfExists('transport_routes');
        Schema::dropIfExists('transport_staff');
        Schema::dropIfExists('transport_vehicles');
    }
};
