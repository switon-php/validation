<?php

declare(strict_types=1);

namespace Switon\Validating\Attribute;

use Attribute;

/**
 * Declares array element type metadata for one property.
 *
 * InputBinder checks item counts and binds each element. Do not pass ArrayOf to ValidatorInterface::validate().
 *
 * @see \Switon\Binding\InputBinder
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
class ArrayOf
{
    /** @param string $type Element type (FQCN or scalar name) */
    public function __construct(
        public string $type,
        public ?int $minItems = null,
        public ?int $maxItems = null,
    ) {
    }
}
