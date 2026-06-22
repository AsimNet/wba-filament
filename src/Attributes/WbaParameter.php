<?php

namespace Asimnet\WbaFilament\Attributes;

use Attribute;

/**
 * Maps a model property or method to a WBA template parameter.
 *
 * This attribute can be applied to model properties or methods to automatically
 * extract values and map them to WhatsApp template parameters.
 *
 * Usage examples:
 *
 * // Named parameter - maps to {{name}} in template
 * #[WbaParameter('name')]
 * public string $full_name;
 *
 * // Positional parameter - maps to {{1}}, {{2}}, etc.
 * #[WbaParameter(position: 1)]
 * protected string $recipient_name;
 *
 * // With transformer - auto-converts value
 * #[WbaParameter(position: 2, transformer: 'hijriDate')]
 * protected Carbon $event_date;
 *
 * // With transformer options
 * #[WbaParameter('amount', transformer: 'currency', options: ['currency' => 'SAR'])]
 * public float $total_amount;
 *
 * // On a method - extracts return value
 * #[WbaParameter(position: 1)]
 * public function getGreetingWithName(): string
 * {
 *     return $this->user->greeting . ' ' . $this->user->name;
 * }
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
class WbaParameter
{
    /**
     * Create a new WbaParameter attribute instance.
     *
     * @param  string|null  $name  Named parameter key (e.g., 'name' for {{name}})
     * @param  int|null  $position  Position for positional templates (e.g., 1 for {{1}})
     * @param  string|null  $transformer  Built-in transformer name or fully qualified class name
     * @param  array  $options  Additional options for the transformer
     * @param  string|null  $default  Default value if property/method returns null
     * @param  string|null  $label  Human-readable label for the parameter (e.g., "الاسم الكامل")
     */
    public function __construct(
        public ?string $name = null,
        public ?int $position = null,
        public ?string $transformer = null,
        public array $options = [],
        public ?string $default = null,
        public ?string $label = null,
    ) {}

    /**
     * Get the parameter key (name or position).
     *
     * For positional parameters, returns the position (1, 2, 3...).
     * For named parameters, returns the name string.
     */
    public function getKey(): string|int
    {
        return $this->name ?? $this->position ?? 0;
    }

    /**
     * Check if this is a positional parameter.
     *
     * Positional parameters use {{1}}, {{2}} format in templates.
     */
    public function isPositional(): bool
    {
        return $this->position !== null && $this->name === null;
    }

    /**
     * Check if this parameter has a transformer.
     */
    public function hasTransformer(): bool
    {
        return $this->transformer !== null;
    }

    /**
     * Get transformer option value.
     *
     * @param  string  $key  Option key
     * @param  mixed  $default  Default value if option is not set
     */
    public function getOption(string $key, mixed $default = null): mixed
    {
        return $this->options[$key] ?? $default;
    }
}
