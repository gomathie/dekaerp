<?php

namespace Systems365\TableViews\Models;

use Illuminate\Database\Eloquent\Model;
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

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
