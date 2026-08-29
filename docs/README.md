# Validation Package {#validation-package}

Use `Switon\Validating\ValidatorInterface::validate()` when you already have an array or object and a map of rules. Use [Binding](https://github.com/switon-php/binding/blob/main/docs/README.md) when a typed input class or method signature describes the data to collect.

## Installation {#installation}

Use PHP 8.3+. Character length rules call `mb_strlen()` and need mbstring.

```bash
composer require switon/validation
```

Validation depends on [I18n](https://github.com/switon-php/i18n/blob/main/docs/README.md) for the current locale and translated labels. A Switon app loads its provider automatically, so `LocaleInterface` and `TranslatorInterface` are available without extra configuration.

## Quick Start {#quick-start}

With `ValidatorInterface` injected as `$validator`, pass one rule or an ordered list per field.

```php
use Switon\Validating\Attribute as Rule;
use Switon\Validating\Exception\ValidateFailedException;

$rules = [
    'name' => [new Rule\Required(), new Rule\Trim(), new Rule\NotEmpty()],
    'email' => [new Rule\Trim(), new Rule\Email()],
    'age' => [new Rule\Defaults(18), new Rule\Type('int'), new Rule\Min(18)],
];

try {
    $user = $validator->validate($input, $rules);
} catch (ValidateFailedException $e) {
    $errors = $e->getErrors();
}
```

If `name` contains only spaces, `Trim` produces `''` and `NotEmpty` rejects it. An invalid email appears in the same error map. When the check succeeds, use `$user` for the normalized values.

## Core Concepts {#core-concepts}

### Entrypoints {#entrypoints}

`validate()` visits the constraint map in declaration order. It preserves unconstrained fields. It returns a new array or updates the same object's writable public properties. Successful object changes remain visible even if another field fails.

Each missing field starts as `null`. It stays absent from an array unless a rule supplies a non-null value. An existing key with `null` is preserved if its rules accept it. See [partial updates](faq.md#optional-typed).

### Rules {#rules}

| Input | `Required` | `NotEmpty` | `Defaults(18)` |
| --- | --- | --- | --- |
| Missing or `null` | Fails | Fails | `18` |
| `''` | Passes | Fails | `18` |
| `'  '` | Passes | Passes | Unchanged |
| `0`, `false` or `[]` | Passes | Passes | Unchanged |

Use `Trim` before `NotEmpty` for nonblank text. Put `Defaults` before type checks when an empty string should take the default. A failing rule stops the chain for that field.

A `Defaults` replacement still passes through later rules. For a typed input whose PHP default may fall outside the accepted range, see [who chooses the default](design.md#trusted-defaults).

### Validation Session {#validation-session}

Framework callers can use `beginValidate($source)`, set `field` and `value`, then call `$validation->validate($rule)`. Copy back the successful `value` yourself. Finish with `endValidate($validation)` to raise the collected errors.

For a custom rule, extend `Switon\Validating\AbstractConstraint` and implement `validate(Validation $validation): bool`. Update `$validation->value` to normalize it. Return `false` for the default message or `return $validation->addError('Invalid {field}.');` for an inline error.

### Built-In Constraints {#built-in-constraints}

All names below live in `Switon\Validating\Attribute`.

To inspect the exact rules installed in an application, run `bash bin/console class:list 'Switon\Validating\Attribute\*'`. Start from `bash bin/console tool:entry validation` for the validation contract, then use the namespace listing when a task needs a specific rule.

| Need | Rules and behavior |
| --- | --- |
| Presence and defaults | `Required`, `NotEmpty` and `Defaults` follow the table above. |
| Conversion | `Type` accepts `int`, `float`, `string`, `bool`, `bit`, `array`, `object`, `iterable`, `mixed` or an enum class. `string` requires a string. |
| Numeric limits | `Min`, `Max` and `Range` include the bounds and accept numeric strings. `Decimal(5, 2)` allows up to three integer digits and two fractional digits. |
| Character count | `Length(4)` means exactly four characters. `Length(4, 8)` includes both ends. Use `MinLength` or `MaxLength` for one bound. |
| Text normalization | `Trim` removes edge characters. `Lowercase` and `Uppercase` convert ASCII letters unless `sanitize: false` requests a check only. |
| Text shape | `Alpha`, `Alnum`, `Digit`, `Xdigit`, `StartsWith`, `EndsWith` and `Regex`. `Account` requires a lowercase ASCII letter followed by at least two lowercase letters, digits or underscores. |
| Formats | `Email` lowercases the whole valid address. `Ip`, `Url`, `Uuid` and `Mobile` check format. `Mobile` expects 11 digits starting with 13 through 19. |
| Membership | `In` and `NotIn` compare strictly. `EnumValue` checks membership, `Type` can produce an enum case, and `ConstantValue` checks prefixed class constants. |
| Related fields | `EqualTo` compares strictly against another field in the session source. See [object and array behavior](faq.md#object-source). |
| Dates | `Date` accepts numeric timestamps or strings parsed by `strtotime()`, including relative dates and calendar overflow. Output conversion depends on the target type. Use `Regex` before `Date` when the input syntax must be restricted. `Date` alone does not reject calendar overflow normalized by `strtotime()`. |

`ArrayOf` is property metadata for `InputBinder`. It describes element types and optional item limits. It cannot be passed as a rule to `validate()`.

### Message Labels {#message-labels}

`new Rule\Required(label: 'Email address')` changes the displayed field name. The error key stays `email`. For a related field, use `new Rule\EqualTo('password', labels: ['password' => 'Password'])`.

Labels resolve in order from explicit labels, locale templates, translation keys and finally the raw field name. Each lookup prefers `ShortClass::field` over `field` when a source class is available.

## Configuration {#configuration}

The service provider registers the bundled English and Simplified Chinese templates. Add your directory after the bundled one to override individual entries for the same locale.

```yaml
Switon\Validating\ValidatorInterface:
  dirs:
    - '@switon.validator.resources'
    - '/app/validation'
  fallback: en
  translateField: true
  translateLabel: false
```

### Option Discovery {#option-discovery}

`translateField` enables lookup of `validation.labels.field` keys. `translateLabel` lets explicit labels act as translation keys. The validator uses the configured filesystem, locale and translator services.

## Keep in Mind {#keep-in-mind}

Locale filenames and requested locales use the same normalization. `zh_CN` and `zh-cn` match. Lookup tries the full locale, successively shorter prefixes and then `fallback`. Once a locale is selected, missing message keys use its `default` entry, and the key itself when `default` is absent. Supply `default` when introducing a new locale.

## Next {#next}

- [Common input and message issues](faq.md#validation-faq)
- [Why rules share a mutable field value](design.md#constraints-normalize)
