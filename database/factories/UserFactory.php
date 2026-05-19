<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name'              => fake()->name(),
            'email'             => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password'          => bcrypt('password'),
            'role'              => 'member',
            'company_id'        => null,
            'remember_token'    => Str::random(10),
        ];
    }

    public function superadmin(): static
    {
        return $this->state(['role' => 'superadmin', 'company_id' => null]);
    }

    public function admin(Company $company): static
    {
        return $this->state(['role' => 'admin', 'company_id' => $company->id]);
    }

    public function member(Company $company): static
    {
        return $this->state(['role' => 'member', 'company_id' => $company->id]);
    }

    public function sales(Company $company): static
    {
        return $this->state(['role' => 'sales', 'company_id' => $company->id]);
    }

    public function manager(Company $company): static
    {
        return $this->state(['role' => 'manager', 'company_id' => $company->id]);
    }
}
