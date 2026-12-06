<?php

namespace Systems365\Recruitment\Models;

use Illuminate\Database\Eloquent\Model;
use Systems365\Security\Models\User;

class JobPositionInterviewer extends Model
{
    protected $table = 'recruitments_job_position_interviewers';

    protected $fillable = ['job_position_id', 'user_id'];

    public $timestamps = false;

    public function jobPosition()
    {
        return $this->belongsTo(JobPosition::class, 'job_position_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
