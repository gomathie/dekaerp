<?php

namespace Webkul\Support\Filament\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Validation\ValidationException;
use Webkul\Support\Models\Company;
use Webkul\Support\Models\CompanyMailServer;
use Webkul\Support\Services\CompanyMailer;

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

                // The password is never put back into the page.
                return $server ? $server->only(['host', 'port', 'encryption', 'username', 'from_address', 'from_name']) + ['turn_off' => false]
                    : ['port' => 587, 'encryption' => 'tls', 'from_name' => $record->name, 'turn_off' => false];
            })
            ->schema(fn (Company $record): array => [
                Placeholder::make('state')
                    ->hiddenLabel()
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
                    ->visible(fn (): bool => CompanyMailServer::query()->where('company_id', $record->getKey())->where('is_active', true)->exists()),
                TextInput::make('host')->label(__($lang.'.host'))->required(fn (Get $get): bool => ! $get('turn_off'))->maxLength(255)
                    ->hidden(fn (Get $get): bool => (bool) $get('turn_off')),
                Select::make('port')->label(__($lang.'.port'))->options([587 => '587', 465 => '465', 2525 => '2525', 25 => '25'])
                    ->required(fn (Get $get): bool => ! $get('turn_off'))->hidden(fn (Get $get): bool => (bool) $get('turn_off')),
                Select::make('encryption')->label(__($lang.'.encryption'))->options(['tls' => 'TLS', 'ssl' => 'SSL'])
                    ->placeholder(__($lang.'.encryption-none'))->hidden(fn (Get $get): bool => (bool) $get('turn_off')),
                TextInput::make('username')->label(__($lang.'.username'))->maxLength(255)
                    ->hidden(fn (Get $get): bool => (bool) $get('turn_off')),
                TextInput::make('password')->label(__($lang.'.password'))->password()->maxLength(255)
                    ->helperText(__($lang.'.password-help'))->hidden(fn (Get $get): bool => (bool) $get('turn_off')),
                TextInput::make('from_address')->label(__($lang.'.from-address'))->email()->maxLength(255)
                    ->helperText(__($lang.'.from-address-help'))
                    ->required(fn (Get $get): bool => ! $get('turn_off'))->hidden(fn (Get $get): bool => (bool) $get('turn_off')),
                TextInput::make('from_name')->label(__($lang.'.from-name'))->maxLength(255)
                    ->hidden(fn (Get $get): bool => (bool) $get('turn_off')),
            ])
            ->action(function (Company $record, array $data): void {
                $mailer = app(CompanyMailer::class);

                if (! empty($data['turn_off'])) {
                    $mailer->turnOff(auth()->user(), $record);
                    Notification::make()->success()->title(__(CompanyMailer::LANG.'.turned-off'))->send();

                    return;
                }

                try {
                    $mailer->saveAndTest(auth()->user(), $record, $data);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->persistent()->send();

                    throw $exception;
                }

                Notification::make()->success()->title(__(CompanyMailer::LANG.'.saved', ['email' => auth()->user()->email]))->send();
            });
    }
}
