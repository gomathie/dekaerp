<?php

namespace Systems365\Chatter\Models;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Systems365\Chatter\Services\ChatterNotificationService;
use Systems365\Security\Models\User;
use Systems365\Support\Models\ActivityType;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

class Message extends Model
{
    use BelongsToCompany;

    protected $table = 'chatter_messages';

    protected $fillable = [
        'company_id',
        'activity_type_id',
        'messageable_type',
        'messageable_id',
        'type',
        'name',
        'subject',
        'body',
        'summary',
        'is_internal',
        'date_deadline',
        'pinned_at',
        'log_name',
        'event',
        'assigned_to',
        'causer_type',
        'causer_id',
        'properties',
    ];

    /**
     * `acting_user_id` is deliberately not fillable: only the creating hook
     * sets it, so an API payload cannot name someone else as the author.
     *
     * @var (Closure(): ?int)|null
     */
    protected static ?Closure $actingUserResolver = null;

    protected $casts = [
        'properties'    => 'array',
        'date_deadline' => 'date',
    ];

    public function messageable(): MorphTo
    {
        return $this->morphTo();
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function activityType()
    {
        return $this->belongsTo(ActivityType::class, 'activity_type_id');
    }

    public function causer()
    {
        return $this->morphTo();
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * The DEKA administrator who wrote this row while signed in as the
     * causer (support sign-in). Null otherwise.
     */
    public function actingUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acting_user_id');
    }

    /**
     * Security registers who is acting behind a support sign-in; chatter
     * must not name Security's impersonation service itself.
     *
     * @param  (Closure(): ?int)|null  $resolver
     */
    public static function resolveActingUserUsing(?Closure $resolver): void
    {
        static::$actingUserResolver = $resolver;
    }

    public static function actingUserId(): ?int
    {
        return static::$actingUserResolver instanceof Closure
            ? (static::$actingUserResolver)()
            : null;
    }

    public function setPropertiesAttribute($value)
    {
        $this->attributes['properties'] = json_encode($value);
    }

    public static function boot()
    {
        parent::boot();

        $user = Filament::auth()->user() ?? Auth::user();

        if ($user) {
            static::creating(function ($data) use ($user) {
                DB::transaction(function () use ($data, $user) {
                    $data->causer_type = $user->getMorphClass();
                    $data->causer_id = $user->id;
                });
            });

            static::updating(function ($data) use ($user) {
                $data->causer_type = $user->getMorphClass();
                $data->causer_id = $user->id;
            });
        }

        // Read at each create, not at boot: during a support sign-in the
        // causer is the company's employee, and without this the Activity
        // log credited them with what DEKA support changed (owner,
        // 2026-12-14).
        // Only set during a sign-in, so an ordinary insert never names the
        // column (safe while the deploy has not yet run the migration).
        static::creating(function (Message $message): void {
            $actingUserId = static::actingUserId();

            if ($actingUserId !== null && $message->acting_user_id === null) {
                $message->acting_user_id = $actingUserId;
            }
        });

        static::created(function (Message $message) {
            app()->terminating(function () use ($message) {
                $message->unsetRelation('messageable');

                app(ChatterNotificationService::class)->notifyFollowers($message);
            });
        });
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'message_id');
    }

    /**
     * Whether this person may mark done, edit or cancel this activity.
     *
     * Why (UF-048b, upstream #1916): the chatter panel let anyone who could
     * open a record cancel (delete) or rewrite an activity someone else
     * scheduled. Allowed: the person it is assigned to, the person who
     * scheduled it, or someone who may edit the record itself. Fails closed
     * with nobody signed in.
     */
    public function mayChangeActivity(?User $user, Model $record): bool
    {
        if ($user === null) {
            return false;
        }

        if ((int) $this->assigned_to === (int) $user->getKey() || $this->isAuthoredBy($user)) {
            return true;
        }

        return $user->can('update', $record);
    }

    /**
     * Whether this person may delete this message from the chatter.
     *
     * Why (UF-048b, upstream #1916): a crafted Livewire call deleted any
     * message, other people's notes and the automatic change history
     * included, with no soft delete. Only the author's own note or message
     * goes; history rows (they carry an event) are never deleted here.
     */
    public function mayBeDeletedBy(?User $user): bool
    {
        return $user !== null && $this->event === null && $this->isAuthoredBy($user);
    }

    protected function isAuthoredBy(User $user): bool
    {
        return $this->causer_id !== null
            && (int) $this->causer_id === (int) $user->getKey()
            && in_array($this->causer_type, [null, $user->getMorphClass(), $user::class, User::class], true);
    }
}
