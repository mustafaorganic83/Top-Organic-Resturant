<?php

namespace App\Helpers;

use NumberFormatter;

class IraqiFormatters
{
    /**
     * Format currency for Iraqi context
     *
     * @param float $amount
     * @param string $currency 'IQD' or 'USD'
     * @param string $locale 'ar' or 'en'
     * @return string
     */
    public static function formatCurrency(float $amount, string $currency = 'IQD', string $locale = 'ar'): string
    {
        $localeCode = $locale === 'ar' ? 'ar_IQ' : 'en_US';
        
        if ($currency === 'IQD') {
            // IQD typically doesn't use decimals
            $formatter = new NumberFormatter($localeCode, NumberFormatter::CURRENCY);
            $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, 0);
            $formatted = $formatter->formatCurrency($amount, 'IQD');
            
            // Replace IQD with Arabic symbol if Arabic locale
            if ($locale === 'ar') {
                $formatted = str_replace('IQD', 'د.ع', $formatted);
            }
            
            return $formatted;
        } else {
            // USD with 2 decimals
            $formatter = new NumberFormatter($localeCode, NumberFormatter::CURRENCY);
            return $formatter->formatCurrency($amount, 'USD');
        }
    }

    /**
     * Format Iraqi phone number for display
     *
     * @param string $phone
     * @return string
     */
    public static function formatPhone(string $phone): string
    {
        $cleaned = preg_replace('/\D/', '', $phone);

        // Mobile: 07XX XXX XXXX
        if (preg_match('/^(07)(\d{2})(\d{3})(\d{4})$/', $cleaned, $matches)) {
            return sprintf('%s%s %s %s', $matches[1], $matches[2], $matches[3], $matches[4]);
        }

        // International mobile: +964 7XX XXX XXXX
        if (preg_match('/^(964)(7)(\d{2})(\d{3})(\d{4})$/', $cleaned, $matches)) {
            return sprintf('+%s %s%s %s %s', $matches[1], $matches[2], $matches[3], $matches[4], $matches[5]);
        }

        // Baghdad landline: 01 XXXX XXX
        if (preg_match('/^(01)(\d{4})(\d{3})$/', $cleaned, $matches)) {
            return sprintf('%s %s %s', $matches[1], $matches[2], $matches[3]);
        }

        // Other landlines: 0XX XXX XXX
        if (preg_match('/^(0\d{2})(\d{3})(\d+)$/', $cleaned, $matches)) {
            return sprintf('%s %s %s', $matches[1], $matches[2], $matches[3]);
        }

        return $phone;
    }

    /**
     * Format date for Iraqi context (dd/MM/yyyy)
     *
     * @param string|\DateTime $date
     * @param string $locale
     * @return string
     */
    public static function formatDate($date, string $locale = 'ar'): string
    {
        if (is_string($date)) {
            $date = new \DateTime($date);
        }

        $localeCode = $locale === 'ar' ? 'ar_IQ' : 'en_GB';
        $formatter = new \IntlDateFormatter(
            $localeCode,
            \IntlDateFormatter::SHORT,
            \IntlDateFormatter::NONE,
            'Asia/Baghdad'
        );
        
        $formatter->setPattern('dd/MM/yyyy');
        
        return $formatter->format($date);
    }

    /**
     * Format time for Iraqi context (24-hour format)
     *
     * @param string|\DateTime $time
     * @param string $locale
     * @return string
     */
    public static function formatTime($time, string $locale = 'ar'): string
    {
        if (is_string($time)) {
            $time = new \DateTime($time);
        }

        $localeCode = $locale === 'ar' ? 'ar_IQ' : 'en_GB';
        $formatter = new \IntlDateFormatter(
            $localeCode,
            \IntlDateFormatter::NONE,
            \IntlDateFormatter::SHORT,
            'Asia/Baghdad'
        );
        
        $formatter->setPattern('HH:mm');
        
        return $formatter->format($time);
    }

    /**
     * Format number for Iraqi context
     *
     * @param float $number
     * @param int $decimals
     * @param string $locale
     * @return string
     */
    public static function formatNumber(float $number, int $decimals = 0, string $locale = 'ar'): string
    {
        $localeCode = $locale === 'ar' ? 'ar_IQ' : 'en_US';
        $formatter = new NumberFormatter($localeCode, NumberFormatter::DECIMAL);
        $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, $decimals);
        
        return $formatter->format($number);
    }
}
