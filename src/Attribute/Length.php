<?php

declare(strict_types=1);

namespace Switon\Validating\Attribute;

use Attribute;
use Switon\Validating\AbstractConstraint;
use Switon\Validating\Validation;

use function mb_strlen;

/**
 * Validation constraint attribute for string length rules.
 *
 * Use when a field must satisfy an exact length or an inclusive range. Use MinLength for a lower bound alone.
 *
 * @see \Switon\Validating\AbstractConstraint
 * @see \Switon\Validating\Validation
 * @see \Switon\Validating\Validation::validate()
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
class Length extends AbstractConstraint
{
    /**
     * Create a new Length constraint.
     *
     * @param int $min Minimum length (or exact length if max is null)
     * @param int|null $max Maximum length (null for exact length validation)
     * @param string|null $message Custom error message
     */
    public function __construct(public int $min, public ?int $max = null, public ?string $message = null)
    {
        parent::__construct(message: $message);
    }

    /** Exact lengths have no upper-bound placeholder to interpolate. */
    public function getMessage(): string
    {
        return $this->max === null && $this->message === null ? static::class . '::exact' : parent::getMessage();
    }

    /**
     * Validate string length.
     *
     * This method:
     * 1. Counts characters using mb_strlen() (Unicode-safe)
     * 2. If max is null: validates exact length (length === min)
     * 3. If max is set: validates range (min <= length <= max)
     *
     * @param Validation $validation Validation context
     *
     * @return bool True if length is valid, false otherwise
     */
    public function validate(Validation $validation): bool
    {
        if (!is_string($validation->value)) {
            return false;
        }

        // Use multibyte-safe character counting
        $length = mb_strlen($validation->value);

        return $length >= $this->min && $length <= ($this->max ?? $this->min);
    }
}
