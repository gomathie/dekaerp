<?php

namespace Systems365\Project\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;
use Systems365\Chatter\Traits\HasChatter;
use Systems365\Chatter\Traits\HasLogActivity;
use Systems365\Field\Traits\HasCustomFields;
use Systems365\Partner\Models\Partner;
use Systems365\Project\Database\Factories\TaskFactory;
use Systems365\Project\Enums\TaskState;
use Systems365\Security\Models\User;
use Systems365\Security\Support\OwnerSource;
use Systems365\Security\Traits\HasOwnershipScope;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

class Task extends Model implements Sortable
{
    use BelongsToCompany;
    use HasChatter, HasCustomFields, HasFactory, HasLogActivity, HasOwnershipScope, SoftDeletes, SortableTrait;

    public const ACTIVITY_PLAN_PLUGIN = 'projects';

    protected $table = 'projects_tasks';

    protected $fillable = [
        'title',
        'description',
        'color',
        'priority',
        'state',
        'sort',
        'is_active',
        'is_recurring',
        'deadline',
        'working_hours_open',
        'working_hours_close',
        'allocated_hours',
        'remaining_hours',
        'effective_hours',
        'total_hours_spent',
        'subtask_effective_hours',
        'overtime',
        'progress',
        'stage_id',
        'project_id',
        'partner_id',
        'parent_id',
        'company_id',
        'creator_id',
    ];

    protected $casts = [
        'deadline'            => 'datetime',
        'priority'            => 'boolean',
        'is_active'           => 'boolean',
        'is_recurring'        => 'boolean',
        'working_hours_open'  => 'float',
        'working_hours_close' => 'float',
        'allocated_hours'     => 'float',
        'remaining_hours'     => 'float',
        'effective_hours'     => 'float',
        'total_hours_spent'   => 'float',
        'overtime'            => 'float',
        'state'               => TaskState::class,
    ];

    public string $recordTitleAttribute = 'title';

    public $sortable = [
        'order_column_name'  => 'sort',
        'sort_when_creating' => true,
    ];

    public static function autoAssignsCompany(): bool
    {
        return false;
    }

    protected function getLogAttributeLabels(): array
    {
        return [
            'title'             => __('projects::models/task.log-attributes.title'),
            'description'       => __('projects::models/task.log-attributes.description'),
            'color'             => __('projects::models/task.log-attributes.color'),
            'priority'          => __('projects::models/task.log-attributes.priority'),
            'state'             => __('projects::models/task.log-attributes.state'),
            'sort'              => __('projects::models/task.log-attributes.sort'),
            'is_active'         => __('projects::models/task.log-attributes.is_active'),
            'is_recurring'      => __('projects::models/task.log-attributes.is_recurring'),
            'deadline'          => __('projects::models/task.log-attributes.deadline'),
            'allocated_hours'   => __('projects::models/task.log-attributes.allocated_hours'),
            'stage.name'        => __('projects::models/task.log-attributes.stage'),
            'project.name'      => __('projects::models/task.log-attributes.project'),
            'partner.name'      => __('projects::models/task.log-attributes.partner'),
            'parent.title'      => __('projects::models/task.log-attributes.parent'),
            'company.name'      => __('projects::models/task.log-attributes.company'),
            'creator.name'      => __('projects::models/task.log-attributes.creator'),
        ];
    }

