<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Providers, in the order they are tried
    |--------------------------------------------------------------------------
    |
    | User decision 2026-12-10 (AQ2 widened): "the key available will power
    | it just in case one key is unavailable". A provider whose key is not set
    | is skipped; one that fails or is rate-limited hands the question to the
    | next (laravel/ai failover). Keys live only in the environment, read by
    | config/ai.php. A null model means the provider's own default.
    |
    | Anthropic first, with Haiku pinned so a library update cannot change
    | the model or its cost (AQ2).
    |
    */

    'providers' => [
        'anthropic' => env('ASSISTANT_ANTHROPIC_MODEL', 'claude-haiku-5-5'),
        'openai'    => env('ASSISTANT_OPENAI_MODEL'),
        'gemini'    => env('ASSISTANT_GEMINI_MODEL'),
        'deepseek'  => env('ASSISTANT_DEEPSEEK_MODEL'),
    ],

    /*
     * Questions one person may ask in an hour, across every company.
     */
    'questions_per_hour' => (int) env('ASSISTANT_QUESTIONS_PER_HOUR', 30),

    /*
     * Tokens a company may use in a calendar month when the Super Admin has
     * not set its own budget (AQ7: a default budget included in the plan).
     */
    'default_monthly_tokens' => (int) env('ASSISTANT_DEFAULT_MONTHLY_TOKENS', 2000000),

    /*
     * Conversations are deleted this many days after their last message (AQ6).
     */
    'retention_days' => 90,

    /*
     * Earlier messages sent back with each question, so follow-ups make sense.
     */
    'history_messages' => 10,

    /*
     * Longest question accepted, in characters.
     */
    'max_question_length' => 1000,

    'timeout_seconds' => 45,
];
