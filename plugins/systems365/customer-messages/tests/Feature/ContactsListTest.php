<?php

use Filament\Actions\BulkAction;
use Livewire\Livewire;
use Systems365\Contact\Filament\Resources\PartnerResource\Pages\ListPartners;
use Systems365\CustomerMessage\Enums\Audience;
use Systems365\CustomerMessage\Filament\PartnerContributions;
use Systems365\CustomerMessage\Filament\Resources\MessageResource;
use Systems365\CustomerMessage\Filament\Resources\MessageResource\Pages\CreateMessage;
use Systems365\Partner\Filament\Resources\PartnerResource\Support\PartnerSchemaRegistry;

require_once __DIR__.'/../Helpers/CustomerMessageHelper.php';

/**
 * "Send message" on the Contacts list (user, 2026-12-07: messages are part
 * of Contacts). The contacts ticked are handed to the new-message form, and
 * every one is checked on the server through MessageAudience first.
 */
beforeEach(function (): void {
    CustomerMessageHelper::install();
    FilamentHelper::bootAdminPanel();

    $this->company = CustomerMessageHelper::company();
});

function pickedIds(mixed $ids): array
{
    $ids = array_map('intval', (array) $ids);
    sort($ids);

    return $ids;
}

function pickedAudience(mixed $value): ?Audience
{
    return $value instanceof Audience ? $value : Audience::tryFrom((string) $value);
}

it('offers Send message among the bulk actions of the contacts list', function () {
    $names = collect(PartnerSchemaRegistry::renderTable('bulkActions'))
        ->filter(fn (mixed $action): bool => $action instanceof BulkAction)
        ->map(fn (BulkAction $action): ?string => $action->getName())
        ->all();

    // Once, however often the provider boots: the registry does not reset.
    expect(array_count_values($names)['customerMessagesSendMany'] ?? 0)->toBe(1);
});

it('opens a new message for the contacts ticked on the list', function () {
    CustomerMessageHelper::sender($this->company, [...CustomerMessageHelper::PERMISSIONS, 'view_any_contact_partner', 'view_any_partner_partner']);
    $first = CustomerMessageHelper::customer($this->company);
    $second = CustomerMessageHelper::customer($this->company);

    Livewire::test(ListPartners::class)
        ->callTableBulkAction('customerMessagesSendMany', [$first, $second])
        ->assertRedirect(MessageResource::getUrl('create'));

    Livewire::test(CreateMessage::class)
        ->assertSet('data.audience', fn (mixed $value): bool => pickedAudience($value) === Audience::Picked)
        ->assertSet('data.partner_ids', fn (mixed $ids): bool => pickedIds($ids) === pickedIds([$first->id, $second->id]));

    // Taken once: opening the form again starts empty.
    expect(session()->has(PartnerContributions::PICKED_SESSION_KEY))->toBeFalse();
});

it('opens the form for one customer when one contact is ticked', function () {
    CustomerMessageHelper::sender($this->company);
    $customer = CustomerMessageHelper::customer($this->company);

    expect(PartnerContributions::pickForMessage([$customer->id]))->toBeTrue();

    Livewire::test(CreateMessage::class)
        ->assertSet('data.audience', fn (mixed $value): bool => pickedAudience($value) === Audience::One)
        ->assertSet('data.partner_ids', fn (mixed $ids): bool => pickedIds($ids) === [$customer->id]);
});

/**
 * One foreign id refuses the whole selection. Dropping it quietly would
 * send to fewer people than were ticked; keeping it would message another
 * client's customer.
 */
it('refuses a selection that holds another company\'s contact', function () {
    CustomerMessageHelper::sender($this->company);
    $own = CustomerMessageHelper::customer($this->company);
    $foreign = CustomerMessageHelper::customer(CustomerMessageHelper::company());

    expect(PartnerContributions::pickForMessage([$own->id, $foreign->id]))->toBeFalse()
        ->and(session()->has(PartnerContributions::PICKED_SESSION_KEY))->toBeFalse()
        ->and(PartnerContributions::takePicked())->toBe([]);
});

it('refuses a selection with a deleted contact or with nothing in it', function () {
    CustomerMessageHelper::sender($this->company);
    $own = CustomerMessageHelper::customer($this->company);
    $deleted = CustomerMessageHelper::customer($this->company);
    $deleted->delete();

    expect(PartnerContributions::pickForMessage([$own->id, $deleted->id]))->toBeFalse()
        ->and(PartnerContributions::pickForMessage([]))->toBeFalse()
        ->and(session()->has(PartnerContributions::PICKED_SESSION_KEY))->toBeFalse();
});

it('refuses a user who may not write messages, whatever they ticked', function () {
    CustomerMessageHelper::sender($this->company, ['view_any_customer_message_message', 'view_any_partner_partner']);
    $customer = CustomerMessageHelper::customer($this->company);

    expect(PartnerContributions::pickForMessage([$customer->id]))->toBeFalse()
        ->and(session()->has(PartnerContributions::PICKED_SESSION_KEY))->toBeFalse();
});

/**
 * The selection is kept for one company. Switching company between the
 * list and the form, or a session value written for another company, gives
 * the form nothing.
 */
it('drops a selection kept for another company', function () {
    $other = CustomerMessageHelper::company();
    $theirs = CustomerMessageHelper::customer($other);
    CustomerMessageHelper::sender($this->company);

    session()->put(PartnerContributions::PICKED_SESSION_KEY, [
        'company_id'  => $other->id,
        'partner_ids' => [$theirs->id],
    ]);

    expect(PartnerContributions::takePicked())->toBe([])
        ->and(session()->has(PartnerContributions::PICKED_SESSION_KEY))->toBeFalse();
});

it('checks the kept contacts again when the form opens', function () {
    $theirs = CustomerMessageHelper::customer(CustomerMessageHelper::company());
    CustomerMessageHelper::sender($this->company);
    $own = CustomerMessageHelper::customer($this->company);

    // A session value naming a foreign contact under the right company.
    session()->put(PartnerContributions::PICKED_SESSION_KEY, [
        'company_id'  => $this->company->id,
        'partner_ids' => [$own->id, $theirs->id],
    ]);

    expect(PartnerContributions::takePicked())->toBe([$own->id]);
});

/**
 * UF-042, 2026-12-12: Filament 5.12 asks each card layout's visible() once
 * with no record when it lists the table's visible columns. PartnersTable
 * read the record there and every contacts, customers and vendors list
 * answered 500. Without a record the layout counts as visible (as in 5.7),
 * so the columns inside it, email among them, stay searchable.
 */
it('opens the contacts list and still searches the email inside a card', function () {
    CustomerMessageHelper::sender($this->company, [...CustomerMessageHelper::PERMISSIONS, 'view_any_contact_partner', 'view_any_partner_partner']);
    $found = CustomerMessageHelper::customer($this->company, ['email' => 'findme-uf042@example.com', 'job_title' => 'Buyer']);
    $other = CustomerMessageHelper::customer($this->company, ['email' => 'someone-else@example.com']);

    Livewire::test(ListPartners::class)
        ->assertSuccessful()
        ->searchTable('findme-uf042')
        ->assertCanSeeTableRecords([$found])
        ->assertCanNotSeeTableRecords([$other]);
});
