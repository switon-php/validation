<?php

declare(strict_types=1);

namespace Switon\Validating;

use Switon\Core\Attribute\Autowired;
use Switon\Core\ClassName;
use Switon\Core\FilesystemInterface;
use Switon\Core\Json;
use Switon\Core\Lazy;
use Switon\Core\LocaleInterface;
use Switon\Core\TranslatorInterface;
use Switon\Validating\Exception\LocaleTemplateNotFoundException;
use Switon\Validating\Exception\ValidateFailedException;

use function in_array;
use function is_array;
use function pathinfo;
use function str_contains;
use function str_ends_with;
use function strtolower;
use function strtr;

/**
 * Default validator implementation with constraint execution and localized messages.
 *
 * Use when requests, typed inputs, or entities need field-level validation with consistent error formatting.
 *
 * @see \Switon\Core\TranslatorInterface Localized field labels (switon/i18n)
 * @see \Switon\Validating\ValidatorInterface
 * @see \Switon\Validating\Validation
 * @see \Switon\Validating\ConstraintInterface
 * @see \Switon\Validating\Exception\ValidateFailedException
 * @see \Switon\Validating\Exception\ConstraintViolationException
 * @see \Switon\Validating\Exception\LocaleTemplateNotFoundException
 */
class Validator implements ValidatorInterface
{
    /**
     * Locale provider for internationalization.
     *
     * @var LocaleInterface|Lazy Locale instance or lazy proxy
     */
    #[Autowired] protected LocaleInterface|Lazy $locale;
    #[Autowired] protected TranslatorInterface|Lazy $translator;

    /**
     * Filesystem interface for loading template files.
     *
     * @var FilesystemInterface Filesystem instance
     */
    #[Autowired] protected FilesystemInterface $filesystem;

    /**
     * Validation template directories in merge order.
     *
     * Later directories override earlier ones for the same locale keys.
     *
     * @var list<string>
     */
    #[Autowired] protected array $dirs = [];

    /**
     * Map of locale names to ordered template file paths.
     *
     * Structure: ['en' => ['/path/base/en.php', '/path/app/en.php']]
     *
     * @var array<string, list<string>>
     */
    protected array $files = [];

    /**
     * Cached validation message templates by locale.
     *
     * Structure: ['en' => [Required::class => 'Field is required', 'labels' => [...]], ...]
     *
     * @var array<string, array<string, mixed>> Cached templates
     */
    protected array $templates = [];

    /**
     * Locale code for message templates when the requested locale has no file.
     *
     * @var string Fallback locale code (default: 'en')
     */
    #[Autowired] protected string $fallback = 'en';

    /**
     * Whether explicit constraint labels should be treated as translation keys.
     */
    #[Autowired] protected bool $translateLabel = false;

    /**
     * Whether field labels should fall back to standard i18n translation keys.
     */
    #[Autowired] protected bool $translateField = true;

    /**
     * Index normalized locale filenames now and load their contents on first use.
     */
    public function __construct()
    {
        foreach ($this->getTemplateDirectories() as $dir) {
            foreach ($this->filesystem->glob($dir . '/*.php') as $file) {
                $locale = $this->normalizeLocale(pathinfo($file, PATHINFO_FILENAME));
                $this->files[$locale] ??= [];
                $this->files[$locale][] = $file;
            }
        }
    }

    /**
     * Return validation template directories in merge order.
     *
     * @return list<string>
     */
    protected function getTemplateDirectories(): array
    {
        $directories = [];

        foreach ($this->dirs as $dir) {
            if ($dir === '' || in_array($dir, $directories, true)) {
                continue;
            }

            $directories[] = $dir;
        }

        return $directories;
    }

    /**
     * Try the full locale, successively shorter prefixes, then the configured fallback.
     */
    protected function resolveLocaleFile(string $locale): ?string
    {
        $locale = $this->normalizeLocale($locale);

        // Step 1: Try exact locale match first
        if ($locale !== '' && isset($this->files[$locale])) {
            return $locale;
        }

        // Step 2: Progressively trim region/variant parts
        // Example: 'zh-Hans-CN' -> 'zh-hans' -> 'zh'
        $candidate = $locale;
        while (($pos = strrpos($candidate, '-')) !== false) {
            $candidate = substr($candidate, 0, $pos);
            if (isset($this->files[$candidate])) {
                return $candidate;
            }
        }

        // Step 3: Fallback to default locale
        // Ensures validation messages are always available
        $fallback = $this->normalizeLocale($this->fallback);
        if ($fallback !== '' && isset($this->files[$fallback])) {
            return $fallback;
        }

        // Step 4: No template file found
        // This should rarely happen in production
        return null;
    }

    /**
     * Normalizes a locale code for template lookup.
     *
     * Converts underscore separators to hyphens and lowercases the value so
     * common forms like <code>zh-CN</code> and <code>zh_CN</code> resolve to the
     * same template key.
     */
    protected function normalizeLocale(string $locale): string
    {
        return strtolower(str_replace('_', '-', trim($locale)));
    }

