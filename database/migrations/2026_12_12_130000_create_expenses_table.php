<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Business expenses outside the construction site: marketing, brokerage,
 * office, travel and the rest. Amounts in paise. Agents' claims wait for a
 * manager's approval. New table only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 20);
            $table->date('spent_on');
            $table->string('category', 30);
            $table->string('title', 160);
            $table->string('paid_to', 160)->nullable();
            $table->unsignedBigInteger('amount')->comment('Paise');
            $table->string('paid_mode', 20)->nullable();
            $table->string('bill_number', 80)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('approved');
            $table->string('review_note', 200)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('receipt_path', 255)->nullable();
            $table->string('receipt_name', 255)->nullable();
            $table->string('receipt_mime', 120)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'reference']);
            $table->index(['company_id', 'spent_on']);
            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
