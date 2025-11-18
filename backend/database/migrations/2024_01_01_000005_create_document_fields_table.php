<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_fields', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('document_id')->constrained()->onDelete('cascade');
            $table->foreignId('signer_id')->nullable()->constrained('document_signers')->onDelete('cascade');
            $table->enum('type', [
                'signature', 'initials', 'text', 'date',
                'checkbox', 'email', 'name'
            ]);
            $table->string('label');
            $table->integer('page_number');
            $table->decimal('x_position', 10, 2);
            $table->decimal('y_position', 10, 2);
            $table->decimal('width', 10, 2);
            $table->decimal('height', 10, 2);
            $table->boolean('is_required')->default(true);
            $table->text('default_value')->nullable();
            $table->json('validation_rules')->nullable();
            $table->integer('order_index')->default(0);
            $table->timestamps();

            $table->index('document_id');
            $table->index('signer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_fields');
    }
};
