<?php

namespace Systems365\Invoice\Models;

use Systems365\Account\Models\Expense as BaseExpense;

/**
 * The Expenses screen's model, as Bill is for bills: the Invoices policy and
 * the invoice_* permissions attach to this class.
 */
class Expense extends BaseExpense {}
