<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 50)->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->foreignId('incharge_teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('academic_year', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->nullable();
            $table->string('name', 255);
            $table->string('book_name', 255)->nullable();
            $table->text('description')->nullable();
            $table->decimal('max_mark', 8, 2)->nullable();
            $table->decimal('pass_mark', 8, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('class_subject', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['class_id', 'subject_id']);
        });

        // Flexible enrollment: supports Class+Subject, Class-Only, Subject-Only, and Hybrid modes
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->cascadeOnDelete();
            $table->string('roll_no', 50)->nullable();
            $table->date('enrolled_at')->nullable();
            $table->string('status', 30)->default('active');
            $table->timestamps();

            $table->index(['student_id', 'class_id']);
            $table->index(['student_id', 'subject_id']);
        });

        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('roll_no', 50)->nullable()->index();
            $table->string('gender', 20)->nullable();
            $table->date('dob')->nullable();
            $table->date('doj')->nullable();
            $table->string('blood_group', 20)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('country', 80)->nullable();
            $table->string('zipcode', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('emp_code', 50)->nullable()->index();
            $table->string('qualification', 150)->nullable();
            $table->string('position', 120)->nullable();
            $table->string('working_hours', 60)->nullable();
            $table->string('gender', 20)->nullable();
            $table->date('dob')->nullable();
            $table->date('doj')->nullable();
            $table->string('blood_group', 20)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('country', 80)->nullable();
            $table->string('zipcode', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('parent_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('relationship', 50)->default('parent');
            $table->timestamps();

            $table->unique(['parent_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_student');
        Schema::dropIfExists('teacher_profiles');
        Schema::dropIfExists('student_profiles');
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('class_subject');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('school_classes');
    }
};
