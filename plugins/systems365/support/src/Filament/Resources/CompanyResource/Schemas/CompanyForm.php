<?php

namespace Systems365\Support\Filament\Resources\CompanyResource\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Systems365\Support\Filament\Resources\CompanyResource;
use Systems365\Support\Filament\Resources\CompanyResource\Support\CompanyLogoUpload;
use Systems365\Support\Filament\Resources\CompanyResource\Support\CompanySchemaRegistry;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Country;
use Systems365\Support\Models\Currency;
use Systems365\Support\Support\PrintedDocument;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()
                    ->schema([
                        Group::make()
                            ->schema([
                                Section::make(__('support::filament/resources/company.form.sections.company-information.title'))
                                    ->schema([
                                        TextInput::make('name')
                                            ->label(__('support::filament/resources/company.form.sections.company-information.fields.name'))
                                            ->required()
                                            ->maxLength(255)
                                            ->unique(table: 'companies', ignoreRecord: true)
                                            ->validationMessages([
                                                'unique' => 'Company name already exists. Please use a unique name.',
                                            ])
                                            ->live(onBlur: true),
                                        // Next to the name, not inside the collapsed address (U22,
                                        // CR-3 run 2026-11-14): it sets the currency, and from A4 the
                                        // chart and taxes, so it belongs with the essentials.
                                        Select::make('country_id')
                                            ->label(__('support::filament/resources/company.form.sections.address-information.fields.country'))
                                            ->relationship(name: 'country', titleAttribute: 'name')
                                            ->afterStateUpdated(function (Set $set, $state, ?Model $record): void {
                                                $set('state_id', null);

                                                // New company: the country's currency becomes the default
                                                // (2.1 plan CR-4, D-CR-1: Ghana GHS, Zambia ZMW). Create
                                                // only: changing an existing company's base currency is a
                                                // deliberate, warned action (D-CR-4), never a side effect.
                                                if ($record === null && $state) {
                                                    $currencyId = Country::query()->whereKey($state)->value('currency_id');

                                                    if ($currencyId) {
                                                        $set('currency_id', $currencyId);
                                                    }
                                                }
                                            })
                                            ->searchable()
                                            ->preload()
                                            ->live(),
                                        TextInput::make('registration_number')
                                            ->label(__('support::filament/resources/company.form.sections.company-information.fields.registration-number'))
                                            ->maxLength(255),
                                        TextInput::make('company_id')
                                            ->label(__('support::filament/resources/company.form.sections.company-information.fields.company-id'))
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(255)
                                            ->hintIcon('heroicon-o-question-mark-circle', tooltip: 'The Company ID is a unique identifier for your company.'),
                                        TextInput::make('tax_id')
                                            ->label(__('support::filament/resources/company.form.sections.company-information.fields.tax-id'))
                                            ->unique(ignoreRecord: true)
                                            ->maxLength(255)
                                            ->hintIcon('heroicon-o-question-mark-circle', tooltip: __('support::filament/resources/company.form.sections.company-information.fields.tax-id-tooltip')),
                                        TextInput::make('website')
                                            ->url()
                                            ->prefixIcon('heroicon-o-globe-alt')
                                            ->maxLength(255)
                                            ->label(__('support::filament/resources/company.form.sections.company-information.fields.website'))
                                            ->unique(ignoreRecord: true),
                                    ])
                                    ->columns(2),
                                Section::make(__('support::filament/resources/company.form.sections.address-information.title'))
                                    // CR-4: optional details start closed on create so the required fields stand out; open on edit.
                                    ->collapsible()
                                    ->collapsed(fn (string $operation): bool => $operation === 'create')
                                    ->schema([
                                        Group::make()
                                            ->schema([
                                                TextInput::make('street1')
                                                    ->label(__('support::filament/resources/company.form.sections.address-information.fields.street1'))
                                                    ->maxLength(255),
                                                TextInput::make('street2')
                                                    ->label(__('support::filament/resources/company.form.sections.address-information.fields.street2')),
                                                TextInput::make('city')
                                                    ->maxLength(255),
                                                TextInput::make('zip')
                                                    ->live()
                                                    ->label(__('support::filament/resources/company.form.sections.address-information.fields.zipcode'))
                                                    ->maxLength(255),
                                                Select::make('state_id')
                                                    ->label(__('support::filament/resources/company.form.sections.address-information.fields.state'))
                                                    ->relationship(
                                                        name: 'state',
                                                        titleAttribute: 'name',
                                                        modifyQueryUsing: fn (Get $get, Builder $query) => $query->where('country_id', $get('country_id')),
                                                    )
                                                    ->searchable()
                                                    ->preload()
                                                    ->createOptionForm(function (Schema $schema, Get $get, Set $set) {
                                                        return $schema
                                                            ->components([
                                                                TextInput::make('name')
                                                                    ->label(__('support::filament/resources/company.form.sections.address-information.fields.state-name'))
                                                                    ->required(),
                                                                TextInput::make('code')
                                                                    ->label(__('support::filament/resources/company.form.sections.address-information.fields.state-code'))
                                                                    ->required()
                                                                    ->unique('states'),
                                                                Select::make('country_id')
                                                                    ->label(__('support::filament/resources/company.form.sections.address-information.fields.country'))
                                                                    ->relationship('country', 'name')
                                                                    ->searchable()
                                                                    ->preload()
                                                                    ->live()
                                                                    ->default($get('country_id'))
                                                                    ->afterStateUpdated(function (Get $get) use ($set) {
                                                                        $set('country_id', $get('country_id'));
                                                                    }),
                                                            ]);
                                                    }),
                                            ])
                                            ->columns(2),
                                    ]),
                                Section::make(__('support::filament/resources/company.form.sections.additional-information.title'))
                                    ->schema([
                                        Select::make('currency_id')
                                            ->relationship(
                                                name: 'currency',
                                                titleAttribute: 'name',
                                            )
                                            ->label(__('support::filament/resources/company.form.sections.additional-information.fields.default-currency'))
                                            ->searchable()
                                            ->required()
                                            ->live()
                                            ->preload()
                                            ->default(Currency::active()->first()?->id)
                                            ->createOptionForm([
                                                Section::make()
                                                    ->schema([
                                                        TextInput::make('name')
                                                            ->label(__('support::filament/resources/company.form.sections.additional-information.fields.currency-name'))
                                                            ->required()
                                                            ->maxLength(255)
                                                            ->unique('currencies', 'name', ignoreRecord: true),
                                                        TextInput::make('full_name')
                                                            ->label(__('support::filament/resources/company.form.sections.additional-information.fields.currency-full-name'))
                                                            ->required()
                                                            ->maxLength(255)
                                                            ->unique('currencies', 'full_name', ignoreRecord: true),
                                                        TextInput::make('symbol')
                                                            ->label(__('support::filament/resources/company.form.sections.additional-information.fields.currency-symbol'))
                                                            ->maxLength(255)
                                                            ->required(),
                                                        TextInput::make('iso_numeric')
                                                            ->label(__('support::filament/resources/company.form.sections.additional-information.fields.currency-iso-numeric'))
                                                            ->numeric()
                                                            ->required(),
                                                        TextInput::make('decimal_places')
                                                            ->numeric()
                                                            ->label(__('support::filament/resources/company.form.sections.additional-information.fields.currency-decimal-places'))
                                                            ->required()
                                                            ->rules('min:0', 'max:10'),
                                                        TextInput::make('rounding')
                                                            ->numeric()
                                                            ->label(__('support::filament/resources/company.form.sections.additional-information.fields.currency-rounding'))
                                                            ->required(),
                                                        Toggle::make('active')
                                                            ->label(__('support::filament/resources/company.form.sections.additional-information.fields.currency-status'))
                                                            ->default(true),
                                                    ])->columns(2),
                                            ])
                                            ->createOptionAction(
                                                fn (Action $action) => $action
                                                    ->modalHeading(__('support::filament/resources/company.form.sections.additional-information.fields.currency-create'))
                                                    ->modalSubmitActionLabel(__('support::filament/resources/company.form.sections.additional-information.fields.currency-create'))
                                                    ->modalWidth('xl')
                                            ),
                                        DatePicker::make('founded_date')
                                            ->native(false)
                                            ->label(__('support::filament/resources/company.form.sections.additional-information.fields.company-foundation-date')),
                                        ...CompanyResource::getCustomFormFields(),
                                    ])->columns(2),
                                ...CompanySchemaRegistry::renderForm('main.after'),
                            ])
                            ->columnSpan(['lg' => 2]),
                        Group::make()
                            ->schema([
                                Section::make(__('support::filament/resources/company.form.sections.branding.title'))
                                    // CR-4: optional details start closed on create so the required fields stand out; open on edit.
                                    ->collapsible()
                                    ->collapsed(fn (string $operation): bool => $operation === 'create')
                                    ->schema([
                                        Group::make()
                                            ->relationship('partner', 'avatar')
                                            ->schema([
                                                CompanyLogoUpload::configure(FileUpload::make('avatar'))
                                                    ->label(__('support::filament/resources/company.form.sections.branding.fields.company-logo')),
                                            ]),
                                        ColorPicker::make('color')
                                            ->label(__('support::filament/resources/company.form.sections.branding.fields.color'))
                                            ->live(debounce: 600)
                                            ->hexColor(),
                                        // Owner, 2026-12-26: a company decides which filled details its printed documents show.
                                        CheckboxList::make('print_hidden')
                                            ->label(__('support::filament/resources/company.form.sections.branding.fields.print-hidden'))
                                            ->helperText(__('support::filament/resources/company.form.sections.branding.fields.print-hidden-help'))
                                            ->options(collect(PrintedDocument::HIDEABLE_DETAILS)->mapWithKeys(fn (string $detail): array => [
                                                $detail => __('support::filament/resources/company.form.sections.branding.fields.print-details.'.$detail),
                                            ])->all())
                                            ->live()
                                            ->columns(2),
                                        // UF-053g (idea of upstream #1792): see a printed document
                                        // before saving. The real print layout with the unsaved
                                        // colour and detail choices over the saved company
                                        // (PrintedDocument::sample()), in a sandboxed frame with
                                        // escaped srcdoc, as the letter preview does.
                                        Section::make(__('support::filament/resources/company.form.sections.branding.fields.print-preview'))
                                            ->collapsible()
                                            ->collapsed()
                                            ->compact()
                                            ->schema([
                                                Html::make(fn (Get $get, ?Company $record): HtmlString => static::printPreview($get, $record)),
                                            ]),
                                    ]),
                                Section::make(__('support::filament/resources/company.form.sections.contact-information.title'))
                                    // CR-4: optional details start closed on create so the required fields stand out; open on edit.
                                    ->collapsible()
                                    ->collapsed(fn (string $operation): bool => $operation === 'create')
                                    ->schema([
                                        TextInput::make('phone')
                                            ->label(__('support::filament/resources/company.form.sections.contact-information.fields.phone'))
                                            ->maxLength(255)
                                            ->tel(),
                                        TextInput::make('mobile')
                                            ->label(__('support::filament/resources/company.form.sections.contact-information.fields.mobile'))
                                            ->maxLength(255)
                                            ->tel(),
                                        TextInput::make('email')
                                            ->label(__('support::filament/resources/company.form.sections.contact-information.fields.email'))
                                            ->maxLength(255)
                                            ->email(),
                                    ]),
                            ])
                            ->columnSpan(['lg' => 1]),
                    ])
                    ->columns(3),
            ])
            ->columns(1);
    }

    public static function printPreview(Get $get, ?Company $record): HtmlString
    {
        $html = view('support::pdfs.document', ['document' => PrintedDocument::sample($record, [
            'name'         => $get('name'),
            'color'        => $get('color'),
            'print_hidden' => $get('print_hidden'),
        ])])->render();

        return new HtmlString(
            '<iframe sandbox="" title="'.e(__('support::filament/resources/company.form.sections.branding.fields.print-preview')).'" srcdoc="'.e($html).'" '
            .'style="width: 100%; min-height: 640px; border: 1px solid #e5e7eb; border-radius: 8px; background: #fff;"></iframe>'
        );
    }
}
