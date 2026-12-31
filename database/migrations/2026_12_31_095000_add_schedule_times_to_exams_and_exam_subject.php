<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->time('start_time')->nullable()->after('start_date');
            $table->time('end_time')->nullable()->after('end_date');
        });

        Schema::table('exam_subject', function (Blueprint $table) {
            $table->date('exam_date')->nullable()->after('subject_id');
            $table->time('start_time')->nullable()->after('exam_date');
            $table->time('end_time')->nullable()->after('start_time');
            $table->string('room', 80)->nullable()->after('end_time');
        });
    }

    public function down(): void
    {
        Schema::table('exam_subject', function (Blueprint $table) {
            $table->dropColumn(['exam_date', 'start_time', 'end_time', 'room']);
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['start_time', 'end_time']);
        });
    }
};
