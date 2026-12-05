<?php

namespace Systems365\Support\Filament\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Validation\ValidationException;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\CompanyMailServer;
use Systems365\Support\Models\CompanySmsProvider;
use Systems365\Support\Services\CompanyMailer;
use Systems365\Support\Services\CompanySms;

/**
 * "Email and SMS" on the company page (D16, user 2026-11-30: a button, not
 * form fields, so passwords never travel with a company save). Super Admin
 * only; every rule is in CompanyMailer, which checks the actor again.
 */
class CompanyMailServerAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'companyMailServer';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $lang = CompanyMailer::LANG;

        $this->label(__($lang.'.title'))
            ->icon('heroicon-o-envelope')
            ->color('gray')
            ->visible(fn (): bool => CompanyMailer::mayManage(auth()->user()))
            ->modalHeading(__($lang.'.title'))
            ->modalDescription(__($lang.'.description'))
            ->modalSubmitActionLabel(__($lang.'.save-and-test'))
            ->fillForm(function (Company $record): array {
                $server = CompanyMailServer::query()->where('company_id', $record->getKey())->first();
                $sms = CompanySmsProvider::query()->where('company_id', $record->getKey())->first();
                $smsOptions = $sms?->options ?? [];

                // The password is never put back into the page.
                return ($server ? $server->only(['host', 'port', 'encryption', 'username', 'from_address', 'from_name'])
                    : ['port' => 587, 'encryption' => 'tls', 'from_name' => $record->name]) + [
                        'manage_email' => true,
                        'turn_off'     => false,
                        'manage_sms'   => false,
                        'sms_turn_off' => false,
                        'provider'     => $sms?->provider,
                        'sms_username' => $smsOptions['username'] ?? null,
                        'sender_id'    => $smsOptions['sender_id'] ?? null,
                        'environment'  => $smsOptions['environment'] ?? 'live',
                    ];
            })
            ->schema(fn (Company $record): array => [
                Section::make(__($lang.'.email.section'))
                    ->schema([
                        Toggle::make('manage_email')->label(__($lang.'.email.manage'))->live(),
                        Placeholder::make('state')
                            ->hiddenLabel()
                            ->hidden(fn (Get $get): bool => ! $get('manage_email'))
                            ->content(function () use ($record, $lang): string {
                                $server = CompanyMailServer::query()->where('company_id', $record->getKey())->first();

                                return match (true) {
                                    ! $server                => __($lang.'.state.none'),
                                    $server->is_active       => __($lang.'.state.active', ['date' => $server->verified_at?->format('Y-m-d H:i')]),
                                    default                  => __($lang.'.state.inactive'),
                                }.($server?->last_failed_at ? ' '.__($lang.'.state.last-failure', ['date' => $server->last_failed_at->format('Y-m-d H:i')]) : '');
                            }),
                        Toggle::make('turn_off')
                            ->label(__($lang.'.turn-off'))
                            ->helperText(__($lang.'.turn-off-help'))
                            ->live()
                            ->visible(fn (Get $get): bool => $get('manage_email') && CompanyMailServer::query()->where('company_id', $record->getKey())->where('is_active', true)->exists()),
                        TextInput::make('host')->label(__($lang.'.host'))->required(fn (Get $get): bool => $get('manage_email') && ! $get('turn_off'))->maxLength(255)
                            ->hidden(fn (Get $get): bool => ! $get('manage_email') || (bool) $get('turn_off')),
                        Select::make('port')->label(__($lang.'.port'))->options([587 => '587', 465 => '465', 2525 => '2525', 25 => '25'])
                            ->required(fn (Get $get): bool => $get('manage_email') && ! $get('turn_off'))->hidden(fn (Get $get): bool => ! $get('manage_email') || (bool) $get('turn_off')),
                        Select::make('encryption')->label(__($lang.'.encryption'))->options(['tls' => 'TLS', 'ssl' => 'SSL'])
                            ->placeholder(__($lang.'.encryption-none'))->hidden(fn (Get $get): bool => ! $get('manage_email') || (bool) $get('turn_off')),
                        TextInput::make('username')->label(__($lang.'.username'))->maxLength(255)
                            ->hidden(fn (Get $get): bool => ! $get('manage_email') || (bool) $get('turn_off')),
                        TextInput::make('password')->label(__($lang.'.password'))->password()->maxLength(255)
                            ->helperText(__($lang.'.password-help'))->hidden(fn (Get $get): bool => ! $get('manage_email') || (bool) $get('turn_off')),
                        TextInput::make('from_address')->label(__($lang.'.from-address'))->email()->maxLength(255)
                            ->helperText(__($lang.'.from-address-help'))
                            ->required(fn (Get $get): bool => $get('manage_email') && ! $get('turn_off'))->hidden(fn (Get $get): bool => ! $get('manage_email') || (bool) $get('turn_off')),
                        TextInput::make('from_name')->label(__($lang.'.from-name'))->maxLength(255)
                            ->hidden(fn (Get $get): bool => ! $get('manage_email') || (bool) $get('turn_off')),
                    ]),
                Section::make(__($lang.'.sms.section'))
                    ->schema([
                        Toggle::make('manage_sms')->label(__($lang.'.sms.manage'))->live(),
                        Placeholder::make('sms_state')->hiddenLabel()->content(function () use ($record, $lang): string {
                            $provider = CompanySmsProvider::query()->where('company_id', $record->getKey())->first();

                            return match (true) {
                                ! $provider          => __($lang.'.sms.state.none'),
                                $provider->is_active => __($lang.'.sms.state.active', ['provider' => __($lang.'.sms.providers.'.$provider->provider), 'date' => $provider->verified_at?->format('Y-m-d H:i')]),
                                default              => __($lang.'.sms.state.inactive'),
                            }.($provider?->last_failed_at ? ' '.__($lang.'.state.last-failure', ['date' => $provider->last_failed_at->format('Y-m-d H:i')]) : '');
                        })->hidden(fn (Get $get): bool => ! $get('manage_sms')),
                        Toggle::make('sms_turn_off')->label(__($lang.'.sms.turn-off'))->helperText(__($lang.'.sms.turn-off-help'))->live()
                            ->visible(fn (Get $get): bool => $get('manage_sms') && CompanySmsProvider::query()->where('company_id', $record->getKey())->where('is_active', true)->exists()),
                        Select::make('provider')->label(__($lang.'.sms.provider'))->options([
                            'twilio'          => __($lang.'.sms.providers.twilio'),
                            'africas_talking' => __($lang.'.sms.providers.africas_talking'),
                            'mnotify_bms'     => __($lang.'.sms.providers.mnotify_bms'),
                        ])->required(fn (Get $get): bool => $get('manage_sms') && ! $get('sms_turn_off'))
                            ->live()->hidden(fn (Get $get): bool => ! $get('manage_sms') || (bool) $get('sms_turn_off')),
                        TextInput::make('account_sid')->label(__($lang.'.sms.account-sid'))->maxLength(255)
                            ->visible(fn (Get $get): bool => $get('manage_sms') && $get('provider') === 'twilio' && ! $get('sms_turn_off')),
                        TextInput::make('auth_token')->label(__($lang.'.sms.auth-token'))->password()->maxLength(255)
                            ->helperText(__($lang.'.sms.secret-help'))
                            ->visible(fn (Get $get): bool => $get('manage_sms') && $get('provider') === 'twilio' && ! $get('sms_turn_off')),
                        TextInput::make('api_key')->label(__($lang.'.sms.api-key'))->password()->maxLength(255)
                            ->helperText(__($lang.'.sms.secret-help'))
                            ->visible(fn (Get $get): bool => $get('manage_sms') && in_array($get('provider'), ['africas_talking', 'mnotify_bms'], true) && ! $get('sms_turn_off')),
                        TextInput::make('sms_username')->label(__($lang.'.sms.username'))->maxLength(255)
                            ->visible(fn (Get $get): bool => $get('manage_sms') && $get('provider') === 'africas_talking' && ! $get('sms_turn_off')),
                        Select::make('environment')->label(__($lang.'.sms.environment'))->options([
                            'live'    => __($lang.'.sms.environment-live'),
                            'sandbox' => __($lang.'.sms.environment-sandbox'),
                        ])->visible(fn (Get $get): bool => $get('manage_sms') && $get('provider') === 'africas_talking' && ! $get('sms_turn_off')),
                        TextInput::make('sender_id')->label(__($lang.'.sms.sender-id'))->maxLength(100)
                            ->visible(fn (Get $get): bool => $get('manage_sms') && in_array($get('provider'), ['twilio', 'africas_talking', 'mnotify_bms'], true) && ! $get('sms_turn_off')),
                        TextInput::make('test_phone')->label(__($lang.'.sms.test-phone'))->tel()->maxLength(32)
                            ->helperText(__($lang.'.sms.phone-help'))
                            ->required(fn (Get $get): bool => $get('manage_sms') && ! $get('sms_turn_off'))
                            ->hidden(fn (Get $get): bool => ! $get('manage_sms') || (bool) $get('sms_turn_off')),
                    ]),
            ])
            ->action(function (Company $record, array $data): void {
                $actor = auth()->user();
                $emailChanged = false;

                if (! empty($data['manage_email'])) {
                    $mailer = app(CompanyMailer::class);

                    if (! empty($data['turn_off'])) {
                        $mailer->turnOff($actor, $record);
                        Notification::make()->success()->title(__(CompanyMailer::LANG.'.turned-off'))->send();
                    } else {
                        try {
                            $mailer->saveAndTest($actor, $record, $data);
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title($exception->getMessage())->persistent()->send();

                            throw $exception;
                        }

                        Notification::make()->success()->title(__(CompanyMailer::LANG.'.saved', ['email' => $actor->email]))->send();
                    }

                    $emailChanged = true;
                }

                if (! empty($data['manage_sms'])) {
                    $sms = app(CompanySms::class);

                    if (! empty($data['sms_turn_off'])) {
                        $sms->turnOff($actor, $record);
                        Notification::make()->success()->title(__(CompanySms::LANG.'.sms.turned-off'))->send();
                    } else {
                        try {
                            $smsData = $data;
                            $smsData['username'] = $data['sms_username'] ?? null;
                            $sms->saveAndTest($actor, $record, $smsData);
                        } catch (ValidationException $exception) {
                            Notification::make()->danger()->title($exception->getMessage())->persistent()->send();

                            throw $exception;
                        }

                        Notification::make()->success()->title(__(CompanySms::LANG.'.sms.saved'))->send();
                    }

                    return;
                }

                if (! $emailChanged) {
                    throw ValidationException::withMessages(['manage_email' => __($lang.'.choose-section')]);
                }
            });
    }
}
