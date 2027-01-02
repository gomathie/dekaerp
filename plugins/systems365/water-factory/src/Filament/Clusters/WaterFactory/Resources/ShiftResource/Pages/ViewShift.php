<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\MaterialCheck;
use Systems365\WaterFactory\Services\ShiftService;

class ViewShift extends ViewRecord
{
    protected static string $resource = ShiftResource::class;

    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/shift';

    public ?string $submissionKey = null;

    /** One key per open form: a double click moves stock once (plan 13 A-GF-6). */
    public ?string $materialsKey = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->submissionKey = (string) Str::uuid();
        $this->materialsKey = (string) Str::uuid();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('submit')
                ->label(__(static::$lang.'.actions.submit.label'))
                ->icon('heroicon-o-check')
                ->visible(fn (Shift $record): bool => $record->state === ShiftState::DRAFT
                    && (auth()->user()?->can('submit', $record) ?? false))
                ->requiresConfirmation()
                ->modalDescription(function (Shift $record): ?string {
                    $beyond = app(MaterialCheck::class)->filmBeyondIssued($record);

                    return $beyond > 0
                        ? __(static::$lang.'.actions.submit.film-beyond-issued', ['kg' => rtrim(rtrim(number_format($beyond, 2, '.', ''), '0'), '.')])
                        : null;
                })
                ->action(function (Shift $record): void {
                    try {
                        app(ShiftService::class)->submit($record, $this->submissionKey ?: (string) Str::uuid());
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                        return;
                    }

                    // Only a product with the quality hold puts the lot on
                    // hold; the gate set-up sells straight off the line, and
                    // the message said "on hold for QC" there too.
                    $held = (bool) $record->fresh()->product?->requires_release;

                    Notification::make()->success()->title(__(static::$lang.($held ? '.actions.submit.notification' : '.actions.submit.notification-ready')))->send();
                    $this->refreshFormData(['state', 'lot_id', 'order_id']);
                }),
            Action::make('reverse')
                ->label(__(static::$lang.'.actions.reverse.label'))
                ->color('danger')
                ->visible(fn (Shift $record): bool => $record->state === ShiftState::SUBMITTED
                    && (auth()->user()?->can('reverse', $record) ?? false))
                ->schema([
                    Textarea::make('reason')
                        ->label(__(static::$lang.'.actions.reverse.reason'))
                        ->required(),
                ])
                ->action(function (Shift $record, array $data): void {
                    try {
                        app(ShiftService::class)->reverse($record, (string) $data['reason']);
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                        return;
                    }

                    Notification::make()->success()->title(__(static::$lang.'.actions.reverse.notification'))->send();
                }),
            Action::make('issueMaterials')
                ->label(__(static::$lang.'.actions.issue-materials.label'))
                ->icon('heroicon-o-arrow-up-tray')
                ->modalHeading(__(static::$lang.'.actions.issue-materials.heading'))
                ->modalDescription(__(static::$lang.'.actions.issue-materials.description'))
                ->visible(fn (Shift $record): bool => $record->state === ShiftState::DRAFT
                    && $this->usesMaterialCheck($record)
                    && (auth()->user()?->can(MaterialCheck::PERMISSION) ?? false))
                ->schema(fn (Shift $record): array => [
                    TextInput::make('bags')
                        ->label(__(static::$lang.'.actions.issue-materials.bags'))
                        ->integer()
                        ->minValue(0)
                        ->default(0),
                    Select::make('rolls')
                        ->label(__(static::$lang.'.actions.issue-materials.rolls'))
                        ->multiple()
                        ->options(app(MaterialCheck::class)->rollOptions($record, inStore: true)),
                ])
                ->action(function (Shift $record, array $data): void {
                    $service = app(MaterialCheck::class);

                    $this->runMaterials(
                        fn () => $service->issue($record, $this->materialLines($record, $data, includeZeroBags: false), (string) $this->materialsKey),
                        fn (): string => __(static::$lang.'.actions.issue-materials.notification'),
                    );
                }),
            Action::make('returnMaterials')
                ->label(__(static::$lang.'.actions.return-materials.label'))
                ->icon('heroicon-o-arrow-down-tray')
                ->modalHeading(__(static::$lang.'.actions.return-materials.heading'))
                ->modalDescription(fn (Shift $record): string => __(static::$lang.'.actions.return-materials.description', [
                    'expected' => app(MaterialCheck::class)->expectedReturn($record),
                ]))
                ->visible(fn (Shift $record): bool => $record->state === ShiftState::SUBMITTED
                    && $this->usesMaterialCheck($record)
                    && (auth()->user()?->can(MaterialCheck::PERMISSION) ?? false))
                ->schema(fn (Shift $record): array => [
                    TextInput::make('bags')
                        ->label(__(static::$lang.'.actions.return-materials.bags'))
                        ->integer()
                        ->minValue(0)
                        ->required(),
                    Select::make('rolls')
                        ->label(__(static::$lang.'.actions.return-materials.rolls'))
                        ->multiple()
                        ->options(app(MaterialCheck::class)->rollOptions($record, inStore: false)),
                ])
                ->action(function (Shift $record, array $data): void {
                    $service = app(MaterialCheck::class);
                    $result = null;

                    $this->runMaterials(
                        function () use ($service, $record, $data, &$result): void {
                            $result = $service->receiveReturn($record, $this->materialLines($record, $data, includeZeroBags: true), (string) $this->materialsKey);
                        },
                        fn (): string => ($variance = (float) ($result['bag_check']?->variance ?? 0)) == 0.0
                            ? __(static::$lang.'.actions.return-materials.notification-0')
                            : __(static::$lang.'.actions.return-materials.notification', ['variance' => $variance]),
                    );
                }),
            EditAction::make()
                ->visible(fn (Shift $record): bool => $record->state === ShiftState::DRAFT),
        ];
    }

    protected function usesMaterialCheck(Shift $record): bool
    {
        return CompanySetting::forCompany((int) $record->company_id)->uses('material_check');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    protected function materialLines(Shift $record, array $data, bool $includeZeroBags): array
    {
        $service = app(MaterialCheck::class);
        $lines = [];
        $bags = $data['bags'] ?? null;

        if ($bags !== null && $bags !== '' && ($includeZeroBags || (float) $bags > 0) && $packing = $service->packingProduct($record)) {
            $lines[] = ['product_id' => $packing, 'quantity' => $bags];
        }

        $film = $service->filmProduct($record);

        foreach ((array) ($data['rolls'] ?? []) as $lotId) {
            $lines[] = ['product_id' => $film, 'lot_id' => $lotId];
        }

        return $lines;
    }

    protected function runMaterials(\Closure $write, \Closure $message): void
    {
        try {
            $write();
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

            return;
        }

        $this->materialsKey = (string) Str::uuid();

        Notification::make()->success()->title($message())->send();
    }
}
