<?php

namespace Systems365\Support\Filament\Contracts;

/**
 * Marks a dashboard that lists the "needs attention" items itself, so the
 * welcome banner keeps only its count sentence there (U135: the greeting's
 * chips and the page's Needs attention list showed the same items twice).
 */
interface ShowsAttentionList {}
