<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Money received against a sale, and the schedule it is due on. Additive: the
 * token already recorded on any existing sale is copied in as its first
 * payment, and nothing else changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 20)->comment('receipt number, RCT-0001');
            $table->unsignedBigInteger('amount')->comment('paise');
            $table->date('paid_on');
            $table->string('mode', 24);
            $table->string('instrument', 80)->nullable()->comment('cheque, UTR or transaction number');
            $table->string('bank', 80)->nullable();
            $table->string('status', 16)->default('cleared')->comment('cleared, pending or bounced');
            $table->boolean('is_token')->default(false);
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'reference']);
            $table->index(['booking_id', 'status']);
            $table->index(['company_id', 'paid_on']);
        });

        Schema::create('booking_installments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('label', 80);
            $table->unsignedBigInteger('amount')->comment('paise');
            $table->date('due_on')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['booking_id', 'position']);
            $table->index(['company_id', 'due_on']);
        });

        $this->copyTokens();
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_installments');
        Schema::dropIfExists('booking_payments');
    }

    /** Each existing token becomes that sale's first receipt. */
    private function copyTokens(): void
    {
        $next = [];

        DB::table('bookings')
            ->whereNotNull('token_amount')
            ->where('token_amount', '>', 0)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get()
            ->each(function (object $b) use (&$next): void {
                $n = $next[$b->company_id] = ($next[$b->company_id] ?? 0) + 1;

                DB::table('booking_payments')->insert([
                    'company_id' => $b->company_id,
                    'booking_id' => $b->id,
                    'reference' => 'RCT-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT),
                    'amount' => $b->token_amount,
                    'paid_on' => $b->token_paid_on ?? $b->booked_on,
                    'mode' => $b->token_mode ?? 'cash',
                    'instrument' => $b->token_reference,
                    'status' => 'cleared',
                    'is_token' => true,
                    'created_by' => $b->created_by,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }
};
