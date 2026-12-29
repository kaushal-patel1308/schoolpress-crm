<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('working_hours', function (Blueprint $table) {
            $table->id();
            $table->string('label', 100);
            $table->string('begin_time', 20);
            $table->string('end_time', 20);
            $table->string('type', 20)->default('teaching'); // teaching | break
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('timetables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->nullable()->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('working_hour_id')->constrained('working_hours')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1=Mon .. 7=Sun
            $table->timestamps();

            $table->index(['class_id', 'day_of_week', 'working_hour_id']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->string('attendable_type', 20)->default('student'); // student | teacher
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->date('date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('status', 20)->default('present'); // present | absent | late
            $table->string('reason', 255)->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['attendable_type', 'date', 'class_id', 'subject_id'], 'attendance_filter_idx');
        });

        Schema::create('leave_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->nullable()->constrained('school_classes')->cascadeOnDelete();
            $table->date('leave_date');
            $table->string('description', 200);
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->string('color', 30)->default('#3b82f6');
            $table->boolean('is_public')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('event_audiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('audience_type', 50); // everyone, teachers, students, specific_classes, specific_students, specific_teachers, specific_roles
            $table->unsignedBigInteger('target_id')->nullable()->index();
            $table->string('target_role', 80)->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('message');
            $table->string('audience_type', 50)->default('everyone');
            $table->foreignId('class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('event_audiences');
        Schema::dropIfExists('events');
        Schema::dropIfExists('leave_days');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('timetables');
        Schema::dropIfExists('working_hours');
    }
};
