<?php

use Illuminate\Testing\TestResponse;
use Systems365\WaterFactory\Models\Bagger;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Models\FactoryDay;
use Systems365\WaterFactory\Services\DifferenceDecisions;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Services\MaterialCheck;

require_once __DIR__.'/../../../Helpers/WaterFactoryHelper.php';

/**
 * Shift screens on the phone (2026-12-22): open a shift, issue materials,
 * bagger lines, waste, submit and the bag check, with the routes and shapes
 * of the app's stand-in. Every write goes through the web's own service, a
 * replayed Idempotency-Key answers the same shift, every figure is the
 * server's, and another company's shift is not found.
 */
beforeEach(function (): void {
    WaterFactoryHelper::install();
});

const SHIFT_PHONE_ALL = [
    'view_any_water_factory_shift', 'view_water_factory_shift', 'create_water_factory_shift',
    'update_water_factory_shift', 'submit_water_factory_shift', MaterialCheck::PERMISSION,
    DifferenceDecisions::PERMISSION, 'view_any_water_factory_difference', 'view_any_water_factory_factory::day',
];

/** @return array<string, mixed> */
function shiftPhoneFactory(array $permissions = SHIFT_PHONE_ALL, array $parts = ['material_check' => true, 'bagger_register' => true]): array
{
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_manage_settings']);
    app(FlowSetup::class)->apply($company, $parts);

    $ready['kofi'] = Bagger::query()->create(['name' => 'Kofi', 'company_id' => $company->id]);
    $ready['user'] = CompanyHelper::actingAsCompanyUser($company, $permissions);
    $ready['token'] = SecurityHelper::appToken($ready['user']);
    $ready['name'] = CompanySetting::forCompany($company->id)->shiftNames()[0];

    return $ready;
}

function shiftPhone(array $ready, string $method, string $route, array $body = [], array $parameters = [], ?string $key = null): TestResponse
{
    return test()->withToken($ready['token'])
        ->withHeaders(array_filter(['X-Company-Id' => (string) $ready['company']->id, 'Idempotency-Key' => $key]))
        ->json($method, route('admin.api.v1.water-factory.'.$route, $parameters), $body);
}

it('runs a shift from the phone: open, issue, bagger line, waste, submit and bag check', function (): void {
    $ready = shiftPhoneFactory();
    $date = now()->toDateString();

    $materials = shiftPhone($ready, 'GET', 'materials')->assertOk();
    expect(collect($materials->json('data.film_lots'))->pluck('lot'))->toContain('FILM-1')
        ->and(collect($materials->json('data.operators'))->pluck('id'))->toContain($ready['user']->id);

    $opened = shiftPhone($ready, 'POST', 'days.shifts.store', ['name' => $ready['name']], ['date' => $date], 'open-a')->assertCreated();
    $again = shiftPhone($ready, 'POST', 'days.shifts.store', ['name' => $ready['name']], ['date' => $date], 'open-a')->assertOk();
    $id = $opened->json('data.id');

    expect($again->json('data.id'))->toBe($id)->and($opened->json('data.state'))->toBe('open');

    shiftPhone($ready, 'POST', 'shifts.issues.store', [
        'operator_id' => $ready['user']->id, 'film_lot_ids' => [$ready['filmLot']->id], 'outer_bags' => 40,
    ], ['shift' => $id], 'issue-a')->assertCreated()->assertJsonPath('data.figures.bags_issued', '40');

    shiftPhone($ready, 'PUT', 'shifts.bagger-lines.update', ['assigned' => 40, 'unused' => 5], ['shift' => $id, 'bagger' => $ready['kofi']->id], 'line-a')
        ->assertOk()
        ->assertJsonPath('data.lines.0.finished', '35')
        ->assertJsonPath('data.figures.finished', '35');

    shiftPhone($ready, 'PUT', 'shifts.waste.update', ['waste' => 2], ['shift' => $id], 'waste-a')
        ->assertOk()
        ->assertJsonPath('data.figures.bags_used', '37')
        ->assertJsonPath('data.figures.expected_return', '3');

    shiftPhone($ready, 'POST', 'shifts.submit', [], ['shift' => $id], 'submit-a')
        ->assertCreated()
        ->assertJsonPath('data.state', 'submitted')
        ->assertJsonPath('warnings', []);
    shiftPhone($ready, 'POST', 'shifts.submit', [], ['shift' => $id], 'submit-a')->assertOk();

    shiftPhone($ready, 'POST', 'shifts.returns.store', ['outer_bags' => 2], ['shift' => $id], 'return-a')
        ->assertCreated()
        ->assertJsonPath('data.state', 'returned')
        ->assertJsonPath('data.bag_check.difference', '-1');

    expect(Difference::withoutGlobalScopes()->where('company_id', $ready['company']->id)->count())->toBe(1);

    $day = shiftPhone($ready, 'GET', 'days.today')->assertOk();
    expect($day->json('data.shifts.0'))->toBe(['id' => $id, 'name' => $ready['name'], 'state' => 'returned'])
        ->and($day->json('data.shift_names'))->toContain($ready['name']);
});

