<?php

namespace Systems365\Partner\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Partner\Enums\AccountType;
use Systems365\Partner\Models\Industry;
use Systems365\Partner\Models\Partner;
use Systems365\Partner\Models\Title;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\Concerns\HasCompanyDefault;

/**
 * @extends Factory<Partner>
 */
class PartnerFactory extends Factory
{
    use HasCompanyDefault;

    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Partner::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_type'     => AccountType::INDIVIDUAL,
            'name'             => fake()->name(),
            'email'            => fake()->unique()->safeEmail(),
            'job_title'        => fake()->jobTitle(),
            'website'          => fake()->url(),
            'tax_id'           => fake()->numerify('##########'),
            'phone'            => fake()->phoneNumber(),
            'mobile'           => fake()->phoneNumber(),
            'color'            => fake()->hexColor(),
            'company_registry' => fake()->numerify('CR-########'),
            'reference'        => fake()->unique()->word(),
            'creator_id'       => User::query()->value('id') ?? User::factory(),
            'user_id'          => User::query()->value('id') ?? User::factory(),
            'title_id'         => Title::factory(),
            'industry_id'      => Industry::factory(),
        ];
    }
}
