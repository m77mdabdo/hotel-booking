<?php

declare(strict_types=1);

namespace App\Core\Validation;

use RuntimeException;

final class ValidationException extends RuntimeException
{
    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $oldInput
     */
    public function __construct(
        private readonly array $errors,
        private readonly array $oldInput = [],
        private readonly ?string $redirectTo = null,
    ) {
        parent::__construct('The given data was invalid.');
    }

    /** @param array<string, mixed> $oldInput */
    public static function withMessage(string $field, string $message, array $oldInput = [], ?string $redirectTo = null): self
    {
        unset($oldInput['password'], $oldInput['password_confirmation'], $oldInput['_token']);

        return new self([$field => $message], $oldInput, $redirectTo);
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @return array<string, mixed> */
    public function oldInput(): array
    {
        return $this->oldInput;
    }

    public function redirectTo(): ?string
    {
        return $this->redirectTo;
    }
}