    /**
     * A backslash selects a template key. Other strings are inline messages.
     * Missing keys use the selected locale's default template.
     *
     * @throws LocaleTemplateNotFoundException When no requested or fallback locale is available.
     */
    protected function getTemplate(string $message): string
    {
        // If message is not a FQCN (no backslash), treat as custom message template
        // This allows constraints to provide inline messages like "The {field} is too short"
        if (!str_contains($message, '\\')) {
            return $message;
        }

        $templates = $this->getLocaleData();

        // Return specific template, then locale default, then the key itself
        $template = $templates[$message] ?? $templates['default'] ?? $message;

        return is_string($template) ? $template : $message;
    }

    /**
     * Return locale data for the current validation locale.
     *
     * @return array<string, mixed>
     */
    protected function getLocaleData(): array
    {
        $locale = $this->locale->get();
        $resolvedLocale = $this->resolveLocaleFile($locale);

        if ($resolvedLocale === null) {
            LocaleTemplateNotFoundException::raise('Validation template not found for locale "{locale}"', ['locale' => $locale]);
        }

        if (!isset($this->templates[$resolvedLocale])) {
            $this->templates[$resolvedLocale] = $this->loadTemplatesForLocale($resolvedLocale);
        }

        return $this->templates[$resolvedLocale];
    }

    /**
     * Load and merge all template files for one locale.
     *
     * @return array<string, mixed>
     */
    protected function loadTemplatesForLocale(string $locale): array
    {
        $merged = [];

        foreach ($this->files[$locale] ?? [] as $file) {
            $templates = require $file;
            if (!is_array($templates)) {
                continue;
            }

            $merged = $this->mergeTemplateData($merged, $templates);
        }

        return $merged;
    }

    /**
     * Merge validation template data recursively.
     *
     * Later template files override earlier ones. Nested label maps are merged by key.
     *
     * @param array<string, mixed> $base
     * @param array<string, mixed> $patch
     *
     * @return array<string, mixed>
     */
    protected function mergeTemplateData(array $base, array $patch): array
    {
        foreach ($patch as $key => $value) {
            if (isset($base[$key]) && is_array($base[$key]) && is_array($value)) {
                $base[$key] = $this->mergeTemplateData($base[$key], $value);
                continue;
            }

            $base[$key] = $value;
        }

        return $base;
    }

    /**
     * Return configured template-level field labels for the current locale.
     *
     * @return array<string, string>
     */
    protected function getTemplateLabels(): array
    {
        $labels = $this->getLocaleData()['labels'] ?? [];

        return is_array($labels) ? $labels : [];
    }

    /**
     * Resolve a display label for one field/path.
     *
     * Lookup order:
     * 1. Explicit constraint labels
     * 2. Template-level labels
     * 3. Standard i18n keys
     * 4. Raw field path
     *
     * @param string $field Field path or name
     * @param array<string, string> $labels Explicit label overrides
     * @param string|null $sourceClass Current source class
     */
    protected function resolveFieldLabel(string $field, array $labels = [], ?string $sourceClass = null): string
    {
        $classField = $this->buildClassFieldKey($sourceClass, $field);

        if ($classField !== null && isset($labels[$classField])) {
            return $this->normalizeExplicitLabel($labels[$classField]);
        }

        if (isset($labels[$field])) {
            return $this->normalizeExplicitLabel($labels[$field]);
        }

        $templateLabels = $this->getTemplateLabels();
        if ($classField !== null && isset($templateLabels[$classField])) {
            return $templateLabels[$classField];
        }

        if (isset($templateLabels[$field])) {
            return $templateLabels[$field];
        }

        if ($this->translateField) {
            if ($classField !== null && ($translated = $this->translateLabelKey('validation.labels.' . $classField)) !== null) {
                return $translated;
            }

            if (($translated = $this->translateLabelKey('validation.labels.' . $field)) !== null) {
                return $translated;
            }
        }

        return $field;
    }

    /**
     * Convert an explicit constraint label to its final display string.
     */
    protected function normalizeExplicitLabel(string $label): string
    {
        if (!$this->translateLabel) {
            return $label;
        }

        return $this->translator->has($label) ? $this->translator->translate($label) : $label;
    }

    /**
     * Translate one standard field-label key in quiet mode.
     */
    protected function translateLabelKey(string $key): ?string
    {
        if (!$this->translator->has($key)) {
            return null;
        }

        $translated = $this->translator->translate($key);
        return $translated === $key ? null : $translated;
    }

    /**
     * Build the short-class field key used by labels and i18n fallback.
     *
     * @param string|null $sourceClass
     */
    protected function buildClassFieldKey(?string $sourceClass, string $field): ?string
    {
        if ($sourceClass === null || $sourceClass === '') {
            return null;
        }

        return ClassName::short($sourceClass) . '::' . $field;
    }

