<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 160)->unique();
            $table->boolean('is_homepage')->default(false);
            $table->boolean('show_in_nav')->default(true);
            $table->integer('nav_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->string('meta_description', 255)->nullable();
            $table->longText('html_content')->nullable();
            $table->longText('css_content')->nullable();
            $table->longText('gjs_components')->nullable();
            $table->longText('gjs_styles')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
