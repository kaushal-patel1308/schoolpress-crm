<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->string('target_role', 80)->nullable()->after('class_id');
            $table->boolean('send_email')->default(false)->after('target_role');
            $table->unsignedInteger('emailed_count')->default(0)->after('send_email');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn(['target_role', 'send_email', 'emailed_count']);
        });
    }
};
