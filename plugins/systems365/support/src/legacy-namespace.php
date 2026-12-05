<?php

/**
 * Rebrand R3 (docs/planned/02-rebrand-namespace-plan.md §4a, RB-D7): the code
 * moved from Webkul\ to Systems365\. A value written before the move can still
 * name an old class after the rewrite migration has run: a queued job already
 * serialized, a cached value, a session, a row added between deploy and
 * migrate. Without this, unserialize() and morph lookups fail on it and the
 * record breaks silently. Any Webkul\X asked for is aliased to Systems365\X
 * when that class exists. Remove only once production has run a full release
 * with no hit (rebrand plan, R5 follow-up).
 */
spl_autoload_register(static function (string $class): void {
    if (! str_starts_with($class, 'Webkul\\')) {
        return;
    }

    $current = 'Systems365\\'.substr($class, strlen('Webkul\\'));

    if (class_exists($current) || interface_exists($current) || trait_exists($current) || enum_exists($current)) {
        class_alias($current, $class);
    }
});
