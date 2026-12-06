<?php

namespace Systems365\Accounting\Models;

use Systems365\Account\Models\Journal as BaseJournal;

class Journal extends BaseJournal
{
    public function moveLines()
    {
        return $this->hasMany(MoveLine::class, 'journal_id');
    }
}
