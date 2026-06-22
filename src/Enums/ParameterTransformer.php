<?php

namespace Asimnet\WbaFilament\Enums;

use Carbon\Carbon;
use Filament\Support\Contracts\HasLabel;

/**
 * Built-in parameter transformers for WBA template values.
 *
 * These transformers can be used with the WbaParameter attribute to
 * automatically format values before sending to WhatsApp templates.
 */
enum ParameterTransformer: string implements HasLabel
{
    case Date = 'date';
    case DateTime = 'datetime';
    case Time = 'time';
    case HijriDate = 'hijriDate';
    case HijriDateTime = 'hijriDateTime';
    case Currency = 'currency';
    case Phone = 'phone';
    case Number = 'number';
    case Uppercase = 'uppercase';
    case Lowercase = 'lowercase';

    /**
     * Get the label for this transformer (HasLabel interface).
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Date => __('wba-filament::templates.transformers.date'),
            self::DateTime => __('wba-filament::templates.transformers.datetime'),
            self::Time => __('wba-filament::templates.transformers.time'),
            self::HijriDate => __('wba-filament::templates.transformers.hijri_date'),
            self::HijriDateTime => __('wba-filament::templates.transformers.hijri_datetime'),
            self::Currency => __('wba-filament::templates.transformers.currency'),
            self::Phone => __('wba-filament::templates.transformers.phone'),
            self::Number => __('wba-filament::templates.transformers.number'),
            self::Uppercase => __('wba-filament::templates.transformers.uppercase'),
            self::Lowercase => __('wba-filament::templates.transformers.lowercase'),
        };
    }

    /**
     * Get options array for Filament Select component.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])
            ->toArray();
    }

    /**
     * Transform a value using this transformer.
     *
     * @param  mixed  $value  The value to transform
     * @param  array  $options  Transformer options
     */
    public function transform(mixed $value, array $options = []): string
    {
        if ($value === null) {
            return $options['default'] ?? '';
        }

        return match ($this) {
            self::Date => $this->transformDate($value, $options),
            self::DateTime => $this->transformDateTime($value, $options),
            self::Time => $this->transformTime($value, $options),
            self::HijriDate => $this->transformHijriDate($value, $options),
            self::HijriDateTime => $this->transformHijriDateTime($value, $options),
            self::Currency => $this->transformCurrency($value, $options),
            self::Phone => $this->transformPhone($value, $options),
            self::Number => $this->transformNumber($value, $options),
            self::Uppercase => mb_strtoupper((string) $value),
            self::Lowercase => mb_strtolower((string) $value),
        };
    }

    /**
     * Format a date value.
     */
    protected function transformDate(mixed $value, array $options): string
    {
        $date = $value instanceof Carbon ? $value : Carbon::parse($value);
        $format = $options['format'] ?? 'Y/m/d';
        $timezone = $options['timezone'] ?? config('app.timezone', 'Asia/Riyadh');

        return $date->timezone($timezone)->format($format);
    }

    /**
     * Format a datetime value.
     */
    protected function transformDateTime(mixed $value, array $options): string
    {
        $date = $value instanceof Carbon ? $value : Carbon::parse($value);
        $format = $options['format'] ?? 'Y/m/d H:i';
        $timezone = $options['timezone'] ?? config('app.timezone', 'Asia/Riyadh');

        return $date->timezone($timezone)->format($format);
    }

    /**
     * Format a time value with Arabic AM/PM.
     */
    protected function transformTime(mixed $value, array $options): string
    {
        $date = $value instanceof Carbon ? $value : Carbon::parse($value);
        $timezone = $options['timezone'] ?? config('app.timezone', 'Asia/Riyadh');
        $date = $date->timezone($timezone);

        $format = $options['format'] ?? 'g:i';
        $time = $date->format($format);

        $useArabicPeriod = $options['arabic_period'] ?? true;
        if ($useArabicPeriod) {
            $period = $date->hour >= 12 ? 'مساءً' : 'صباحاً';

            return "{$time} {$period}";
        }

        return $date->format($format.' A');
    }

