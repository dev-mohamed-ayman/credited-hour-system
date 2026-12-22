<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Military education is reduced to one flag on the student (students.military_education_passed):
 * the courses, their enrollments, their fee setting and their permissions go away. A student who
 * passed a course keeps it as the flag before the enrollments are dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('military_education_enrollments')) {
            DB::table('students')
                ->whereIn('id', DB::table('military_education_enrollments')->where('status', 'passed')->select('student_id'))
                ->update(['military_education_passed' => true]);
        }

        if (Schema::hasTable('military_education')) {
            DB::table('students')
                ->whereIn('id', DB::table('military_education')->where('status', 'passed')->select('student_id'))
                ->update(['military_education_passed' => true]);
        }

        Schema::dropIfExists('military_education_enrollments');
        Schema::dropIfExists('military_education_courses');
        Schema::dropIfExists('military_education');

        if (Schema::hasColumn('settings', 'military_education_default_fee')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('military_education_default_fee');
            });
        }

        Permission::query()
            ->where('name', 'like', 'military_education.%')
            ->orWhere('name', 'fee_issuance.section.military_fees')
            ->get()
            ->each->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->decimal('military_education_default_fee', 10, 2)->default(0);
        });

        Schema::create('military_education', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('level_id')->constrained();
            $table->string('status')->default('pending');
            $table->date('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('military_education_courses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('gender', ['male', 'female']);
            $table->unsignedInteger('capacity');
            $table->decimal('fee_amount', 10, 2);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('military_education_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('military_education_courses')->cascadeOnDelete();
            $table->foreignId('year_id')->nullable()->constrained()->nullOnDelete();
            $table->string('semester')->nullable();
            $table->string('status')->default('registered');
            $table->timestamps();
        });
    }
};