    public function getModelTitle(): string
    {
        return __('projects::models/task.title');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    public function subTasks(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(TaskStage::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'projects_task_users');
    }

    public function chatterResponsibles(): array
    {
        return ['users'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'projects_task_tag', 'task_id', 'tag_id');
    }

    public function timesheets(): HasMany
    {
        return $this->hasMany(Timesheet::class);
    }

    /**
     * UF-052a (upstream #1900, #1902, #1941): the one task-hours rule.
     *
     * Hours spent = the task's own timesheets (`effective_hours`) plus every
     * sub-task's total at any depth (`subtask_effective_hours`, the sum of the
     * children's `total_hours_spent`). Remaining, overtime and progress follow
     * from that and the allocated hours. Upstream recomputed only the line's
     * task and its direct parent, only on timesheet events: a moved line left
     * its hours on the old task, a third-level sub-task never reached the top
     * task, and changing allocated hours left remaining/progress stale.
     *
     * @return array{total_hours_spent: float, overtime: float, remaining_hours: float, progress: float}
     */
    public static function derivedHours(float $allocated, float $effective, float $subtasks): array
    {
        $spent = $effective + $subtasks;

        return [
            'total_hours_spent' => $spent,
            'overtime'          => $spent > $allocated ? $spent - $allocated : 0.0,
            'remaining_hours'   => $allocated - $spent,
            'progress'          => $allocated ? ($spent / $allocated) * 100 : 0.0,
        ];
    }

    /**
     * Re-sum a task's hours from its timesheets and sub-tasks, then every
     * ancestor up to the top task.
     *
     * Reads past the global scopes, filtered by the task's own key: this runs
     * from model hooks under whoever saved the timesheet, and a scoped read
     * (company or ownership) silently summed nothing for anyone who does not
     * own the task. Writes are query updates on rows found by key, so no task
     * hook re-enters; they follow the guarded timesheet or task save that
     * triggered them.
     */
    public static function recomputeHours(?int $taskId): void
    {
        $visited = [];

        while ($taskId !== null && ! isset($visited[$taskId])) {
            $visited[$taskId] = true;

            $row = static::withoutGlobalScopes()
                ->whereKey($taskId)
                ->first(['id', 'parent_id', 'allocated_hours']);

            if (! $row) {
                return;
            }

            $effective = (float) Timesheet::withoutGlobalScopes()
                ->where('task_id', $taskId)
                ->sum('unit_amount');

            $subtasks = (float) static::withoutGlobalScopes()
                ->where('parent_id', $taskId)
                ->whereNull('deleted_at')
                ->sum('total_hours_spent');

            static::withoutGlobalScopes()->whereKey($taskId)->update([
                'effective_hours'         => $effective,
                'subtask_effective_hours' => $subtasks,
                ...static::derivedHours((float) $row->allocated_hours, $effective, $subtasks),
            ]);

            $taskId = $row->parent_id;
        }
    }

    public function ownershipSources(): array
    {
        return [
            OwnerSource::column('creator_id'),
            OwnerSource::relation('users'),
            OwnerSource::followers(),
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($task) {
            $authUser = Auth::user();

            $task->creator_id ??= $authUser->id;

            // All global scopes, not just the company one: Project carries a
            // global OwnershipScope too, so dropping only CompanyScope still hid
            // the project from anyone who does not own it, and the task then fell
            // back to the *actor's* active company instead of the project's -
            // filing it under the wrong company.
            $task->company_id = Project::withoutGlobalScopes()->find($task->project_id)?->company_id ?? current_company_id();
        });

        // UF-052a (#1902): remaining hours, overtime and progress follow the
        // allocated hours on every save, not only on the next timesheet. Uses
        // the stored hours, so a save never re-sums timesheets here.
        static::saving(function (Task $task) {
            $task->forceFill(static::derivedHours(
                (float) $task->allocated_hours,
                (float) $task->effective_hours,
                (float) $task->subtask_effective_hours,
            ));
        });

        // UF-052a (#1941): a task moved under another parent, or a new
        // sub-task, changes every ancestor's hours; the old parent's too.
        static::saved(function (Task $task) {
            if (! $task->wasRecentlyCreated && ! $task->wasChanged('parent_id')) {
                return;
            }

            static::recomputeHours($task->parent_id);

            if ($task->wasChanged('parent_id') && ($old = $task->getOriginal('parent_id'))) {
                static::recomputeHours((int) $old);
            }
        });

        static::deleted(function (Task $task) {
            static::recomputeHours($task->parent_id);
        });

        static::updated(function ($task) {
            $task->timesheets()->update([
                'project_id' => $task->project_id,
                'partner_id' => $task->partner_id ?? $task->project?->partner_id,
                'company_id' => $task->company_id ?? $task->project?->company_id,
            ]);
        });
    }

    protected static function newFactory(): TaskFactory
    {
        return TaskFactory::new();
    }
}
