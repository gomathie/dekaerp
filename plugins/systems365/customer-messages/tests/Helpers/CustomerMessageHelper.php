<?php

use Systems365\CustomerMessage\Enums\Audience;
use Systems365\CustomerMessage\Models\Message;
use Systems365\CustomerMessage\Services\CompanyProvisioner;
use Systems365\CustomerMessage\Support\CustomerMessageAccess;
use Systems365\Partner\Models\Partner;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\CompanySmsProviderType;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\CompanySmsProvider;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/SecurityHelper.php';

class CustomerMessageHelper
{
    public const PERMISSIONS = [
        'view_any_customer_message_message',
        'view_customer_message_message',
        'create_customer_message_message',
        'update_customer_message_message',
        'delete_customer_message_message',
        'send_customer_message_message',
    ];

    public static function install(): void
    {
        TestBootstrapHelper::ensurePluginInstalled('contacts');
        TestBootstrapHelper::ensurePluginInstalled('customer-messages');

        CustomerMessageAccess::flush();
    }

    public static function company(array $overrides = []): Company
    {
        return CompanyHelper::company($overrides);
    }

    public static function enable(Company $company): Company
    {
        app(CompanyProvisioner::class)->enable($company);

        CustomerMessageAccess::flush();

        return $company;
    }

    /**
     * A member of the company who may send messages.
     */
    public static function sender(Company $company, ?array $permissions = null): User
    {
        return CompanyHelper::actingAsCompanyUser($company, $permissions ?? self::PERMISSIONS);
    }

    public static function customer(Company $company, array $overrides = []): Partner
    {
        return Partner::withoutGlobalScopes()->create([
            'account_type' => 'individual',
            'name'         => 'Customer '.fake()->unique()->numerify('####'),
            'email'        => fake()->unique()->safeEmail(),
            'mobile'       => '+233244000'.fake()->unique()->numerify('###'),
            'phone'        => null,
            'company_id'   => $company->id,
            ...$overrides,
        ]);
    }

    public static function smsProvider(Company $company): CompanySmsProvider
    {
        $record = new CompanySmsProvider;
        $record->forceFill([
            'company_id'  => $company->getKey(),
            'provider'    => CompanySmsProviderType::MnotifyBms->value,
            'options'     => ['api_key' => 'Synthetic-mnotify-key', 'sender_id' => 'DEKA'],
            'is_active'   => true,
            'verified_at' => now(),
        ])->save();

        return $record;
    }

    public static function message(Company $company, array $overrides = []): Message
    {
        $message = new Message;
        $message->fill([
            'company_id'  => $company->id,
            'title'       => 'Christmas greeting',
            'send_sms'    => false,
            'send_email'  => true,
            'audience'    => Audience::Picked,
            'partner_ids' => [],
            'subject'     => 'Season\'s greetings',
            'body'        => 'Merry Christmas {name}, from {company}.',
            ...$overrides,
        ])->save();

        return $message->refresh();
    }
}
