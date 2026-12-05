<?php

namespace Systems365\Logistics\Support;

use Systems365\Support\Support\CompanyStorage as BaseCompanyStorage;

/**
 * Moved to Systems365\Support\Support\CompanyStorage (2026-11-26) so Expenses
 * can store receipts the same way. Kept under this name for Logistics'
 * existing callers; one implementation.
 */
class CompanyStorage extends BaseCompanyStorage {}