it('refuses a second shift of the same name, a closed day, a future day and a submit with no bagger', function (): void {
    $ready = shiftPhoneFactory();
    $date = now()->toDateString();

    $id = shiftPhone($ready, 'POST', 'days.shifts.store', ['name' => $ready['name']], ['date' => $date], 'open-a')->assertCreated()->json('data.id');
    shiftPhone($ready, 'POST', 'days.shifts.store', ['name' => $ready['name']], ['date' => $date], 'open-b')
        ->assertStatus(422)
        ->assertJsonPath('errors.name.0', __('water-factory::api.shift-taken'));
    shiftPhone($ready, 'POST', 'days.shifts.store', ['name' => 'not-a-shift'], ['date' => $date], 'open-c')->assertStatus(422);
    shiftPhone($ready, 'POST', 'days.shifts.store', ['name' => $ready['name']], ['date' => now()->addDays(2)->toDateString()], 'open-d')
        ->assertStatus(422)
        ->assertJsonPath('message', __('water-factory::api.day-future'));

    shiftPhone($ready, 'POST', 'shifts.submit', [], ['shift' => $id], 'submit-a')
        ->assertStatus(422)
        ->assertJsonPath('errors.lines.0', __('water-factory::api.shift-needs-bagger'));

    // A closed day takes no new shift: the next day's name is free, its close is not.
    FactoryDay::query()->forceCreate(['company_id' => $ready['company']->id, 'business_date' => now()->subDay()->toDateString(), 'floor_count' => 0]);

    shiftPhone($ready, 'POST', 'days.shifts.store', ['name' => $ready['name']], ['date' => now()->subDay()->toDateString()], 'open-e')
        ->assertStatus(422)
        ->assertJsonPath('message', __('water-factory::api.day-closed'));
});

it('answers another company\'s shift as not found and refuses a user without the right', function (): void {
    $ready = shiftPhoneFactory();
    $other = shiftPhoneFactory();
    $theirs = WaterFactoryHelper::draftShift($other['company'], $other);

    shiftPhone($ready, 'GET', 'shifts.show', [], ['shift' => $theirs->id])->assertNotFound();
    shiftPhone($ready, 'PUT', 'shifts.waste.update', ['waste' => 1], ['shift' => $theirs->id], 'x-a')->assertNotFound();

    $reader = shiftPhoneFactory(['view_any_water_factory_shift']);
    shiftPhone($reader, 'POST', 'days.shifts.store', ['name' => $reader['name']], ['date' => now()->toDateString()], 'x-b')->assertForbidden();
    shiftPhone($reader, 'GET', 'materials')->assertForbidden();
});

it('tells the app the shift screens only from the flow part and the right', function (): void {
    $ready = shiftPhoneFactory();
    $flags = test()->withToken($ready['token'])->getJson(route('admin.api.v1.me'))->assertOk()->json('capabilities.'.$ready['company']->id);

    expect($flags['materials'])->toBeTrue()->and($flags['bagger_register'])->toBeTrue();

    $partsOff = shiftPhoneFactory(SHIFT_PHONE_ALL, ['material_check' => false, 'bagger_register' => false]);
    $flags = test()->withToken($partsOff['token'])->getJson(route('admin.api.v1.me'))->assertOk()->json('capabilities.'.$partsOff['company']->id);

    expect($flags['materials'])->toBeFalse()->and($flags['bagger_register'])->toBeFalse();

    $noRight = shiftPhoneFactory(['view_any_water_factory_shift']);
    $flags = test()->withToken($noRight['token'])->getJson(route('admin.api.v1.me'))->assertOk()->json('capabilities.'.$noRight['company']->id);

    expect($flags['materials'])->toBeFalse()->and($flags['bagger_register'])->toBeFalse();
});

it('undoes and edits a difference decision from the phone, once per key', function (): void {
    $ready = shiftPhoneFactory();
    // The services read the web guard; the phone calls below use the token.
    test()->actingAs($ready['user'], 'web');
    $shift = WaterFactoryHelper::draftShift($ready['company'], $ready);
    app(MaterialCheck::class)->issue($shift, [['product_id' => $ready['packing']->id, 'quantity' => 40]], 'iss-u');
    $shift->forceFill(['state' => 'submitted', 'good_bags' => 30, 'packaging_waste' => 2])->save();
    app(MaterialCheck::class)->receiveReturn($shift->refresh(), [['product_id' => $ready['packing']->id, 'quantity' => 6]], 'ret-u');

    $difference = Difference::withoutGlobalScopes()->where('company_id', $ready['company']->id)->firstOrFail();
    // Back to the token only, as a phone sends it.
    auth()->forgetGuards();

    shiftPhone($ready, 'POST', 'differences.decide', ['decision' => 'write_off', 'reason' => 'Lost'], ['difference' => $difference->id], 'd-a')
        ->assertCreated()->assertJsonPath('data.state', 'written_off');

    shiftPhone($ready, 'POST', 'differences.change', ['decision' => 'charge', 'reason' => 'Kofi took them', 'charged_user_id' => $ready['user']->id], ['difference' => $difference->id], 'c-a')
        ->assertCreated()
        ->assertJsonPath('data.state', 'charged')
        ->assertJsonPath('data.charged_to.id', $ready['user']->id);
    shiftPhone($ready, 'POST', 'differences.change', ['decision' => 'charge', 'reason' => 'Kofi took them', 'charged_user_id' => $ready['user']->id], ['difference' => $difference->id], 'c-a')
        ->assertOk();

    shiftPhone($ready, 'POST', 'differences.undo', ['reason' => ''], ['difference' => $difference->id], 'u-0')->assertStatus(422);
    shiftPhone($ready, 'POST', 'differences.undo', ['reason' => 'Mistake'], ['difference' => $difference->id], 'u-a')
        ->assertCreated()
        ->assertJsonPath('data.state', 'open');
    shiftPhone($ready, 'POST', 'differences.undo', ['reason' => 'Mistake'], ['difference' => $difference->id], 'u-a')->assertOk();
    shiftPhone($ready, 'POST', 'differences.undo', ['reason' => 'Again'], ['difference' => $difference->id], 'u-b')->assertStatus(422);
});
