<?php

use App\Helpers\IraqiFormatters;

if (!function_exists('format_currency')) {
    /**
     * Format currency for Iraqi context
     *
     * @param float $amount
     * @param string $currency
     * @param string|null $locale
     * @return string
     */
    function format_currency(float $amount, string $currency = 'IQD', ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        return IraqiFormatters::formatCurrency($amount, $currency, $locale);
    }
}

if (!function_exists('format_iraqi_phone')) {
    /**
     * Format Iraqi phone number
     *
     * @param string $phone
     * @return string
     */
    function format_iraqi_phone(string $phone): string
    {
        return IraqiFormatters::formatPhone($phone);
    }
}

if (!function_exists('format_iraqi_date')) {
    /**
     * Format date for Iraqi context
     *
     * @param string|\DateTime $date
     * @param string|null $locale
     * @return string
     */
    function format_iraqi_date($date, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        return IraqiFormatters::formatDate($date, $locale);
    }
}

if (!function_exists('format_iraqi_time')) {
    /**
     * Format time for Iraqi context
     *
     * @param string|\DateTime $time
     * @param string|null $locale
     * @return string
     */
    function format_iraqi_time($time, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        return IraqiFormatters::formatTime($time, $locale);
    }
}

if (!function_exists('format_number')) {
    /**
     * Format number for Iraqi context
     *
     * @param float $number
     * @param int $decimals
     * @param string|null $locale
     * @return string
     */
    function format_number(float $number, int $decimals = 0, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        return IraqiFormatters::formatNumber($number, $decimals, $locale);
    }
}

if (!function_exists('is_weekend')) {
    /**
     * Check if a given date is a weekend day (Friday in Iraq)
     *
     * @param string|\DateTime|null $date
     * @return bool
     */
    function is_weekend($date = null): bool
    {
        $date = $date ? (is_string($date) ? new DateTime($date) : $date) : new DateTime();
        $weekendDays = config('iraqi.working_week.weekend_days', ['friday']);
        $dayName = strtolower($date->format('l'));
        
        return in_array($dayName, $weekendDays);
    }
}

if (!function_exists('is_working_day')) {
    /**
     * Check if a given date is a working day
     *
     * @param string|\DateTime|null $date
     * @return bool
     */
    function is_working_day($date = null): bool
    {
        return !is_weekend($date);
    }
}

if (!function_exists('convert_currency')) {
    /**
     * Convert between IQD and USD
     *
     * @param float $amount
     * @param string $from
     * @param string $to
     * @return float
     */
    function convert_currency(float $amount, string $from, string $to): float
    {
        if ($from === $to) {
            return $amount;
        }

        $exchangeRate = config('iraqi.currency.exchange_rate', 1310);

        if ($from === 'USD' && $to === 'IQD') {
            return $amount * $exchangeRate;
        }

        if ($from === 'IQD' && $to === 'USD') {
            return $amount / $exchangeRate;
        }

        return $amount;
    }
}

if (!function_exists('get_iraqi_cities')) {
    /**
     * Get list of Iraqi cities
     *
     * @param string|null $locale
     * @return array
     */
    function get_iraqi_cities(?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();
        return config("iraqi.cities.{$locale}", []);
    }
}
