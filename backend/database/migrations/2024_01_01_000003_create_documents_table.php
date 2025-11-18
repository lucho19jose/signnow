<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('title', 500);
            $table->text('description')->nullable();
            $table->string('reference')->nullable();
            $table->string('original_filename', 500);
            $table->string('file_path', 1000);
            $table->bigInteger('file_size');
            $table->string('file_hash', 64);
            $table->string('mime_type', 100);
            $table->integer('page_count')->default(1);
            $table->enum('status', [
                'draft', 'sent', 'in_progress', 'completed',
                'rejected', 'cancelled', 'expired'
            ])->default('draft');
            $table->foreignId('template_id')->nullable()->constrained()->onDelete('set null');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
            $table->index('created_at');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
