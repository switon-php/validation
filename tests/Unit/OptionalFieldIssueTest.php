<?php

declare(strict_types=1);

namespace Switon\Validating\Tests\Unit;

use Switon\Validating\Attribute\Defaults;
use Switon\Validating\Attribute\Range;
use Switon\Validating\Attribute\Type;
use Switon\Validating\Exception\ValidateFailedException;
use Switon\Validating\Tests\TestCase;

/** Direct validation checks every declared rule, including missing fields. */
#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class OptionalFieldIssueTest extends TestCase
{
    public function testMissingTypedFieldFailsValidation(): void
    {
        $this->expectException(ValidateFailedException::class);
        $this->validator->validate([], ['age' => new Type('int')]);
    }

    public function testDefaultsReplacementIsCheckedByLaterRules(): void
    {
        $this->expectException(ValidateFailedException::class);
        $this->validator->validate([], ['limit' => [new Defaults(0), new Range(1, 100)]]);
    }

    public function testMissingFieldWithDefaultNullAlsoFails(): void
    {
        $this->expectException(ValidateFailedException::class);
        $this->validator->validate([], ['age' => [new Defaults(null), new Type('int')]]);
    }

    public function testPartialUpdateChecksOnlySuppliedFieldsIncludingExplicitNull(): void
    {
        $rules = ['age' => new Type('int')];
        $validate = fn (array $input): array => $this->validator->validate($input, array_intersect_key($rules, $input));

        $this->assertSame([], $validate([]));
        $this->assertSame(['age' => 18], $validate(['age' => '18']));
        $this->expectException(ValidateFailedException::class);
        $validate(['age' => null]);
    }
}
