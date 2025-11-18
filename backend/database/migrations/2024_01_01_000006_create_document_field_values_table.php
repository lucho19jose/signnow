<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained('document_fields')->onDelete('cascade');
            $table->foreignId('signer_id')->constrained('document_signers')->onDelete('cascade');
            $table->text('value')->nullable();
            $table->timestamp('signed_at');
            $table->ipAddress('ip_address')->nullable();
            $table->timestamps();

            $table->index('field_id');
            $table->index('signer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_field_values');
    }
};
