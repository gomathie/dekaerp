<?php

namespace Systems365\Employee\Enums;

enum ResumeDisplayType: string
{
    case Classic = 'classic';

    public static function options(): array
    {
        return [
            self::Classic->value => __('employees::enums/resume-display-type.classic'),
        ];
    }
}
