<?php

declare(strict_types=1);

namespace Switon\Validating\Attribute;

use Attribute;
use InvalidArgumentException;
use Switon\Validating\AbstractConstraint;
use Switon\Validating\Validation;

use function explode;
use function strlen;

/**
 * Validation constraint attribute for decimal precision and scale limits.
 *
 * Use when numeric input must fit a DECIMAL(M,D)-style range.
 *
 * @see \Switon\Validating\AbstractConstraint
 * @see \Switon\Validating\Validation
 * @see \Switon\Validating\Validation::validate()
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
class Decimal extends AbstractConstraint
{
    /**
     * Create a new Decimal constraint.
     *
     * @param int $M Maximum total digits (precision), default 10; must be at least $D
     * @param int $D Maximum decimal places (scale), default 0
     * @param string|null $message Custom error message
     */
    public function __construct(public int $M = 10, public int $D = 0, public ?string $message = null)
    {
        if ($this->M < 0 || $this->D < 0 || $this->M < $this->D) {
            throw new InvalidArgumentException('Decimal precision M must be non-negative and greater than or equal to scale D.');
        }

        parent::__construct(message: $message);
    }

    /**
     * Reserve D places for the fraction even when the input is an integer.
     * Ignore the sign and leading integer zeros. Never round or expand exponents.
     */
    public function validate(Validation $validation): bool
    {
        if (!is_numeric($validation->value)) {
            return false;
        }

        $value = (string)$validation->value;
        if (preg_match('/^[+-]?(?:\d+\.?\d*|\.\d+)$/D', $value) !== 1) {
            return false;
        }

        [$integer, $fraction] = explode('.', $value, 2) + [1 => ''];
        return strlen(ltrim($integer, '+-0')) <= $this->M - $this->D
            && strlen($fraction) <= $this->D;
    }
}
