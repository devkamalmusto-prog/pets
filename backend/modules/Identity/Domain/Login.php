<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

use Modules\Shared\Domain\ValueObjects\Phone;

/** People sign in with an email or a phone number typed into one field. */
final readonly class Login
{
    private function __construct(public string $column, public string $value) {}

    public static function parse(string $typed): self
    {
        $typed = trim($typed);

        return str_contains($typed, '@')
            ? new self('email', mb_strtolower($typed))
            : new self('phone', (string) Phone::normalize($typed));
    }

    public function isEmail(): bool
    {
        return $this->column === 'email';
    }

    public function isValid(): bool
    {
        return $this->isEmail()
            ? filter_var($this->value, FILTER_VALIDATE_EMAIL) !== false
            : preg_match(Phone::PATTERN, $this->value) === 1;
    }
}
