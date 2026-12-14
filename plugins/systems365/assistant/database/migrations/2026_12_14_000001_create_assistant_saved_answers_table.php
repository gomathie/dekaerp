<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Written answers to common questions, used when no AI service can
        // answer (user, 2026-12-14). Platform-wide like the guide itself, so
        // no company column: only a Super Admin writes them, and nothing in
        // them may come from one company's data.
        Schema::create('assistant_saved_answers', function (Blueprint $table) {
            $table->id();
            $table->string('question', 300);
            // Other ways people ask the same thing, one per line.
            $table->text('phrases')->nullable();
            $table->text('answer');
            $table->string('locale', 10)->default('en')->index();
            // The guide audience allowed to receive it (GuideAudience): an
            // administrator's answer is never shown to a clerk.
            $table->string('audience', 16)->default('user');
            $table->boolean('is_active')->default(true)->index();
            // written: by a Super Admin; prepared: asked of the AI from our
            // own guide, no company data; learned: an AI answer a person
            // marked Helpful. Prepared and learned start switched off until a
            // Super Admin has read them.
            $table->string('origin', 16)->default('written')->index();
            // The Helpful answer a learned draft came from. Cascade: while it
            // is unreviewed the draft holds the person's own question, so it
            // goes when their conversation goes (90 days, or Clear history).
            // Reviewing it clears this link, and the reviewed text stays.
            $table->foreignId('source_message_id')->nullable()->unique()->constrained('assistant_messages')->cascadeOnDelete();
            // The guide article a prepared answer was asked about.
            $table->string('article_id', 120)->nullable();
            $table->foreignId('reviewed_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('times_used')->default(0);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assistant_saved_answers');
    }
};
