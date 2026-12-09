<?php

namespace Systems365\Support\Filament\Resources\SequenceResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Gate;
use Systems365\Support\Filament\Resources\SequenceResource;
use Systems365\Support\Models\CompanyNumbering;
use Systems365\Support\Models\Sequence;
use Systems365\Support\Services\CompanyNumberingChoice;

class ManageSequences extends ManageRecords
{
    protected static string $resource = SequenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('support::filament/resources/sequence/pages/manage-sequences.header-actions.create.label'))
                ->icon('heroicon-o-plus-circle')
                ->mutateDataUsing(function (array $data): array {
                    // UF-029: only installation staff may create a shared
                    // sequence (no company), which numbers every company
                    // without its own. For anyone else the company field is
                    // locked to their current company; the payload is
                    // re-checked here, since a locked field can be tampered.
                    if (! Gate::allows('createIn', [Sequence::class, null])) {
                        $data['company_id'] = current_company_id();
                    }

                    $companyId = filled($data['company_id'] ?? null) ? (int) $data['company_id'] : null;

                    abort_unless(Gate::allows('createIn', [Sequence::class, $companyId]), 403);

                    $data['company_id'] = $companyId;

                    return $data;
                })
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('support::filament/resources/sequence/pages/manage-sequences.header-actions.create.notification.title'))
                        ->body(__('support::filament/resources/sequence/pages/manage-sequences.header-actions.create.notification.body')),
                ),
            $this->restartChoiceAction(),
        ];
    }

    /**
     * Owner, 2026-12-09: each company is asked whether its orders and
     * transfers restart at 0001 each January (the default) or keep counting.
     * Every rule is in CompanyNumberingChoice; this only asks.
     */
    protected function restartChoiceAction(): Action
    {
        $key = 'support::filament/resources/sequence/pages/manage-sequences.header-actions.restart';

        return Action::make('chooseOrderRestart')
            ->label(__("{$key}.label"))
            ->icon('heroicon-o-arrow-path')
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('chooseRestartIn', [Sequence::class, current_company_id()]))
            ->modalHeading(__("{$key}.heading"))
            ->modalDescription(__("{$key}.description"))
            ->fillForm(fn (): array => [
                'orders_restart_yearly' => CompanyNumbering::forCompany(current_company_id())->orders_restart_yearly ? 'restart' : 'continue',
            ])
            ->schema([
                Radio::make('orders_restart_yearly')
                    ->hiddenLabel()
                    ->required()
                    ->options([
                        'restart'  => __("{$key}.options.restart"),
                        'continue' => __("{$key}.options.continue"),
                    ])
                    ->descriptions([
                        'restart'  => __("{$key}.options.restart-description"),
                        'continue' => __("{$key}.options.continue-description"),
                    ]),
            ])
            ->action(function (array $data) use ($key): void {
                $companyId = current_company_id();

                abort_if($companyId === null, 403);

                app(CompanyNumberingChoice::class)->choose((int) $companyId, $data['orders_restart_yearly'] !== 'continue');

                Notification::make()
                    ->success()
                    ->title(__("{$key}.notification"))
                    ->send();
            });
    }
}
