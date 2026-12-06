<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Demo requests from the public landing page, followed up from the admin console. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('mobile', 20);
            $table->string('email', 190)->nullable();
            $table->string('business', 150)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('team_size', 10)->nullable();
            $table->text('message')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('contacted_at')->nullable();
            $table->foreignId('contacted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['contacted_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_requests');
    }
};
