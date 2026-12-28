<?php

use Symfony\Component\Finder\Finder;

/**
 * 2026-12-26: the Overview trend arrows printed "â†—" in production. The
 * view had been saved through a wrong encoding (UTF-8 read as Windows-1252
 * and written back), which no other test notices.
 */
it('keeps every view and language file free of double-encoded characters', function (): void {
    $files = Finder::create()->files()->in(base_path('plugins/systems365'))
        ->path('/resources\/(views|lang)\//')
        ->name(['*.blade.php', '*.php']);

    $broken = [];

    foreach ($files as $file) {
        if (preg_match('/â†|â€|Ã©|Ã¨|Ã /u', $file->getContents()) === 1) {
            $broken[] = $file->getRelativePathname();
        }
    }

    expect($broken)->toBe([]);
});
