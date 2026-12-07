<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One live six-digit code per email address, for resetting a forgotten password.
 * The code itself is hashed, so a copy of this table cannot be used to sign in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_codes', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_codes');
    }
};
