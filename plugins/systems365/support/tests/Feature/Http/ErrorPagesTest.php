<?php

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * DEKA error pages, 2026-12-03 (user: "build beautiful error pages", comic
 * version approved from a mockup). One self-contained view
 * (resources/views/errors/deka.blade.php) serves every common status code.
 * It must render without the panel, and it must never print the exception's
 * own message, which can carry SQL, file paths or another company's data.
 */
dataset('error codes', ['401', '403', '404', '419', '429', '500', '503']);

it('renders the DEKA page for each status code', function (string $code): void {
    $html = view('errors.'.$code)->render();

    expect($html)
        ->toContain(__('support::errors.'.$code.'.title'))
        ->toContain(__('support::errors.'.$code.'.body'))
        ->toContain('<svg viewBox="0 0 240 190"')
        ->not->toContain('support::errors.');
})->with('error codes');

it('shows the page in the person’s language', function (): void {
    app()->setLocale('fr');

    expect(view('errors.404')->render())
        ->toContain('Nous ne trouvons pas cette page')
        ->toContain('lang="fr"');

    app()->setLocale('ar');

    expect(view('errors.404')->render())->toContain('dir="rtl"');
});

it('never prints the exception message on a server error', function (): void {
    config(['app.debug' => false]);

    $request = Request::create('/shop/anything');
    app()->instance('request', $request);

    $response = app(ExceptionHandler::class)->render(
        $request,
        new RuntimeException('SQLSTATE[42P01] select * from secret_table where company_id = 7'),
    );

    expect($response->getStatusCode())->toBe(500)
        ->and($response->getContent())
        ->toContain(__('support::errors.500.title'))
        ->not->toContain('secret_table')
        ->not->toContain('SQLSTATE');
});

it('serves the page to a guest who opens an unknown address', function (): void {
    $request = Request::create('/no/such/page');
    app()->instance('request', $request);

    $response = app(ExceptionHandler::class)->render($request, new HttpException(404));

    expect($response->getStatusCode())->toBe(404)
        ->and($response->getContent())->toContain(__('support::errors.404.title'));
});
