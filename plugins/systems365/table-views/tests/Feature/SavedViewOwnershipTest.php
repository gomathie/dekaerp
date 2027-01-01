<?php

use Symfony\Component\HttpKernel\Exception\HttpException;
use Systems365\Security\Models\User;
use Systems365\TableViews\Models\TableView;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensureERPInstalled();
});

function savedViewOf(User $owner): TableView
{
    return TableView::query()->create([
        'name'            => 'Private view',
        'is_public'       => false,
        'filters'         => [],
        'filterable_type' => 'Example\\ListPage',
        'user_id'         => $owner->id,
    ]);
}

it('refuses another user\'s saved view by id with not found', function () {
    $owner = User::factory()->create();
    $view = savedViewOf($owner);

    $this->actingAs(User::factory()->create());

    expect(fn () => TableView::ownedByCurrentUser($view->id))
        ->toThrow(fn (HttpException $e) => expect($e->getStatusCode())->toBe(404));
});

it('gives the owner their own saved view', function () {
    $owner = User::factory()->create();
    $view = savedViewOf($owner);

    $this->actingAs($owner);

    expect(TableView::ownedByCurrentUser($view->id)->is($view))->toBeTrue();
});

it('refuses a saved view to nobody signed in', function () {
    $view = savedViewOf(User::factory()->create());

    expect(fn () => TableView::ownedByCurrentUser($view->id))->toThrow(HttpException::class);
});
