<?php

namespace Systems365\Assistant\Console\Commands;

use Filament\Facades\Filament;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Systems365\Assistant\Ai\DekaAgent;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Assistant\Services\ProviderChain;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Throwable;

/**
 * The test-question set (plan §6, H4): asks every question in
 * resources/data/evaluation.json as the given user and reports how often the
 * expected guide article was used, and what was answered where the guide has
 * no answer.
 *
 * Run by hand with a real key, never in CI: it calls the AI provider for
 * every question. Nothing is stored in conversations or counted against a
 * company's budget. The answers are written to a local file for reading,
 * never to the log.
 */
class EvaluateAnswers extends Command
{
    protected $signature = 'assistant:evaluate
        {--user= : Id of the user to ask as (their guide audience applies)}
        {--company= : Id of the company to ask in}
        {--only= : Ask only the first N questions}';

    protected $description = 'Ask the Ask DEKA test questions and report the pass mark (calls the AI provider)';

    public function handle(CompanyContext $companies): int
    {
        $user = User::query()->find((int) $this->option('user'));
        $companyId = (int) $this->option('company');

        if (! $user || $companyId <= 0) {
            $this->error('Give --user and --company.');

            return self::FAILURE;
        }

        if (! ProviderChain::isAvailable()) {
            $this->error('No AI provider key is set.');

            return self::FAILURE;
        }

        $questions = json_decode((string) file_get_contents(dirname(__DIR__, 3).'/resources/data/evaluation.json'), true) ?: [];

        if ($this->option('only')) {
            $questions = array_slice($questions, 0, (int) $this->option('only'));
        }

        Auth::guard('web')->setUser($user);

        // Article links are built by the admin panel's routes.
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $results = $companies->runFor($companyId, fn (): array => array_map(
            fn (array $case): array => $this->askOne($user, $companyId, $case),
            $questions,
        ));

        $answerable = array_filter($results, fn (array $row): bool => $row['expected'] !== null);
        $right = array_filter($answerable, fn (array $row): bool => $row['cited']);
        $rate = $answerable === [] ? 0 : (int) round(count($right) / count($answerable) * 100);

        $this->table(['Expected', 'Cited', 'Question'], array_map(
            fn (array $row): array => [$row['expected'] ?? '(none)', $row['cited'] ? 'yes' : 'no', mb_substr($row['question'], 0, 60)],
            $results,
        ));

        $path = storage_path('app/assistant-evaluation-'.now()->format('Ymd-His').'.json');
        file_put_contents($path, json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info("Right article cited for {$rate}% of answerable questions (pass mark 85%).");
        $this->line("Answers, including the unanswerable ones to read by hand: {$path}");

        return $rate >= 85 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  array{question: string, article: ?string}  $case
     * @return array<string, mixed>
     */
    protected function askOne(User $user, int $companyId, array $case): array
    {
        $context = new ToolContext($user, $companyId, false);

        try {
            $response = (new DekaAgent($context))->prompt($case['question'], provider: ProviderChain::forPrompt());
            $answer = (string) $response->text;
        } catch (Throwable $exception) {
            $answer = 'FAILED: '.$exception::class;
        }

        $cited = $case['article'] !== null && collect($context->sources())
            ->contains(fn (array $source): bool => str_contains($source['url'], 'article='.$case['article']));

        return [
            'question' => $case['question'],
            'expected' => $case['article'],
            'cited'    => $cited,
            'sources'  => $context->sources(),
            'answer'   => $answer,
        ];
    }
}