    /**
     * Resolve special validation placeholders such as field references.
     *
     * @param array<string, string> $labels
     * @param string|null $sourceClass
     */
    protected function resolvePlaceholderValue(
        string  $key,
        mixed   $value,
        array   $labels = [],
        ?string $sourceClass = null
    ): mixed {
        if ($key === 'field' && is_string($value)) {
            return $this->resolveFieldLabel($value, $labels, $sourceClass);
        }

        if ($key === 'fields' && is_array($value)) {
            $resolved = [];
            foreach ($value as $field) {
                $resolved[] = is_string($field)
                    ? $this->resolveFieldLabel($field, $labels, $sourceClass)
                    : Json::stringify($field);
            }

            return implode(' + ', $resolved);
        }

        if (str_ends_with($key, 'Field') && is_string($value)) {
            return $this->resolveFieldLabel($value, $labels, $sourceClass);
        }

        return $value;
    }

    /**
     * Check the constrained fields on `$source`.
     *
     * Unconstrained fields pass through. Constrained fields are checked and may be
     * normalized in place on the returned value. Arrays are copied then overlaid;
     * objects are mutated and returned as the same instance.
     *
     * Missing constrained fields are not injected unless a constraint sets a value
     * (e.g. {@see \Switon\Validating\Attribute\Defaults}).
     *
     * @param array<string, mixed>|object $source Source data
     * @param array<string, ConstraintInterface|ConstraintInterface[]> $constraints Field constraints
     *
     * @return ($source is array ? array<string, mixed> : object)
     *
     * @throws ValidateFailedException When validation fails for any field
     */
    public function validate(array|object $source, array $constraints): array|object
    {
        $validation = $this->beginValidate($source);
        $result = $source;

        foreach ($constraints as $field => $fieldConstraints) {
            $validation->field = $field;
            $exists = $this->sourceHas($source, $field);
            $validation->value = $this->sourceGet($source, $field);

            foreach (is_array($fieldConstraints) ? $fieldConstraints : [$fieldConstraints] as $constraint) {
                if (!$validation->validate($constraint)) {
                    break;
                }
            }

            if (!$validation->hasError($field) && ($exists || $validation->value !== null)) {
                $this->sourceSet($result, $field, $validation->value);
            }
        }

        $this->endValidate($validation);

        return $result;
    }

    /**
     * @param array<string, mixed>|object $source
     */
    protected function sourceHas(array|object $source, string $field): bool
    {
        return is_array($source) ? array_key_exists($field, $source) : property_exists($source, $field);
    }

    /**
     * @param array<string, mixed>|object $source
     */
    protected function sourceGet(array|object $source, string $field): mixed
    {
        if (is_array($source)) {
            return $source[$field] ?? null;
        }

        return $source->$field ?? null;
    }

    /**
     * @param array<string, mixed>|object $source
     */
    protected function sourceSet(array|object &$source, string $field, mixed $value): void
    {
        if (is_array($source)) {
            $source[$field] = $value;

            return;
        }

        $source->$field = $value;
    }

    /**
     * Start a session. Set field and value before each rule chain, then copy back
     * successful values and call endValidate() once.
     *
     * @param array<string, mixed>|object $source
     */
    public function beginValidate(array|object $source): Validation
    {
        return new Validation($this, $source);
    }

    /**
     * @throws ValidateFailedException If any field in the session failed.
     */
    public function endValidate(Validation $validation): void
    {
        // Check if any validation errors occurred
        if (($errors = $validation->getErrors()) !== []) {
            // Throw exception with all collected errors
            // Exception contains field-to-message mapping
            ValidateFailedException::raiseForValidationFailed($errors);
        }
    }

    /**
     * Resolve field labels before substituting placeholders. For example,
     * formatMessage(\Switon\Validating\Attribute\Required::class, ['field' => 'email'])
     * looks up the localized template. The literal string 'required' stays unchanged.
     *
     * @param array<string, mixed> $placeholders
     */
    public function formatMessage(string $message, array $placeholders = []): string
    {
        // Get message template for this constraint
        $template = $this->getTemplate($message);

        /** @var array<string, string> $labels */
        $labels = is_array($placeholders['_labels'] ?? null) ? $placeholders['_labels'] : [];
        $sourceClass = is_string($placeholders['_sourceClass'] ?? null)
            ? $placeholders['_sourceClass']
            : null;
        unset($placeholders['_labels'], $placeholders['_sourceClass']);

        // Build replacement map for strtr()
        // Format: ['{key}' => 'value', ...]
        $replaces = [];
        foreach ($placeholders as $key => $value) {
            $value = $this->resolvePlaceholderValue($key, $value, $labels, $sourceClass);

            // Convert non-string values to JSON for display
            // This handles arrays, objects, numbers, etc.
            $replaces['{' . $key . '}'] = Json::text($value);
        }

        // Replace all placeholders in template
        return strtr($template, $replaces);
    }
}
