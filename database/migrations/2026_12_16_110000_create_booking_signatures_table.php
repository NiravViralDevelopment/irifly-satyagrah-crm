<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Booking forms sent to the buyer to sign on screen: the private link, what
 * the form said when it was sent, the drawn signature, the signed PDF and
 * the audit trail of who opened and signed it, when and from where.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_signatures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('token', 40)->unique();
            // pending, signed or cancelled
            $table->string('status', 12)->default('pending');
            $table->string('signer_name', 150);
            $table->string('signer_mobile', 20)->nullable();
            // SHA-256 of the form's contents when the link was sent; signing is refused if the sale changed since.
            $table->string('document_hash', 64);
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('viewed_at')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->string('signed_name', 150)->nullable();
            $table->string('signature_path')->nullable();
            $table->string('signed_ip', 45)->nullable();
            $table->string('signed_user_agent', 255)->nullable();
            $table->string('pdf_path')->nullable();
            $table->string('pdf_hash', 64)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->json('events')->nullable();
            $table->timestamps();
            $table->index(['booking_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_signatures');
    }
};
