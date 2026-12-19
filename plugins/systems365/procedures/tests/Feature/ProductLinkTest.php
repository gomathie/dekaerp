<?php

use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Filament\ProductContributions;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Procedure\Services\Publisher;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Product\Filament\Resources\ProductResource;
use Systems365\Product\Filament\Resources\ProductResource\Pages\ViewProduct;
use Systems365\Product\Filament\Resources\ProductResource\Support\ProductSchemaRegistry;
use Systems365\Product\Models\Product;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../Helpers/ProcedureHelper.php';

/**
 * "How to set this up" on a product's page (plan 14 Task 10, D-SOP-6):
 * published procedures whose published version names the product, in the
 * product's company, for people who may read procedures there.
 */
beforeEach(function (): void {
    ProcedureHelper::install();
    FilamentHelper::bootAdminPanel();
});

/**
 * The products plugin ships only the base resource; its pages are registered
 * by Sales, Inventory and the others. This is that base page with somewhere
 * to link back to, so the real page is drawn without installing them.
 */
class ProductLinkResource extends ProductResource
{
    public static function getIndexUrl(array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?Model $tenant = null, bool $shouldGuessMissingParameters = false): string
    {
        return '/';
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return [];
    }
}

class ProductLinkViewPage extends ViewProduct
{
    protected static string $resource = ProductLinkResource::class;
}

function productLinkProcedure(Company $company, array $products, string $title, bool $publish = true): Procedure
{
    $editor = ProcedureHelper::actingAsMember($company, [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::CREATE_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
        ProceduresAccess::PUBLISH_PERMISSION,
    ]);

    $procedure = app(ProcedureWriter::class)->save(null, [
        'folder_id'   => ProcedureHelper::folder($company)->id,
        'title'       => $title,
        'difficulty'  => Difficulty::EASY,
        'product_ids' => array_map(fn (Product $product): int => $product->id, $products),
        'steps'       => [['title' => 'Open']],
    ], $editor);

    if ($publish) {
        app(Publisher::class)->publish($procedure, $editor);
    }

    return $procedure->fresh();
}

it('lists the published procedures of a product on its page, for readers only', function (): void {
    $company = ProcedureHelper::company();
    $product = ProcedureHelper::product($company);
    $other = ProcedureHelper::product($company);

    $procedure = productLinkProcedure($company, [$product], 'Fit <b>the</b> FMB120');
    productLinkProcedure($company, [$other], 'Another product');
    productLinkProcedure($company, [$product], 'Not published yet', publish: false);
    $archived = productLinkProcedure($company, [$product], 'Out of use');
    DB::table('procedures_procedures')->where('id', $archived->id)->update(['state' => 'archived']);

    $reader = ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION, 'view_any_product_product', 'view_product_product']);
    $found = ProductContributions::proceduresFor($product, $reader);

    expect(array_column($found, 'title'))->toBe(['Fit <b>the</b> FMB120'])
        ->and($found[0]['url'])->toContain('procedure='.$procedure->id);

    Livewire::test(ProductLinkViewPage::class, ['record' => $product->id])
        ->assertOk()
        ->assertSee(__('procedures::google-docs.product-title'))
        ->assertSee('Fit <b>the</b> FMB120')
        ->assertDontSee('Fit <b>the</b> FMB120', escape: false)
        ->assertDontSee('Not published yet');

    $person = ProcedureHelper::actingAsMember($company, ['view_any_product_product', 'view_product_product']);

    expect(ProductContributions::proceduresFor($product, $person))->toBe([]);

    Livewire::test(ProductLinkViewPage::class, ['record' => $product->id])
        ->assertOk()
        ->assertDontSee(__('procedures::google-docs.product-title'));
});

it('links by the published version, not by a change the editor has not published', function (): void {
    $company = ProcedureHelper::company();
    $product = ProcedureHelper::product($company);
    $next = ProcedureHelper::product($company);
    $procedure = productLinkProcedure($company, [$product], 'Fit it');

    DB::table('procedures_procedure_product')->where('procedure_id', $procedure->id)->update(['product_id' => $next->id]);
    DB::table('procedures_procedures')->where('id', $procedure->id)->update(['title' => 'Draft title']);

    expect(array_column(ProductContributions::proceduresFor($product, auth()->user()), 'title'))->toBe(['Fit it'])
        ->and(ProductContributions::proceduresFor($next, auth()->user()))->toBe([]);
});

it('never shows another company\'s procedures on a shared product', function (): void {
    $mine = ProcedureHelper::company();
    $theirs = ProcedureHelper::company();
    $shared = ProcedureHelper::product($mine, shared: true)->fresh();

    productLinkProcedure($theirs, [$shared], 'Their way');
    productLinkProcedure($mine, [$shared], 'Our way');

    expect(array_column(ProductContributions::proceduresFor($shared, auth()->user()), 'title'))->toBe(['Our way']);

    // Their own product, opened by someone who only works with us.
    $theirProduct = ProcedureHelper::product($theirs);
    expect(ProductContributions::proceduresFor($theirProduct, auth()->user()))->toBe([]);
});

it('adds the section once, however often the plugin boots', function (): void {
    $before = count(ProductSchemaRegistry::renderInfolist('left.append'));
    ProductContributions::register();

    expect(count(ProductSchemaRegistry::renderInfolist('left.append')))->toBe($before);
});
