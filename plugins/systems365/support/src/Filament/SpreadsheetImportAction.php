<?php

namespace Systems365\Support\Filament;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Systems365\Support\Services\SpreadsheetImport;

/**
 * The header action of a spreadsheet import: choose where the file comes
 * from, take the DEKA template, upload. The same modal as the contacts import
 * (ListPartners), shared by the driver, vehicle and opening-shipment imports
 * so the upload rules below live once.
 */
class SpreadsheetImportAction
{
    protected const LANG = 'support::spreadsheet-import.action';

    /**
     * @param  class-string<SpreadsheetImport>  $importer
     * @param  Closure(): bool  $visible
     * @param  Closure(): SpreadsheetImport  $makeImporter  builds the importer for the acting user's current company
     */
    public static function make(string $name, string $importer, string $templateName, Closure $visible, Closure $makeImporter): Action
    {
        return Action::make($name)
            ->label(__(self::LANG.'.label'))
            ->icon('heroicon-o-arrow-up-tray')
            ->color('gray')
            ->visible($visible)
            ->modalHeading(__(self::LANG.'.heading'))
            ->modalDescription(__(self::LANG.'.description', ['max' => number_format($importer::MAX_ROWS)]))
            ->modalSubmitActionLabel(__(self::LANG.'.submit'))
            ->schema([
                Select::make('source')
                    ->label(__(self::LANG.'.source'))
                    ->options(fn (): array => collect(array_keys($importer::sources()))
                        ->mapWithKeys(fn (string $source): array => [$source => __(self::LANG.'.sources.'.$source)])
                        ->all())
                    ->default(SpreadsheetImport::SOURCE_DEKA)
                    ->required()
                    ->native(false),
                FileUpload::make('file')
                    ->label(__(self::LANG.'.file'))
                    ->helperText(__(self::LANG.'.file-helper', ['columns' => implode(', ', $importer::requiredColumns())]))
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-excel',
                        'text/csv',
                        'text/plain',
                        'application/csv',
                    ])
                    // acceptedFileTypes() is only a browser hint. `mimes`
                    // sniffs the content on the server, which catches a
                    // renamed file; txt because Excel's CSV often sniffs so.
                    ->rules(['file', 'mimes:xlsx,xls,csv,txt', 'max:10240'])
                    ->maxSize(10240)
                    ->required(),
            ])
            ->registerModalActions([
                Action::make($name.'TemplateCsv')
                    ->label(__(self::LANG.'.download-csv'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->link()
                    ->action(fn () => Excel::download(new SpreadsheetImportTemplate($importer), $templateName.'.csv', ExcelFormat::CSV)),
                Action::make($name.'TemplateExcel')
                    ->label(__(self::LANG.'.download-excel'))
                    ->icon('heroicon-o-table-cells')
                    ->link()
                    ->color('gray')
                    ->action(fn () => Excel::download(new SpreadsheetImportTemplate($importer), $templateName.'.xlsx', ExcelFormat::XLSX)),
            ])
            ->extraModalFooterActions(fn (Action $action): array => [
                $action->getModalAction($name.'TemplateCsv'),
                $action->getModalAction($name.'TemplateExcel'),
            ])
            ->action(function (array $data) use ($makeImporter): void {
                $resolved = ImportUpload::resolve($data['file'] ?? null, 'spreadsheet-import-');

                if ($resolved === null) {
                    Notification::make()->title(__(self::LANG.'.notifications.unreadable'))->danger()->send();

                    return;
                }

                [$path, $extension, $isTemporaryCopy] = $resolved;

                try {
                    $result = $makeImporter()->import(
                        $path,
                        SpreadsheetImport::readerTypeFor($extension),
                        (string) ($data['source'] ?? SpreadsheetImport::SOURCE_DEKA),
                    );
                } catch (AuthorizationException) {
                    Notification::make()->title(__(self::LANG.'.notifications.refused'))->danger()->send();

                    return;
                } finally {
                    if ($isTemporaryCopy) {
                        @unlink($path);
                    }
                }

                static::notify($result);
            });
    }

    /**
     * @param  array{created: int, skipped: int, errors: array<int, string>}  $result
     */
    public static function notify(array $result): void
    {
        $prefix = self::LANG.'.notifications.';

        // Only the first few rejected rows fit in a notification.
        $shown = array_slice($result['errors'], 0, 5);
        $remaining = count($result['errors']) - count($shown);

        if ($remaining > 0) {
            $shown[] = __($prefix.'more-errors', ['count' => $remaining]);
        }

        $body = implode("\n", $shown);

        if ($result['created'] === 0) {
            Notification::make()->title(__($prefix.'nothing-imported'))->body($body)->danger()->persistent()->send();

            return;
        }

        $notification = Notification::make()->title(__($prefix.'imported', ['count' => $result['created']]));

        if ($result['skipped'] > 0) {
            $notification->body(__($prefix.'skipped', ['count' => $result['skipped']])."\n".$body)->warning()->persistent();
        } else {
            $notification->success();
        }

        $notification->send();
    }
}
