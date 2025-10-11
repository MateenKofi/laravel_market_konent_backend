<?php

namespace App\Enums;

class DaysOfWeek
{
    public const SUNDAY = 0;
    public const MONDAY = 1;
    public const TUESDAY = 2;
    public const WEDNESDAY = 3;
    public const THURSDAY = 4;
    public const FRIDAY = 5;
    public const SATURDAY = 6;

    /**
     * Get all days as an associative array
     */
    public static function all(): array
    {
        return [
            'Sunday' => self::SUNDAY,
            'Monday' => self::MONDAY,
            'Tuesday' => self::TUESDAY,
            'Wednesday' => self::WEDNESDAY,
            'Thursday' => self::THURSDAY,
            'Friday' => self::FRIDAY,
            'Saturday' => self::SATURDAY,
        ];
    }

    /**
     * Get all days as a reversed associative array (value => name)
     */
    public static function reversed(): array
    {
        return [
            self::SUNDAY => 'Sunday',
            self::MONDAY => 'Monday',
            self::TUESDAY => 'Tuesday',
            self::WEDNESDAY => 'Wednesday',
            self::THURSDAY => 'Thursday',
            self::FRIDAY => 'Friday',
            self::SATURDAY => 'Saturday',
        ];
    }

    /**
     * Get the name for a given value
     */
    public static function getName(int $value): ?string
    {
        return self::reversed()[$value] ?? null;
    }

    /**
     * Get all day names
     */
    public static function names(): array
    {
        return array_keys(self::all());
    }

    /**
     * Get all day values
     */
    public static function values(): array
    {
        return array_values(self::all());
    }

    /**
     * Check if a day value is valid
     */
    public static function isValid(int $value): bool
    {
        return in_array($value, self::values(), true);
    }

    /**
     * Get weekday names only (Monday to Friday)
     */
    public static function weekdays(): array
    {
        return [
            'Monday' => self::MONDAY,
            'Tuesday' => self::TUESDAY,
            'Wednesday' => self::WEDNESDAY,
            'Thursday' => self::THURSDAY,
            'Friday' => self::FRIDAY,
        ];
    }

    /**
     * Get weekend days only (Saturday and Sunday)
     */
    public static function weekends(): array
    {
        return [
            'Sunday' => self::SUNDAY,
            'Saturday' => self::SATURDAY,
        ];
    }
}
