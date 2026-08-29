<?php

declare(strict_types=1);

namespace Switon\Validating;

use Switon\Core\Attribute\AiEntry;

/**
 * Defines the validation contract for values and field sets.
 *
 * Use when application or framework code must validate field sets or open manual validation sessions.
 *
 * Rules run in order. Read normalized values from the result of `validate()`.
 * For partial array updates, pass `array_intersect_key($constraints, $source)`.
 * `ValidateFailedException::getErrors()` returns one message per failed field.
 * `beginValidate()` and `endValidate()` delimit internal validation sessions.
 *
 * Road-signs:
 * - built-in validation rules: Switon\Validating\Attribute
 * - typed input binding: InputBinder
 * - entity save validation: AbstractEntityManager
 * - custom rules: ConstraintInterface
 * - field errors: ValidateFailedException::getErrors()
 *
 * @see \Switon\Validating\Exception\ValidateFailedException::getErrors()
 * @see \Switon\Validating\Validator
 * @see \Switon\Validating\ValidatorInterface::beginValidate()
 * @see \Switon\Validating\ValidatorInterface::endValidate()
 * @see \Switon\Validating\Validation
 * @see \Switon\Validating\Validation::validate()
 * @see \Switon\Validating\ConstraintInterface
 * @see \Switon\Validating\Attribute\Required
 * @see \Switon\Validating\Attribute\Length
 * @see \Switon\Validating\Attribute\Range
 * @see \Switon\Validating\Attribute\Date
 * @see \Switon\Validating\Attribute\In
 * @see \Switon\Validating\Attribute\Email
 * @see \Switon\Validating\Attribute\ArrayOf Array element typing for typed-input binding
 * @see \Switon\Validating\Exception\ValidateFailedException
 * @see \Switon\Validating\Exception\ValidateFailedException::raiseForValidationFailed()
 * @see \Switon\Binding\InputBinder::bind() Main consumer: typed-input population + attribute-driven validation
 * @see \Switon\Orm\AbstractEntityManager Entity save validation
 */
#[AiEntry('validation', 'validator', 'rules', 'constraints')]
interface ValidatorInterface
{
    /**
     * Stop at the first failed rule per field and collect errors across fields.
     * Unconstrained fields pass through unchanged.
     *
     * Read normalized array values from the return value. Objects are updated in place,
     * so successful field updates survive a later validation failure.
     * An absent key starts as null and is added only if a rule supplies a non-null value.
     *
     * @param array<string, mixed>|object $source Source data
     * @param array<string, ConstraintInterface|list<ConstraintInterface>> $constraints Field constraints
     *
     * @return ($source is array ? array<string, mixed> : object)
     *
     * @throws \Switon\Validating\Exception\ValidateFailedException When validation fails for any field
     */
    public function validate(array|object $source, array $constraints): array|object;

    /**
     * Start a manual validation session for binding or persistence.
     * Call `endValidate()` after all fields to raise collected errors.
     *
     * @param array<string, mixed>|object $source
     */
    public function beginValidate(array|object $source): Validation;

    /**
     * Finish a manual validation session.
     *
     * @throws \Switon\Validating\Exception\ValidateFailedException If any field failed.
     */
    public function endValidate(Validation $validation): void;

    /**
     * Format validation error message.
     *
     * Intended for framework-internal use from the validation session/context layer.
     *
     * @param string $message Constraint FQCN (template key) or custom message template
     * @param array<string, mixed> $placeholders Placeholder values for message formatting
     *
     * @return string Formatted message
     */
    public function formatMessage(string $message, array $placeholders = []): string;
}
