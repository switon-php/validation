<?php

declare(strict_types=1);

namespace Switon\Validating\Attribute;

use Attribute;
use Switon\Validating\AbstractConstraint;
use Switon\Validating\Validation;

use function is_array;

/**
 * Validation constraint attribute for cross-field equality checks.
 *
 * Use when one field must exactly match another field value, such as password confirmation.
 *
 * @see \Switon\Validating\AbstractConstraint
 * @see \Switon\Validating\Validation
 * @see \Switon\Validating\Validation::validate()
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
class EqualTo extends AbstractConstraint
{
    /**
     * Create a new EqualTo constraint.
     *
     * @param string $otherField Name of the field to compare against
     * @param string|null $label Display label for the current field
     * @param array<string, string> $labels Display labels for related fields
     * @param string|null $message Custom error message
     */
    public function __construct(
        public string     $otherField,
        protected ?string $label = null,
        protected array   $labels = [],
        public ?string    $message = null,
    ) {
        parent::__construct($label, $labels, $message);
    }

    /**
     * Validate that value equals another field's value.
     *
     * Compare strictly against the session source. In validate(), arrays retain
     * original values while objects reflect earlier successful field updates.
     *
     * @param Validation $validation Validation context
     *
     * @return bool True if values are equal, false otherwise
     */
    public function validate(Validation $validation): bool
    {
        $source = $validation->source;
        $otherValue = is_array($source)
            ? ($source[$this->otherField] ?? null)
            : ($source->{$this->otherField} ?? null);

        return $validation->value === $otherValue;
    }
}
