<?php

use App\Core\Tenancy\TenantTables;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One database, many masjids. Adds the platform tables (plans, masjids, payments),
 * a masjid_id on every tenant table, and makes document numbers and codes unique
 * per masjid instead of globally. Data from a single-masjid install is kept and
 * assigned to a first masjid created from its settings.
 */
return new class extends Migration
{
    /** [table, column] pairs that were unique globally and become unique per masjid. */
    /** The tenant tables as they were when this migration was written (TenantTables grows later). */
    private const TABLES = [
        'login_history', 'audit_logs', 'approval_records', 'application_settings', 'files', 'number_sequences',
        'areas', 'households', 'residents', 'resident_history',
        'financial_years', 'funds', 'financial_accounts', 'income_categories', 'expense_categories',
        'transactions', 'ledger_entries', 'contribution_dues', 'contribution_allocations',
        'marriage_applications', 'marriage_parties', 'marriage_witnesses', 'marriage_documents',
        'welfare_requests', 'welfare_payments', 'birth_records', 'death_records', 'events', 'announcements',
        'academic_years', 'classes', 'divisions', 'subjects', 'class_subjects',
        'teachers', 'teacher_class_assignments', 'teacher_subject_assignments', 'students', 'student_enrollments',
        'attendance_sheets', 'attendance', 'grade_scales', 'grade_scale_bands',
        'examinations', 'examination_subjects', 'marks', 'report_cards',
        'users',
    ];

    private const PER_MASJID_UNIQUE = [
        ['application_settings', 'key'],
        ['number_sequences', 'key'],
        ['areas', 'code'],
        ['households', 'code'],
        ['residents', 'code'],
        ['financial_years', 'label'],
        ['funds', 'code'],
        ['income_categories', 'code'],
        ['expense_categories', 'code'],
        ['transactions', 'voucher_no'],
        ['marriage_applications', 'application_no'],
        ['marriage_applications', 'record_no'],
        ['welfare_requests', 'request_no'],
        ['birth_records', 'registration_no'],
        ['death_records', 'registration_no'],
        ['academic_years', 'name'],
        ['academic_years', 'is_current'],
        ['classes', 'level'],
        ['subjects', 'code'],
        ['teachers', 'code'],
        ['students', 'code'],
        ['students', 'admission_no'],
    ];

    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->decimal('price_monthly', 10, 2);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('masjids', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('city', 80);
            $table->string('district', 80)->nullable();
            $table->string('state', 80)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('contact_name', 120);
            $table->string('contact_phone', 20);
            $table->string('contact_email', 190)->nullable();
            $table->foreignId('plan_id')->nullable()->constrained('plans');
            $table->string('status', 20)->default('trial')->index();
            $table->date('trial_ends_at')->nullable();
            $table->date('paid_until')->nullable();
            $table->string('suspended_reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('masjid_id')->constrained('masjids');
            $table->foreignId('plan_id')->nullable()->constrained('plans');
            $table->decimal('amount', 10, 2);
            $table->unsignedSmallInteger('months');
            $table->date('period_start');
            $table->date('period_end');
            $table->string('method', 20);
            $table->string('reference', 100)->nullable();
            $table->date('paid_on');
            $table->string('notes', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_platform_admin')->default(false)->after('is_active');
        });

        $planId = DB::table('plans')->insertGetId([
            'name' => 'Standard', 'price_monthly' => 299, 'description' => 'Everything included',
            'is_active' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        // An existing single-masjid install becomes the first masjid, with no end date.
        $defaultId = null;

        if (DB::table('users')->exists()) {
            $name = json_decode((string) DB::table('application_settings')->where('key', 'org.jamaat_name')->value('value'), true);
            $defaultId = DB::table('masjids')->insertGetId([
                'name' => (is_array($name) ? ($name['en'] ?? null) : $name) ?: 'Masjid',
                'city' => '-', 'contact_name' => '-', 'contact_phone' => '-',
                'plan_id' => $planId, 'status' => 'active', 'paid_until' => null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('masjid_id')->nullable()->after('id')->constrained('masjids');
            });

            if ($defaultId !== null) {
                DB::table($name)->update(['masjid_id' => $defaultId]);
            }

            if (! in_array($name, TenantTables::NULLABLE, true)) {
                Schema::table($name, function (Blueprint $table) {
                    $table->unsignedBigInteger('masjid_id')->nullable(false)->change();
                });
            }
        }

        foreach (self::PER_MASJID_UNIQUE as [$name, $column]) {
            Schema::table($name, function (Blueprint $table) use ($name, $column) {
                $table->dropUnique("{$name}_{$column}_unique");
                $table->unique(['masjid_id', $column]);
            });
        }
    }

    public function down(): void
    {
        foreach (self::PER_MASJID_UNIQUE as [$name, $column]) {
            Schema::table($name, function (Blueprint $table) use ($column) {
                $table->dropUnique(['masjid_id', $column]);
                $table->unique($column);
            });
        }

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('masjid_id');
            });
        }

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_platform_admin'));
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('masjids');
        Schema::dropIfExists('plans');
    }
};
