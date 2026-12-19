<?php

use Illuminate\Support\Facades\RateLimiter;
use Systems365\Assistant\Ai\DekaAgent;
use Systems365\Assistant\Models\CompanySetting;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/SecurityHelper.php';

class AssistantHelper
{
    public static function install(): void
    {
        TestBootstrapHelper::ensurePluginInstalled('assistant');

        // One provider with a key, so questions are not refused for lack of
        // one. The agent is always faked: no test reaches a real provider.
        config([
            'ai.providers.anthropic.key' => 'test-key',
            'ai.providers.openai.key'    => null,
            'ai.providers.gemini.key'    => null,
            'ai.providers.deepseek.key'  => null,
        ]);
    }

    public static function company(array $overrides = []): Company
    {
        return CompanyHelper::company($overrides);
    }

    public static function enable(Company $company, bool $dataTools = false, bool $procedureText = false): Company
    {
        $setting = CompanySetting::forCompany($company->id);
        $setting->forceFill([
            'is_enabled'              => true,
            'data_tools_enabled'      => $dataTools,
            'procedures_text_enabled' => $procedureText,
        ])->save();

        return $company;
    }

    public static function user(Company $company, array $permissions = ['page_assistant_ask_deka']): User
    {
        $user = CompanyHelper::actingAsCompanyUser($company, $permissions);

        RateLimiter::clear('assistant:questions:'.$user->getKey());

        return $user;
    }

    /**
     * Fakes every answer. Stray prompts fail the test.
     */
    public static function fakeAnswers(array|Closure $responses = ['An answer.']): void
    {
        DekaAgent::fake($responses)->preventStrayPrompts();
    }
}
