<?php

use Systems365\Support\Filament\Concerns\HasChartTheme;

require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';

/**
 * U121 (production, 2026-12-03): a company with one $10 sale in December saw
 * the Sales over time line flat at 0 under a $10 Revenue figure; the line
 * had no point markers, so a lone value at the edge was lost. A series with
 * one or two values marks them; a busier one keeps the clean line.
 */
function sparsePointRadiusFor(array $data): int|array
{
    $chart = new class
    {
        use HasChartTheme;

        public static function radius(array $data): int|array
        {
            return self::sparsePointRadius($data);
        }
    };

    return $chart::radius($data);
}

it('marks a lone value on an otherwise empty line', function () {
    expect(sparsePointRadiusFor([0, 0, 0, 10.0]))->toBe([0, 0, 0, 4])
        ->and(sparsePointRadiusFor([0, 5, 0, 7]))->toBe([0, 4, 0, 4]);
});

it('keeps the clean line for a busy or empty series', function () {
    expect(sparsePointRadiusFor([1, 2, 3, 0]))->toBe(0)
        ->and(sparsePointRadiusFor([0, 0, 0]))->toBe(0)
        ->and(sparsePointRadiusFor([]))->toBe(0);
});
