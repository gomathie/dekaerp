<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A customer who said no to messages from one company. Per company:
        // saying no to one business is not saying no to another.
        Schema::create('customer_messages_opt_outs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->cascadeOnDelete();

            $table->foreignId('partner_id')
                ->constrained('partners_partners')
                ->cascadeOnDelete();

            // staff or link
            $table->string('source');

            $table->foreignId('recorded_by_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['company_id', 'partner_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_messages_opt_outs');
    }
};
