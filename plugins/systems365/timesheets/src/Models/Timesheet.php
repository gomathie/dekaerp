<?php

namespace Systems365\Timesheet\Models;

use Systems365\Field\Traits\HasCustomFields;
use Systems365\Project\Models\Timesheet as BaseTimesheet;

class Timesheet extends BaseTimesheet
{
    use HasCustomFields;
}
