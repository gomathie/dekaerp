<?php

namespace Systems365\Assistant\Console\Commands;

use Illuminate\Console\Command;
use Systems365\Assistant\Models\Conversation;

/**
 * Deletes conversations whose last message is older than the retention period
 * (AQ6, user 2026-12-10: "all users, 90 days"). Their messages go with them
 * (foreign key cascade).
 *
 * A query delete, not model deletes: it runs with no user, and the read-only
 * guard would otherwise refuse the cleanup for a company whose trial ended,
 * keeping its conversations past the promised 90 days.
 */
class PruneConversations extends Command
{
    protected $signature = 'assistant:prune';

    protected $description = 'Delete Ask DEKA conversations older than the retention period';

    public function handle(): int
    {
        $cutoff = now()->subDays(max(1, (int) config('assistant.retention_days', 90)));

        $deleted = Conversation::withoutGlobalScopes()
            ->where(function ($query) use ($cutoff): void {
                $query->where('last_message_at', '<', $cutoff)
                    ->orWhere(fn ($query) => $query->whereNull('last_message_at')->where('created_at', '<', $cutoff));
            })
            ->delete();

        $this->info("Deleted {$deleted} conversation(s).");

        return self::SUCCESS;
    }
}
