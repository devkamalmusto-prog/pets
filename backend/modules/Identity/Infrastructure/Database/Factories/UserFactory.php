<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Identity\Domain\Role;
use Modules\Identity\Domain\User;

/** @extends Factory<User> */
final class UserFactory extends Factory
{
    protected $model = User::class;

    private static ?string $password = null;

    public function definition(): array
    {
        $name = fake()->name();

        return [
            'role_id' => fn () => Role::idOf(Role::OWNER),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+9639'.fake()->unique()->numerify('########'),
            'password' => self::$password ??= Hash::make('Password1'),
            'locale' => 'ar',
            'status' => 'active',
            'verified_at' => now(),
        ];
    }

    public function role(string $key): static
    {
        return $this->state(fn () => ['role_id' => Role::idOf($key)]);
    }

    public function unverified(): static
    {
        return $this->state(['verified_at' => null]);
    }
}
