<?php

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyWrites;
use Systems365\Support\Services\IdempotentWrites;

require_once __DIR__.'/../../Helpers/SecurityHelper.php';
require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/CompanyHelper.php';

/**
 * The one Idempotency-Key rule of every API write (2026-12-19): a key is
 * spent only by a write that went through, per company and kind of write.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();

    $this->company = Company::factory()->create();
    CompanyHelper::actingAsCompanyUser($this->company);
    $this->writes = 0;
});

function idempotent(string $key, array $body = ['amount' => 5], string $scope = 'thing', ?Closure $write = null, ?int $companyId = null): JsonResponse
{
    $request = Request::create('/', 'POST');
    $request->headers->set('Idempotency-Key', $key);

    return app(IdempotentWrites::class)->run(
        $request,
        $companyId ?? test()->company->id,
        $scope,
        $body,
        $write ?? fn (): int => 100 + ++test()->writes,
        fn (int $id, bool $replayed): JsonResponse => response()->json(['id' => $id], $replayed ? 200 : 201),
    );
}

it('writes once and answers the same key and body with the first record', function (): void {
    $first = idempotent('a');
    $second = idempotent('a', ['amount' => '5']);

    expect($first->getStatusCode())->toBe(201)
        ->and($second->getStatusCode())->toBe(200)
        ->and($second->getData(true))->toBe($first->getData(true))
        ->and($this->writes)->toBe(1);
});

it('answers 409 to the same key with another body or from another person', function (): void {
    idempotent('b');

    expect(fn () => idempotent('b', ['amount' => 6]))->toThrow(HttpException::class, __('support::api.idempotency.conflict'));

    CompanyHelper::actingAsCompanyUser($this->company);

    expect(fn () => idempotent('b'))->toThrow(HttpException::class, __('support::api.idempotency.conflict'))
        ->and($this->writes)->toBe(1);
});

it('leaves the key free after a refused write', function (): void {
    expect(fn () => idempotent('c', write: fn () => throw ValidationException::withMessages(['x' => 'no'])))
        ->toThrow(ValidationException::class);

    expect(DB::table(IdempotentWrites::TABLE)->where('idempotency_key', 'c')->exists())->toBeFalse()
        ->and(idempotent('c', ['amount' => 6])->getStatusCode())->toBe(201);
});

it('keeps keys apart per company and per kind of write', function (): void {
    $other = CompanyHelper::asNobody(fn () => Company::factory()->create());

    idempotent('d');
    idempotent('d', scope: 'other-thing');
    idempotent('d', companyId: $other->id);

    expect($this->writes)->toBe(3);
});

it('refuses a write into a company that may not be written to, and spends nothing', function (): void {
    Event::listen(CompanyWrites::WRITING, fn () => throw ValidationException::withMessages(['company' => 'read-only']));

    expect(fn () => idempotent('e'))->toThrow(ValidationException::class, 'read-only');

    expect($this->writes)->toBe(0)
        ->and(DB::table(IdempotentWrites::TABLE)->where('idempotency_key', 'e')->exists())->toBeFalse();
});
