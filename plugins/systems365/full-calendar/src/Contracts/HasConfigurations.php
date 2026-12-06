<?php

namespace Systems365\FullCalendar\Contracts;

interface HasConfigurations
{
    public function config(): array;

    public function getConfig(): array;
}
