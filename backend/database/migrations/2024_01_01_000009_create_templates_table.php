<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('templates', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name', 500);
            $table->text('description')->nullable();
            $table->string('category', 100)->nullable();
            $table->string('file_path', 1000);
            $table->string('thumbnail_path', 1000)->nullable();
            $table->boolean('is_public')->default(false);
            $table->boolean('is_shared')->default(false);
            $table->integer('usage_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index('user_id');
            $table->index('is_public');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('templates');
    }
};
