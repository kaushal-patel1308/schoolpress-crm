<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_boxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('box_number');
            $table->string('box_label', 120);
            $table->boolean('is_custom')->default(false);
            $table->boolean('reupload_allowed')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'box_number']);
        });

        Schema::create('payment_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('box_id')->unique()->constrained('payment_boxes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('file_name', 255);
            $table->string('stored_name', 255);
            $table->string('relative_path', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('status', 20)->default('draft'); // draft | submitted
            $table->dateTime('uploaded_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'status']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 120)->unique();
            $table->longText('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('payment_files');
        Schema::dropIfExists('payment_boxes');
    }
};
