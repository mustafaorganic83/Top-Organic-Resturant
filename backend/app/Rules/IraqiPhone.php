<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IraqiPhone implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$this->isValidIraqiPhone($value)) {
            $fail(__('validation.iraqi_phone'));
        }
    }

    /**
     * Validate Iraqi phone number formats
     *
     * Supported formats:
     * - Mobile: 07XXXXXXXXX (11 digits)
     * - International mobile: +9647XXXXXXXXX or 9647XXXXXXXXX
     * - Baghdad landline: 01XXXXXXX (9 digits)
     * - Other landlines: 021XXXXXX, 031XXXXXX, etc.
     *
     * @param string $phone
     * @return bool
     */
    protected function isValidIraqiPhone(string $phone): bool
    {
        // Remove all non-digit characters except +
        $cleaned = preg_replace('/[^\d+]/', '', $phone);
        
        // Remove + and check digits only
        $digitsOnly = str_replace('+', '', $cleaned);

        // Mobile format: 07XXXXXXXXX (11 digits)
        if (preg_match('/^07\d{9}$/', $digitsOnly)) {
            return true;
        }

        // International mobile: +9647XXXXXXXXX or 9647XXXXXXXXX (14 digits total)
        if (preg_match('/^9647\d{10}$/', $digitsOnly)) {
            return true;
        }

        // Baghdad landline: 01XXXXXXX (9 digits)
        if (preg_match('/^01\d{7}$/', $digitsOnly)) {
            return true;
        }

        // Other landlines: 021XXXXXX, 031XXXXXX (8-9 digits)
        if (preg_match('/^0[2-9][0-9]{6,7}$/', $digitsOnly)) {
            return true;
        }

        return false;
    }
}
