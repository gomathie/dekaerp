<?php

namespace Systems365\Partner\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Systems365\Partner\Database\Factories\TitleFactory;
use Systems365\Security\Models\User;

class Title extends Model
{
    use HasFactory;

    protected $table = 'partners_titles';

    protected $fillable = [
        'name',
        'short_name',
        'creator_id',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($title) {
            $title->creator_id ??= Auth::id();
        });
    }

    protected static function newFactory(): TitleFactory
    {
        return TitleFactory::new();
    }
}
