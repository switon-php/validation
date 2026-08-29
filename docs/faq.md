# Validation FAQ {#validation-faq}

## Getting Started {#getting-started}

### What happens when validation fails? {#validation-fails}

`Switon\Validating\Exception\ValidateFailedException::getErrors()` returns one message per failed field. The exception reports status 400 and exposes the same map under `data['validator.errors']` in its JSON payload.

### Why is my original array unchanged? {#normalized-values}

Assign the result of `validate()`. An array result contains normalized values plus any untouched fields. Objects are updated in place.

### Which entrypoint should I use? {#entrypoint}

Use `validate()` for a complete rule map. Open a [manual session](README.md#validation-session) when you own iteration and write-back, as Binding and ORM do.

## Constraints {#constraints}

### Does `Date` enforce a strict calendar format? {#date-strictness}

No. `Date` parses numeric timestamps and strings through PHP's `strtotime()`, then formats the result for the declared target type. It also accepts relative dates and calendar overflow. Use `Regex` before `Date` when the input syntax needs to be restricted. A strict calendar-date rule is not included in this package.

### Why did an empty string pass `Required`? {#required}

`Required` rejects missing and null values. Use `NotEmpty` to reject `''` too. See the [presence table](README.md#rules) for zero, false and whitespace.

### How do I validate only the fields supplied in a PATCH? {#optional-typed}

Filter the rules by key. If the result will be persisted, also select the input keys you intend to accept.

```php
use Switon\Validating\Attribute as Rule;

$rules = [
    'age' => new Rule\Type('int'),
    'email' => [new Rule\Trim(), new Rule\Email()],
];
$changes = $validator->validate(
    array_intersect_key($input, $rules),
    array_intersect_key($rules, $input)
);
```

For `['age' => '18', 'extra' => true]` the result is `['age' => 18]`. An omitted age is skipped. An explicit `'age' => null` still fails. `Defaults(null)` cannot skip a later rule.

### Can one constraint both normalize and validate? {#normalize-and-validate}

Yes. `Type('int')` accepts signed decimal strings with leading zeros and rejects overflow. `Type('bool')` accepts booleans and strict tokens such as `'yes'` and `'off'`. `Type('bit')` produces integer 1 or 0. Apply `Type` before a strict membership rule when input arrives as text.

### How do enums and constant-backed lists work? {#enum-and-constants}

`EnumValue(Status::class)` preserves the supplied value. `Type(Status::class)` replaces it with the case. Both accept an existing case, a strictly matching backed value or a unit enum case name. For an integer-backed enum, the string `'1'` differs from `1`.

For a field named `status`, `ConstantValue(class: Order::class)` checks values of constants starting with `STATUS_`. Use `prefix: 'state'` to match `STATE_` instead.

### Why can `EqualTo` behave differently on an object? {#object-source}

`EqualTo` compares the current value with the other field in the session source. For array input, that source still has the original value. For an object, an earlier successful `Trim` has already changed the property. Normalize both inputs before validation if both forms must compare identically.

## Messages {#messages}

### How do I rename field names in messages? {#field-labels}

See [message labels](README.md#message-labels). For attributes inheriting the base constructor, the first positional argument is a label. Use `message:` for custom text.

### Why does `formatMessage('required')` return the word itself? {#literal-message}

Strings without a backslash are inline templates. Use the constraint class name for lookup, such as `Switon\Validating\Attribute\Required::class`. Exact lengths use `Length::class . '::exact'` in locale files.

### How do I inspect the available message options? {#discover-options}

See [configuration](README.md#configuration) for directory order, locale fallback and translation switches.

### Which built-in constraints are available? {#built-in-constraints}

The [rule table](README.md#built-in-constraints) groups them by task.

## Troubleshooting {#troubleshooting}

### Why is a missing field absent from the result? {#missing-output}

A missing field that remains null is omitted. Use a non-null `Defaults` value to add it.

### Why did typed binding require a field without `#[Required]`? {#auto-required}

Binding also checks whether a property can be initialized. A non-nullable property without a default needs a value.

### Can I validate nested arrays of input objects? {#nested-validation}

Use `#[ArrayOf(ItemInput::class, minItems: 1)]` on an array property with [Binding](https://github.com/switon-php/binding/blob/main/docs/README.md). A direct rule map does not traverse DTO attributes.

### What if no locale matches? {#other-exceptions}

If neither the requested locale nor its fallback has templates, lookup raises `LocaleTemplateNotFoundException`. Check the configured directories and filenames.
