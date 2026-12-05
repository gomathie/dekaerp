<?php

namespace Systems365\Logistics\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Logistics\Enums\ExpensePaidBy;
use Systems365\Logistics\Enums\ExpenseState;
use Systems365\Logistics\Models\Expense;
use Systems365\Logistics\Models\ExpenseCategory;
use Systems365\Support\Models\Company;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    public function definition(): array
    {
        return [
            'date'        => now()->toDateString(),
            'amount'      => fake()->randomFloat(2, 5, 300),
            'paid_by'     => ExpensePaidBy::COMPANY,
            'state'       => ExpenseState::DRAFT,
            'description' => fake()->sentence(),
            'category_id' => fn () => ExpenseCategory::factory(),
            'company_id'  => fn () => Company::query()->value('id') ?? Company::factory(),
        ];
    }
}
