<?php

namespace Systems365\Maintenance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Systems365\Field\Traits\HasCustomFields;
use Systems365\Maintenance\Database\Factories\TeamFactory;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

class Team extends Model
{
    use BelongsToCompany;
    use HasCustomFields, HasFactory, SoftDeletes;

    protected $table = 'maintenance_teams';

    protected $fillable = [
        'name',
        'creator_id',
        'company_id',
        'deleted_at',
    ];

    public function getModelTitle(): string
    {
        return __('maintenance::models/team.title');
    }

    public static function autoAssignsCompany(): bool
    {
        return false;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function equipments(): HasMany
    {
        return $this->hasMany(Equipment::class, 'maintenance_team_id');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class, 'maintenance_team_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'maintenance_team_users', 'team_id', 'user_id');
    }

    protected static function newFactory(): TeamFactory
    {
        return TeamFactory::new();
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $team): void {
            $authUser = Auth::user();

            $team->creator_id ??= $authUser?->id;
        });
    }
}
