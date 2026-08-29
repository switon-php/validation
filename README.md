# Switon Validation Package

[![CI](https://img.shields.io/github/actions/workflow/status/switon-php/validation/ci.yml?branch=main&label=CI)](https://github.com/switon-php/validation/actions/workflows/ci.yml) [![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4)](https://www.php.net/)

A form submits `"  ADA@EXAMPLE.COM "` and `"18"`. Switon Validation can trim and check the address, lowercase it and convert the age to an integer in one pass. Each rule sees the value left by the previous one.

## Installation

```bash
composer require switon/validation
```

## Quick Start

Inject `Switon\Validating\ValidatorInterface` as `$validator`.

```php
use Switon\Validating\Attribute as Rule;

$result = $validator->validate(
    ['email' => '  ADA@EXAMPLE.COM ', 'age' => '18'],
    [
        'email' => [new Rule\Trim(), new Rule\Email()],
        'age' => [new Rule\Type('int'), new Rule\Min(18)],
    ]
);
// ['email' => 'ada@example.com', 'age' => 18]
```

A failure stops only that field. Catch `ValidateFailedException` and read `getErrors()` to show all failing fields at once. Labels can change with the locale while the field keys stay stable.

Unconstrained input passes through. For a partial update, [choose which keys to accept and which rules to run](docs/faq.md#optional-typed).

[Rule guide](docs/README.md#built-in-constraints) · [FAQ](docs/faq.md) · [Design](docs/design.md)

## License

MIT.