    /**
     * Format a date as Hijri using Umm al-Qura calendar.
     */
    protected function transformHijriDate(mixed $value, array $options): string
    {
        $date = $value instanceof Carbon ? $value : Carbon::parse($value);
        $format = $options['format'] ?? 'j/n/Y';
        $suffix = $options['suffix'] ?? ' هـ';

        // Try Alkoumi/LaravelHijriDate (Umm al-Qura calendar - most accurate)
        if (class_exists(\Alkoumi\LaravelHijriDate\Hijri::class)) {
            return \Alkoumi\LaravelHijriDate\Hijri::Date($format, $date).$suffix;
        }

        // Fallback to GeniusTS/HijriDate
        if (class_exists(\GeniusTS\HijriDate\Hijri::class)) {
            $hijri = \GeniusTS\HijriDate\Hijri::convertToHijri($date);

            return $hijri->format($format).$suffix;
        }

        // Final fallback - return Gregorian with different suffix
        return $date->format($format).' م';
    }

    /**
     * Format a datetime as Hijri with Arabic time.
     */
    protected function transformHijriDateTime(mixed $value, array $options): string
    {
        $date = $value instanceof Carbon ? $value : Carbon::parse($value);
        $timezone = $options['timezone'] ?? config('app.timezone', 'Asia/Riyadh');
        $date = $date->timezone($timezone);

        $hijriDate = $this->transformHijriDate($date, $options);
        $time = $date->format($options['time_format'] ?? 'g:i');
        $period = $date->hour >= 12 ? 'مساءً' : 'صباحاً';

        return "{$hijriDate} {$time} {$period}";
    }

    /**
     * Format a currency value with symbol.
     */
    protected function transformCurrency(mixed $value, array $options): string
    {
        $currency = $options['currency'] ?? 'SAR';
        $decimals = $options['decimals'] ?? 2;

        $formatted = number_format((float) $value, $decimals, '.', ',');

        $symbols = [
            'SAR' => 'ر.س',
            'USD' => '$',
            'AED' => 'د.إ',
            'EGP' => 'ج.م',
            'KWD' => 'د.ك',
            'QAR' => 'ر.ق',
            'BHD' => 'د.ب',
            'OMR' => 'ر.ع',
            'JOD' => 'د.أ',
        ];

        $symbol = $symbols[$currency] ?? $currency;

        $position = $options['symbol_position'] ?? 'after';
        if ($position === 'before') {
            return "{$symbol} {$formatted}";
        }

        return "{$formatted} {$symbol}";
    }

    /**
     * Format a phone number.
     */
    protected function transformPhone(mixed $value, array $options): string
    {
        $phone = preg_replace('/[^0-9+]/', '', (string) $value);
        $format = $options['format'] ?? 'international';
        $countryCode = $options['country_code'] ?? '966';

        // Remove leading + if present
        $phone = ltrim($phone, '+');

        if ($format === 'local') {
            // Convert international to local (966501234567 -> 0501234567)
            if (str_starts_with($phone, $countryCode)) {
                return '0'.substr($phone, strlen($countryCode));
            }

            return $phone;
        }

        if ($format === 'international') {
            // Convert local to international (0501234567 -> 966501234567)
            if (str_starts_with($phone, '0')) {
                return $countryCode.substr($phone, 1);
            }

            // Already international
            return $phone;
        }

        if ($format === 'display') {
            // Format for display: +966 50 123 4567
            if (str_starts_with($phone, '0')) {
                $phone = $countryCode.substr($phone, 1);
            }

            return '+'.substr($phone, 0, 3).' '.substr($phone, 3, 2).' '.substr($phone, 5, 3).' '.substr($phone, 8);
        }

        return $phone;
    }

    /**
     * Format a number with optional Arabic numerals.
     */
    protected function transformNumber(mixed $value, array $options): string
    {
        $decimals = $options['decimals'] ?? 0;
        $useArabicNumerals = $options['arabic_numerals'] ?? false;

        $formatted = number_format((float) $value, $decimals, '.', ',');

        if ($useArabicNumerals) {
            $arabicNumerals = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
            $formatted = str_replace(
                ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
                $arabicNumerals,
                $formatted
            );
        }

        return $formatted;
    }

    /**
     * Get transformer instance by name.
     */
    public static function fromName(string $name): ?self
    {
        return self::tryFrom($name);
    }

    /**
     * Get all available transformer names.
     *
     * @return array<string>
     */
    public static function getAvailableNames(): array
    {
        return array_column(self::cases(), 'value');
    }
}
