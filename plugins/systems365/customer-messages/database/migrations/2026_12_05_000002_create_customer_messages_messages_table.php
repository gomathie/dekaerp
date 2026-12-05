<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_messages_messages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->cascadeOnDelete();

            $table->string('title');
            $table->boolean('send_sms')->default(false);
            $table->boolean('send_email')->default(false);

            // one, tag, all or picked. The customers themselves are read when
            // the message goes out, so a tag or "all" includes later customers.
            $table->string('audience')->default('one');

            $table->foreignId('tag_id')
                ->nullable()
                ->constrained('partners_tags')
                ->nullOnDelete();

            $table->json('partner_ids')->nullable();

            $table->string('subject')->nullable();
            $table->text('body');

            // An important notice also reaches customers who said no to
            // messages (user, 2026-12-05). Who turned it on is kept.
            $table->boolean('is_important')->default(false);

            $table->foreignId('important_by_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('status')->default('draft')->index();
            $table->timestamp('send_at')->nullable()->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();

            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);

            $table->foreignId('creator_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('scheduled_by_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_messages_messages');
    }
};
