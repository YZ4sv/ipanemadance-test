<?php

namespace Src\Shared\Domain\ValueObject;

use InvalidArgumentException;

final readonly class PhoneNumber
{
    private function __construct(public string $value) {}

    public static function fromString(string $raw): self
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (strlen($digits) === 11 && str_starts_with($digits, '8')) {
            $digits = '7'.substr($digits, 1);
        }

        if (strlen($digits) === 10) {
            $digits = '7'.$digits;
        }

        if (! preg_match('/^7\d{10}$/', $digits)) {
            throw new InvalidArgumentException('Некорректный номер телефона.');
        }

        return new self('+'.$digits);
    }

    public function masked(): string
    {
        $digits = substr($this->value, 1);
        $prefix = substr($digits, 0, 4);
        $suffix = substr($digits, -4);

        return '+'.$prefix.'***'.$suffix;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
