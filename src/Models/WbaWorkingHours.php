<?php

namespace Asimnet\WbaFilament\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class WbaWorkingHours extends Model
{
    protected $table = 'wba_working_hours';

    protected $guarded = [];

    /**
     * Default schedule for all days (Sunday to Thursday for Arab region)
     */
    public const DEFAULT_SCHEDULE = [
        'sunday' => ['enabled' => true, 'start' => '08:00', 'end' => '17:00'],
        'monday' => ['enabled' => true, 'start' => '08:00', 'end' => '17:00'],
        'tuesday' => ['enabled' => true, 'start' => '08:00', 'end' => '17:00'],
        'wednesday' => ['enabled' => true, 'start' => '08:00', 'end' => '17:00'],
        'thursday' => ['enabled' => true, 'start' => '08:00', 'end' => '17:00'],
        'friday' => ['enabled' => false, 'start' => '08:00', 'end' => '17:00'],
        'saturday' => ['enabled' => false, 'start' => '08:00', 'end' => '17:00'],
    ];

    /**
     * Day names in order (Sunday first for Arab region)
     */
    public const DAY_ORDER = [
        'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday',
    ];

    /**
     * Default welcome menu cooldown hours
     */
    public const DEFAULT_COOLDOWN_HOURS = 4;

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'schedule' => 'array',
            'send_out_of_hours_message' => 'boolean',
            'skip_welcome_outside_hours' => 'boolean',
            'welcome_menu_cooldown_hours' => 'integer',
        ];
    }

    /**
     * Get the default/active working hours configuration
     */
    public static function getActive(): ?self
    {
        return self::where('is_enabled', true)
            ->orderBy('id')
            ->first();
    }

    /**
     * Check if currently within working hours
     */
    public function isWithinWorkingHours(?Carbon $time = null): bool
    {
        $time = $time ?? now();

        // Convert to configured timezone
        $time = $time->copy()->setTimezone($this->timezone ?? 'Asia/Riyadh');

        // Get the day of week (lowercase)
        $dayOfWeek = strtolower($time->format('l'));

        // Get schedule for this day
        $schedule = $this->schedule ?? self::DEFAULT_SCHEDULE;
        $daySchedule = $schedule[$dayOfWeek] ?? null;

        // If day is not in schedule or not enabled, not within working hours
        if (! $daySchedule || ! ($daySchedule['enabled'] ?? false)) {
            return false;
        }

        // Parse start and end times
        $startTime = $this->parseTime($daySchedule['start'] ?? '00:00', $time);
        $endTime = $this->parseTime($daySchedule['end'] ?? '23:59', $time);

        return $time->between($startTime, $endTime);
    }

    /**
     * Check if currently outside working hours
     */
    public function isOutsideWorkingHours(?Carbon $time = null): bool
    {
        return ! $this->isWithinWorkingHours($time);
    }

    /**
     * Get the next working hours start time
     */
    public function getNextWorkingHoursStart(?Carbon $from = null): ?Carbon
    {
        $from = $from ?? now();
        $from = $from->copy()->setTimezone($this->timezone ?? 'Asia/Riyadh');
        $schedule = $this->schedule ?? self::DEFAULT_SCHEDULE;

        // Check today and next 7 days
        for ($i = 0; $i <= 7; $i++) {
            $checkDate = $from->copy()->addDays($i);
            $dayOfWeek = strtolower($checkDate->format('l'));
            $daySchedule = $schedule[$dayOfWeek] ?? null;

            if (! $daySchedule || ! ($daySchedule['enabled'] ?? false)) {
                continue;
            }

            $startTime = $this->parseTime($daySchedule['start'] ?? '08:00', $checkDate);

            // If this is today and start time is in the future
            if ($i === 0 && $startTime->gt($from)) {
                return $startTime;
            }

            // If this is a future day
            if ($i > 0) {
                return $startTime;
            }
        }

        return null;
    }

    /**
     * Parse a time string to Carbon with the given date
     */
    protected function parseTime(string $time, Carbon $date): Carbon
    {
        [$hours, $minutes] = explode(':', $time);

        return $date->copy()
            ->setTime((int) $hours, (int) $minutes, 0);
    }

    /**
     * Get schedule with translated day names
     */
    public function getScheduleWithTranslations(): array
    {
        $schedule = $this->schedule ?? self::DEFAULT_SCHEDULE;
        $translated = [];

        foreach (self::DAY_ORDER as $day) {
            $translated[$day] = [
                'day' => $day,
                'label' => __("wba-filament::working_hours.days.{$day}"),
                'enabled' => $schedule[$day]['enabled'] ?? false,
                'start' => $schedule[$day]['start'] ?? '08:00',
                'end' => $schedule[$day]['end'] ?? '17:00',
            ];
        }

        return $translated;
    }

    /**
     * Check if welcome menu should be sent now
     */
    public function shouldSendWelcomeMenu(): bool
    {
        // If working hours check is disabled, always send
        if (! $this->is_enabled) {
            return true;
        }

        // If skip outside hours is disabled, always send
        if (! $this->skip_welcome_outside_hours) {
            return true;
        }

        return $this->isWithinWorkingHours();
    }

    /**
     * Get the out of hours message if applicable
     */
    public function getOutOfHoursMessage(): ?string
    {
        if (! $this->is_enabled || ! $this->send_out_of_hours_message) {
            return null;
        }

        if ($this->isOutsideWorkingHours()) {
            return $this->out_of_hours_message;
        }

        return null;
    }

    /**
     * Static helper to check if within working hours globally
     */
    public static function isCurrentlyWithinHours(): bool
    {
        $config = self::getActive();

        if (! $config || ! $config->is_enabled) {
            return true; // Default: always within hours if no config
        }

        return $config->isWithinWorkingHours();
    }

    /**
     * Static helper to check if welcome menu should be sent
     */
    public static function shouldSendWelcome(): bool
    {
        $config = self::getActive();

        if (! $config) {
            return true; // Default: send if no config
        }

        return $config->shouldSendWelcomeMenu();
    }

    /**
     * Static helper to get out of hours message if applicable
     */
    public static function getOutOfHoursMessageIfNeeded(): ?string
    {
        $config = self::getActive();

        if (! $config) {
            return null;
        }

        return $config->getOutOfHoursMessage();
    }

    /**
     * Static helper to get welcome menu cooldown hours
     */
    public static function getWelcomeMenuCooldownHours(): int
    {
        $config = self::getActive();

        if (! $config) {
            return self::DEFAULT_COOLDOWN_HOURS;
        }

        return $config->welcome_menu_cooldown_hours ?? self::DEFAULT_COOLDOWN_HOURS;
    }
}
