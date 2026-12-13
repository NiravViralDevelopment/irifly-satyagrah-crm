<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hot, warm and cold leads, and the customer's own feedback after a site visit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('rating', 10)->nullable()->after('status');
            // Who set it last: a person, a visit, a call summary or the customer's feedback.
            $table->string('rating_source', 10)->nullable()->after('rating');
            $table->timestamp('rating_set_at')->nullable()->after('rating_source');
            $table->index(['company_id', 'rating']);
        });

        Schema::table('site_visits', function (Blueprint $table) {
            $table->foreignId('follow_up_id')->nullable()->after('completed_at')->constrained()->nullOnDelete();
            $table->string('feedback_token', 40)->nullable()->unique()->after('follow_up_id');
            $table->unsignedTinyInteger('customer_rating')->nullable()->after('feedback_token');
            $table->text('customer_feedback')->nullable()->after('customer_rating');
            $table->timestamp('customer_feedback_at')->nullable()->after('customer_feedback');
        });
    }

    public function down(): void
    {
        Schema::table('site_visits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('follow_up_id');
            $table->dropUnique(['feedback_token']);
            $table->dropColumn(['feedback_token', 'customer_rating', 'customer_feedback', 'customer_feedback_at']);
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'rating']);
            $table->dropColumn(['rating', 'rating_source', 'rating_set_at']);
        });
    }
};
