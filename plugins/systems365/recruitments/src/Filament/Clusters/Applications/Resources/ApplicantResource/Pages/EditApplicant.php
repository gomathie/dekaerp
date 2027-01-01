<?php

namespace Systems365\Recruitment\Filament\Clusters\Applications\Resources\ApplicantResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Systems365\Chatter\Filament\Actions\ChatterAction;
use Systems365\Employee\Filament\Resources\EmployeeResource;
use Systems365\Employee\Models\Employee;
use Systems365\Recruitment\Enums\ApplicationStatus;
use Systems365\Recruitment\Enums\RecruitmentState;
use Systems365\Recruitment\Filament\Clusters\Applications\Resources\ApplicantResource;
use Systems365\Recruitment\Mail\ApplicantRefuseMail;
use Systems365\Recruitment\Mail\ApplicationConfirmMail;
use Systems365\Recruitment\Mail\InterviewerAssignedMail;
use Systems365\Recruitment\Models\Applicant;
use Systems365\Recruitment\Models\RefuseReason;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\CompanyMembers;
use Systems365\Support\Services\EmailService;
use Systems365\Support\Traits\HasRecordNavigationTabs;
use Throwable;

class EditApplicant extends EditRecord
{
    use HasRecordNavigationTabs;

    protected static string $resource = ApplicantResource::class;

    protected array $notificationData = [];

