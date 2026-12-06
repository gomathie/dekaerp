<?php

namespace Systems365\Inventory\Exceptions;

use RuntimeException;

/**
 * A return that must not be created (upstream #1654, adopted in part
 * 2026-12-01): the transfer is not done, a quantity is negative, or nothing
 * would be returned. The message is for the person and is shown as is.
 */
class ReturnNotAllowedException extends RuntimeException {}
