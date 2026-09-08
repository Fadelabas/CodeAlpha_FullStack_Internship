<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bean_moment_images', function (Blueprint $table) {
            $table->id();
            $table->string('image_path');
            $table->string('alt_text', 180);
            $table->foreignId('story_stage_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bean_moment_images');
    }
};