    protected array $interviewerChanges = [];

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.notification.title'))
            ->body(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.notification.body'));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('state')
                // UF-048e (upstream #1881): changes the applicant, so its update right.
                ->authorize('update')
                ->hiddenLabel()
                ->icon(function ($record) {
                    if ($record->state == RecruitmentState::DONE->value) {
                        return RecruitmentState::DONE->getIcon();
                    } elseif ($record->state == RecruitmentState::BLOCKED->value) {
                        return RecruitmentState::BLOCKED->getIcon();
                    } elseif ($record->state == RecruitmentState::NORMAL->value) {
                        return RecruitmentState::NORMAL->getIcon();
                    }
                })
                ->iconButton()
                ->color(function ($record) {
                    if ($record->state == RecruitmentState::DONE->value) {
                        return RecruitmentState::DONE->getColor();
                    } elseif ($record->state == RecruitmentState::BLOCKED->value) {
                        return RecruitmentState::BLOCKED->getColor();
                    } elseif ($record->state == RecruitmentState::NORMAL->value) {
                        return RecruitmentState::NORMAL->getColor();
                    }
                })
                ->schema([
                    ToggleButtons::make('state')
                        ->inline()
                        ->options(RecruitmentState::class),
                ])
                ->fillForm(fn ($record) => [
                    'state' => $record->state,
                ])
                ->tooltip(function ($record) {
                    if ($record->state == RecruitmentState::DONE->value) {
                        return RecruitmentState::DONE->getLabel();
                    } elseif ($record->state == RecruitmentState::BLOCKED->value) {
                        return RecruitmentState::BLOCKED->getLabel();
                    } elseif ($record->state == RecruitmentState::NORMAL->value) {
                        return RecruitmentState::NORMAL->getLabel();
                    }
                })
                ->action(function (Applicant $record, $data) {
                    $record->update($data);
                    $record->refresh();

                    Notification::make()
                        ->success()
                        ->title(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.state.notification.title'))
                        ->body(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.state.notification.body'))
                        ->send();
                }),
            Action::make('gotoEmployee')
                // UF-048e (upstream #1881): this can create an employee record, so it
                // needs the applicant's update right and the right to create employees;
                // a view-only recruiter created employees from the view page.
                ->authorize(fn (Applicant $record): bool => (bool) auth()->user()?->can('update', $record)
                    && (bool) auth()->user()?->can('create', Employee::class))
                ->tooltip(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.goto-employee'))
                // UF-052c (#1912): only opens the candidate's employee; making one
                // goes through Create employee, which marks the applicant hired.
                ->visible(fn ($record) => (bool) $record->candidate?->employee_id)
                ->icon('heroicon-s-arrow-top-right-on-square')
                ->iconButton()
                ->action(function (Applicant $record) {
                    return redirect(EmployeeResource::getUrl('view', ['record' => $record->candidate->employee_id]));
                }),
            ChatterAction::make()
                ->resource(static::$resource)
                ->activityPlans($this->getRecord()->activityPlans()),
            Action::make('createEmployee')
                // UF-048e (upstream #1881): this can create an employee record, so it
                // needs the applicant's update right and the right to create employees;
                // a view-only recruiter created employees from the view page.
                ->authorize(fn (Applicant $record): bool => (bool) auth()->user()?->can('update', $record)
                    && (bool) auth()->user()?->can('create', Employee::class))
                ->label(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.create-employee'))
                // UF-052c (upstream #1912): offered only from the hired stage;
                // createEmployee() refuses anywhere else and marks the applicant hired.
                ->visible(fn (Applicant $record) => $record->isInHiredStage() && ! $record->candidate?->employee_id)
                ->action(function (Applicant $record) {
                    $employee = $record->createEmployee();

                    if (! $employee) {
                        return null;
                    }

                    return redirect(EmployeeResource::getUrl('edit', ['record' => $employee]));
                }),
            DeleteAction::make()
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.delete.notification.title'))
                        ->body(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.delete.notification.body'))
                ),
            ForceDeleteAction::make()
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.force-delete.notification.title'))
                        ->body(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.force-delete.notification.body'))
                ),
            RestoreAction::make()
                ->successNotification(
                    Notification::make()
                        ->info()
                        ->title(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.restore.notification.title'))
                        ->body(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.restore.notification.body'))
                ),
            Action::make('refuse')
                // UF-048e (upstream #1881): changes the applicant, so its update right.
                ->authorize('update')
                ->modalIcon('heroicon-s-bug-ant')
                ->hidden(fn ($record) => $record->refuse_reason_id || $record->application_status->value === ApplicationStatus::ARCHIVED->value)
                ->modalHeading(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.refuse.title'))
                ->schema(function (Schema $schema, $record) {
                    return $schema->components([
                        ToggleButtons::make('refuse_reason_id')
                            ->hiddenLabel()
                            ->inline()
                            ->live()
                            ->options(RefuseReason::all()->pluck('name', 'id')),
                        Toggle::make('notify')
                            ->inline()
                            ->live()
                            // UF-053c (upstream #1990): Notify started on for a candidate
                            // with no email, so the refusal could not be sent.
                            ->default(fn (): bool => filled($record->candidate?->email_from))
                            ->helperText(fn (): ?string => blank($record->candidate?->email_from)
                                ? __('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.refuse.no-email')
                                : null)
                            ->visible(fn (Get $get) => $get('refuse_reason_id'))
                            ->label(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.refuse.form.fields.notify')),
                        TextInput::make('email')
                            ->visible(fn (Get $get) => $get('notify') && $get('refuse_reason_id'))
                            // UF-048f (upstream #1945): with Notify on and no address the
                            // refusal was saved and then the mail failed with no message.
                            ->required(fn (Get $get): bool => (bool) $get('notify') && (bool) $get('refuse_reason_id'))
                            ->email()
                            ->default($record->candidate->email_from)
                            ->label(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.refuse.form.fields.email-to')),
                    ]);
                })
                ->action(function (array $data, Applicant $record) {
                    $refuseReason = RefuseReason::find($data['refuse_reason_id']);

                    if (! $refuseReason) {
                        return null;
                    }

                    $record->setAsRefused($refuseReason?->id);

                    if (isset($data['notify']) && $data['notify']) {
                        $data = $this->prepareApplicantRefuseNotificationPayload($data);

                        // UF-053c (upstream #1990): the refusal is already saved, so a
                        // failed send must not surface as an error page. The mail goes
                        // through the applicant's company (D16), and the failure is kept
                        // in the email log by EmailService.
                        try {
                            app(EmailService::class)->send(
                                mailClass: ApplicantRefuseMail::class,
                                view: "recruitments::mails.{$refuseReason?->template}",
                                payload: $data,
                                companyId: $record->company_id,
                            );
                        } catch (Throwable) {
                            Notification::make()
                                ->warning()
                                ->title(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.refuse.email-failed.title'))
                                ->body(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.refuse.email-failed.body'))
                                ->send();

                            return null;
                        }
                    }

                    Notification::make()
                        ->info()
                        ->title(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.refuse.notification.title'))
                        ->body(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.refuse.notification.body'))
                        ->send();
                }),
            Action::make('restore')
                ->hidden(fn ($record) => ! $record->refuse_reason_id)
                ->modalHeading(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.reopen.title'))
                ->requiresConfirmation()
                ->color('gray')
                ->action(function (Applicant $record) {
                    $record->reopen();

                    Notification::make()
                        ->info()
                        ->title(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.reopen.notification.title'))
                        ->body(__('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.header-actions.reopen.notification.body'))
                        ->send();
                }),
        ];
    }

    /**
     * UF-050d (upstream #1944): the Interviewers field saves no relationship
     * of its own (`saveRelationshipsUsing` is empty) and nothing filled
     * `$interviewerChanges`, so chosen interviewers were never stored or told.
     * Only members of the companies being worked in are kept: an id from
     * the request is a pointer, and User is not company-scoped.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = parent::mutateFormDataBeforeSave($data);

        // A relationship field may be left out of the dehydrated data, so the
        // form's own state is read when it is.
        $field = 'recruitments_applicant_interviewers';
        $state = array_key_exists($field, $data) ? $data : (array) ($this->data ?? []);

        if (array_key_exists($field, $state)) {
            $requested = array_map('intval', array_filter((array) ($state[$field] ?? []), 'is_numeric'));

            $this->interviewerChanges = [
                'old' => $this->record->interviewer()->pluck('users.id')->map(fn ($id) => (int) $id)->all(),
                'new' => CompanyMembers::scope(User::query())->whereIn('users.id', $requested)->pluck('users.id')->map(fn ($id) => (int) $id)->all(),
            ];

            unset($data[$field]);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if (! empty($this->notificationData)) {
            $this->sendApplicationConfirmationNotification();
        }

        if (! empty($this->interviewerChanges)) {
            $this->record->interviewer()->sync($this->interviewerChanges['new']);

            $this->sendInterviewerAssignmentNotification();
        }
    }

    protected function sendApplicationConfirmationNotification(): void
    {
        $data = $this->prepareCandidateNotificationPayload();

        app(EmailService::class)->send(
            mailClass: ApplicationConfirmMail::class,
            view: $viewName = 'recruitments::mails.application-confirm',
            payload: $data
        );

        $messageData = [
            'from' => [
                'company' => current_company()->toArray(),
            ],
            'body' => view($viewName, ['payload' => $data])->render(),
            'type' => 'comment',
        ];

        $this->record->addMessage($messageData, Auth::user()->id);
    }

    protected function sendInterviewerAssignmentNotification(): void
    {
        $oldInterviewers = collect($this->interviewerChanges['old']);
        $newInterviewers = collect($this->interviewerChanges['new']);

        $addedInterviewers = $newInterviewers->diff($oldInterviewers);

        $addedInterviewers = $addedInterviewers->reject(fn ($id) => $id == Auth::id());

        if ($addedInterviewers->isNotEmpty()) {
            foreach ($addedInterviewers as $interviewerId) {
                $interviewer = User::find($interviewerId);

                if ($interviewer) {
                    $data = $this->prepareInterviewerNotificationPayload($interviewer);

                    app(EmailService::class)->send(
                        mailClass: InterviewerAssignedMail::class,
                        view: 'recruitments::mails.interviewer-assigned',
                        payload: $data
                    );
                }
            }
        }
    }

    private function prepareCandidateNotificationPayload(): array
    {
        return [
            'record_name'  => $this->record->candidate->name,
            'job_position' => $jobPosition = $this->record->job?->name,
            'subject'      => __('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.mail.application-confirm.subject', [
                'job_position' => $jobPosition,
            ]),
            'to' => [
                'address' => $this->record->candidate->email_from,
                'name'    => $this->record->candidate->name,
            ],
        ];
    }

    private function prepareInterviewerNotificationPayload($interviewer): array
    {
        return [
            'record_name' => $candidateName = $this->record->candidate->name,
            'record_url'  => $this->getRedirectUrl(),
            'subject'     => __('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.mail.interviewer-assigned.subject', [
                'applicant' => $candidateName,
            ]),
            'to' => [
                'address' => $interviewer->email,
                'name'    => $interviewer->name,
            ],
        ];
    }

    private function prepareApplicantRefuseNotificationPayload(array $data): array
    {
        return [
            'applicant_name' => $this->record->candidate->name,
            'subject'        => __('recruitments::filament/clusters/applications/resources/applicant/pages/edit-applicant.mail.application-refused.subject', [
                'application' => $this->record->job?->name,
            ]),
            'to' => [
                'address' => $data['email'] ?? $this->record?->candidate?->email_from,
                'name'    => $this->record?->candidate?->name,
            ],
        ];
    }
}
