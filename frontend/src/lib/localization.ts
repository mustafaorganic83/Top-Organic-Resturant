/**
 * Iraqi Localization Utilities
 * Handles Iraqi-specific formatting for currency, dates, numbers, and phone numbers
 */

export type Currency = 'IQD' | 'USD';
export type Locale = 'ar' | 'en';

// Iraqi Dinar configuration
export const IQD_CONFIG = {
  code: 'IQD',
  symbol: 'د.ع',
  symbolEn: 'IQD',
  decimals: 0, // IQD typically doesn't use decimals
  thousandsSeparator: ',',
  decimalSeparator: '.',
};

// USD configuration for Iraq
export const USD_CONFIG = {
  code: 'USD',
  symbol: '$',
  symbolEn: 'USD',
  decimals: 2,
  thousandsSeparator: ',',
  decimalSeparator: '.',
};

/**
 * Format currency for Iraqi context
 * @param amount - The amount to format
 * @param currency - Currency code (IQD or USD)
 * @param locale - Locale (ar or en)
 * @returns Formatted currency string
 */
export function formatCurrency(
  amount: number,
  currency: Currency = 'IQD',
  locale: Locale = 'ar'
): string {
  const config = currency === 'IQD' ? IQD_CONFIG : USD_CONFIG;
  
  // Format the number with appropriate decimals
  const formatted = amount.toLocaleString(locale === 'ar' ? 'ar-IQ' : 'en-US', {
    minimumFractionDigits: config.decimals,
    maximumFractionDigits: config.decimals,
  });

  // Return with appropriate symbol based on locale
  if (locale === 'ar') {
    return `${formatted} ${config.symbol}`;
  } else {
    return `${config.symbolEn} ${formatted}`;
  }
}

/**
 * Format Iraqi phone number
 * Supports formats:
 * - 07XXXXXXXXX (mobile)
 * - +9647XXXXXXXXX (international mobile)
 * - 01XXXXXXX (Baghdad landline)
 * - 021XXXXXX (Basra landline)
 * @param phone - Phone number to format
 * @returns Formatted phone number or original if invalid
 */
export function formatIraqiPhone(phone: string): string {
  // Remove all non-digit characters
  const cleaned = phone.replace(/\D/g, '');

  // Mobile format: 07XXXXXXXXX
  if (cleaned.startsWith('07') && cleaned.length === 11) {
    return cleaned.replace(/(\d{4})(\d{3})(\d{4})/, '$1 $2 $3');
  }

  // International mobile: +9647XXXXXXXXX or 9647XXXXXXXXX
  if (cleaned.startsWith('9647') && cleaned.length === 14) {
    return cleaned.replace(/(\d{4})(\d{4})(\d{3})(\d{4})/, '+$1 $2 $3 $4');
  }

  // Baghdad landline: 01XXXXXXX
  if (cleaned.startsWith('01') && cleaned.length === 9) {
    return cleaned.replace(/(\d{2})(\d{4})(\d{3})/, '$1 $2 $3');
  }

  // Other landlines (e.g., Basra 021)
  if ((cleaned.startsWith('02') || cleaned.startsWith('03')) && cleaned.length >= 8) {
    return cleaned.replace(/(\d{3})(\d{3})(\d+)/, '$1 $2 $3');
  }

  // Return original if doesn't match known formats
  return phone;
}

/**
 * Validate Iraqi phone number
 * @param phone - Phone number to validate
 * @returns true if valid Iraqi phone number
 */
export function validateIraqiPhone(phone: string): boolean {
  const cleaned = phone.replace(/\D/g, '');

  // Mobile: 07XXXXXXXXX (11 digits)
  if (cleaned.startsWith('07') && cleaned.length === 11) {
    return true;
  }

  // International mobile: 9647XXXXXXXXX (14 digits)
  if (cleaned.startsWith('9647') && cleaned.length === 14) {
    return true;
  }

  // Landlines: typically 8-9 digits starting with 01, 02, 03
  if ((cleaned.startsWith('01') || cleaned.startsWith('02') || cleaned.startsWith('03')) 
      && cleaned.length >= 8 && cleaned.length <= 9) {
    return true;
  }

  return false;
}

/**
 * Format date for Iraqi context (dd/MM/yyyy)
 * @param date - Date to format
 * @param locale - Locale (ar or en)
 * @returns Formatted date string
 */
export function formatIraqiDate(date: Date | string, locale: Locale = 'ar'): string {
  const d = typeof date === 'string' ? new Date(date) : date;
  
  if (locale === 'ar') {
    return d.toLocaleDateString('ar-IQ', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
    });
  } else {
    return d.toLocaleDateString('en-GB', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
    });
  }
}

/**
 * Format time for Iraqi context (24-hour format)
 * @param date - Date/time to format
 * @param locale - Locale (ar or en)
 * @returns Formatted time string
 */
export function formatIraqiTime(date: Date | string, locale: Locale = 'ar'): string {
  const d = typeof date === 'string' ? new Date(date) : date;
  
  return d.toLocaleTimeString(locale === 'ar' ? 'ar-IQ' : 'en-GB', {
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
  });
}
