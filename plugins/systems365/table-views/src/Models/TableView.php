<?php

namespace Systems365\TableViews\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Systems365\Security\Models\User;

class TableView extends Model
{
    protected $fillable = [
        'name',
        'icon',
        'color',
        'is_public',
        'filters',
        'filterable_type',
        'user_id',
    ];

    protected $casts = [
        'filters' => 'array',
    ];

    /**
     * The saved view with this key, only if the signed-in person owns it.
     *
     * Why (UF-048a, upstream #1946): the menu shows Edit, Replace and Delete
     * only on your own views, but the actions took any id from the request,
     * so a crafted Livewire call read, renamed, published or deleted another
     * user's private view. Every write action reads through this; a view that
     * is not yours answers 404, the same as one that does not exist.
     */
    public static function ownedByCurrentUser(mixed $key): self
    {
        $view = static::query()
            ->whereKey($key)
            ->where('user_id', Auth::id())
            ->first();

        abort_if(Auth::id() === null || $view === null, 404);

        return $view;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
