<?php

use Illuminate\Support\Facades\Event;
use Systems365\Partner\Models\Partner;
use Systems365\Security\Models\Company as SecurityCompany;
use Systems365\Support\Models\Company;

/**
 * CR-6, 2026-12-03: plugins observe support's Company, while onboarding and
 * the company page save security's subclass. Eloquent names events after the
 * exact class, so accounting setup, the root category and the base-currency
 * guard never ran for companies created in production. The subclass now fires
 * its events under the base name, once.
 */
it('reaches listeners registered on the base company, once', function () {
    $created = 0;
    Event::listen('eloquent.created: '.Company::class, function () use (&$created): void {
        $created++;
    });

    $company = SecurityCompany::query()->create(['name' => 'Event Forwarding Ltd']);

    expect($created)->toBe(1)
        ->and(Partner::withoutGlobalScopes()->where('name', 'Event Forwarding Ltd')->count())->toBe(1)
        ->and($company->partner_id)->not->toBeNull();
});

it('lets a base company listener refuse a save of the subclass', function () {
    $company = SecurityCompany::query()->create(['name' => 'Refused Rename Ltd']);

    Event::listen('eloquent.updating: '.Company::class, fn () => false);

    $company->name = 'Renamed Ltd';

    expect($company->save())->toBeFalse()
        ->and($company->fresh()->name)->toBe('Refused Rename Ltd');
});
