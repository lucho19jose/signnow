<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_signers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('document_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('email');
            $table->string('phone', 50)->nullable();
            $table->string('company')->nullable();
            $table->string('job_title')->nullable();
            $table->enum('role', ['signer', 'approver', 'cc', 'observer'])->default('signer');
            $table->integer('order_index')->default(1);
            $table->enum('signing_order', ['sequential', 'parallel'])->default('parallel');
            $table->enum('status', ['pending', 'viewed', 'signed', 'rejected', 'expired'])->default('pending');
            $table->string('access_token', 100)->unique();
            $table->text('personal_message')->nullable();
            $table->string('verification_method', 50)->nullable();
            $table->boolean('require_authentication')->default(false);
            $table->boolean('can_delegate')->default(false);
            $table->boolean('can_reject')->default(true);
            $table->timestamp('signed_at')->nullable();
            $table->timestamp('viewed_at')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['document_id', 'status']);
            $table->index('email');
            $table->index('access_token');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_signers');
    }
};
