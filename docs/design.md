# Design Rationale {#design-rationale}

## Core Problem {#core-problem}

A form can submit `'18'` while an entity already holds `18`. A strict membership check distinguishes those values. If conversion happens elsewhere, a reader cannot tell which value a rule will see.

## Why One Validator {#why-one-validator}

The validator owns the error map and formatting. Binding chooses which input to collect. ORM chooses which entity fields changed. Both can use a `Validation` session without copying every field into a new payload.

## Why Constraints Can Normalize {#constraints-normalize}

A chain such as `[new Type('int'), new In([18, 21])]` declares exactly when conversion happens. Reversing the rules rejects `'18'` before conversion. The first failure stops that field so later rules never work on a value an earlier rule rejected. Other fields continue, giving the caller a single set of corrections.

## Who chooses the default? {#trusted-defaults}

A PHP property default expresses an application decision. A rule describes what the application accepts from callers. [Binding](https://github.com/switon-php/binding/blob/main/docs/README.md#trusted-defaults) can therefore keep a default of zero even when `#[Range(1, 100)]` excludes a submitted zero.

In a direct `validate()` call, `[new Defaults(0), new Range(1, 100)]` has a different meaning. The first rule supplies zero and the second checks it. A missing value fails this chain. Choose a default inside the range when the replacement must satisfy the same rules as submitted data.

## Why Message Keys Use Real Symbols {#keys-real-symbols}

The default key is the constraint class name. Two libraries can both supply a rule named `Status` without sharing a message key. An inline template can override one use without changing the catalog.

## Why Labels Stay Separate From Error Keys {#separate-error-keys}

A UI can always associate the key `email` with the same input even when the message displays a translated label. A related field such as `otherField` goes through the same label lookup.

## Deliberate Boundary {#deliberate-boundary}

Validation preserves unconstrained fields. This lets one component check its part of a shared payload. A caller preparing a database update must choose which keys to persist. An object is updated progressively, so validate an array first if a failed check must leave the original object untouched.

## See also {#see-also}

- [Rule order and presence](README.md#rules)
- [Partial updates](faq.md#optional-typed)
