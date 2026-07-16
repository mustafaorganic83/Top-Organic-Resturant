<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Iraqi-Specific Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Iraqi business practices, formats, and regulations
    |
    */

    // Default country
    'country' => [
        'code' => 'IQ',
        'name_ar' => 'جمهورية العراق',
        'name_en' => 'Republic of Iraq',
        'phone_code' => '+964',
    ],

    // Currency configuration
    'currency' => [
        'primary' => 'IQD',
        'secondary' => 'USD',
        'iqd' => [
            'code' => 'IQD',
            'symbol' => 'د.ع',
            'symbol_en' => 'IQD',
            'decimals' => 0,
            'thousands_separator' => ',',
            'decimal_separator' => '.',
        ],
        'usd' => [
            'code' => 'USD',
            'symbol' => '$',
            'symbol_en' => 'USD',
            'decimals' => 2,
            'thousands_separator' => ',',
            'decimal_separator' => '.',
        ],
        'exchange_rate' => env('IQD_USD_EXCHANGE_RATE', 1310), // 1 USD = X IQD (configurable)
    ],

    // Date and time formats
    'formats' => [
        'date' => 'dd/MM/yyyy',
        'date_php' => 'd/m/Y',
        'time' => 'HH:mm',
        'time_php' => 'H:i',
        'datetime' => 'dd/MM/yyyy HH:mm',
        'datetime_php' => 'd/m/Y H:i',
    ],

    // Timezone
    'timezone' => 'Asia/Baghdad',

    // Working week
    'working_week' => [
        'enabled' => env('IRAQI_WORKING_WEEK_ENABLED', true),
        'start_day' => env('IRAQI_WORKING_WEEK_START', 'saturday'), // Saturday
        'end_day' => env('IRAQI_WORKING_WEEK_END', 'thursday'), // Thursday
        'weekend_days' => ['friday'], // Friday is weekend in Iraq
        'working_days' => ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday'],
    ],

    // Working hours (default)
    'working_hours' => [
        'start' => env('IRAQI_WORKING_HOURS_START', '09:00'),
        'end' => env('IRAQI_WORKING_HOURS_END', '17:00'),
    ],

    // Tax configuration (as configurable settings)
    'tax' => [
        'enabled' => env('IRAQI_TAX_ENABLED', false),
        'default_rate' => env('IRAQI_TAX_RATE', 0), // Percentage
        'name_ar' => env('IRAQI_TAX_NAME_AR', 'ضريبة'),
        'name_en' => env('IRAQI_TAX_NAME_EN', 'Tax'),
        // Note: Iraq has various tax types - this should be configurable per restaurant
    ],

    // Iraqi phone number formats
    'phone' => [
        'mobile_prefix' => '07',
        'mobile_length' => 11,
        'international_prefix' => '+964',
        'landline_prefixes' => ['01', '02', '03', '04', '05', '06'],
        'validation_regex' => '/^(07\d{9}|9647\d{10}|0[1-9]\d{6,8})$/',
    ],

    // Iraqi cities (major ones)
    'cities' => [
        'ar' => [
            'baghdad' => 'بغداد',
            'basra' => 'البصرة',
            'mosul' => 'الموصل',
            'erbil' => 'أربيل',
            'najaf' => 'النجف',
            'karbala' => 'كربلاء',
            'sulaymaniyah' => 'السليمانية',
            'kirkuk' => 'كركوك',
            'nasiriyah' => 'الناصرية',
            'amarah' => 'العمارة',
            'kut' => 'الكوت',
            'hillah' => 'الحلة',
            'diwaniyah' => 'الديوانية',
            'ramadi' => 'الرمادي',
            'samawah' => 'السماوة',
            'duhok' => 'دهوك',
        ],
        'en' => [
            'baghdad' => 'Baghdad',
            'basra' => 'Basra',
            'mosul' => 'Mosul',
            'erbil' => 'Erbil',
            'najaf' => 'Najaf',
            'karbala' => 'Karbala',
            'sulaymaniyah' => 'Sulaymaniyah',
            'kirkuk' => 'Kirkuk',
            'nasiriyah' => 'Nasiriyah',
            'amarah' => 'Amarah',
            'kut' => 'Kut',
            'hillah' => 'Hillah',
            'diwaniyah' => 'Diwaniyah',
            'ramadi' => 'Ramadi',
            'samawah' => 'Samawah',
            'duhok' => 'Duhok',
        ],
    ],

    // Holidays (Iraqi public holidays - configurable)
    'holidays' => [
        // Fixed holidays
        'new_year' => '01-01',
        'army_day' => '01-06',
        'labour_day' => '05-01',
        'republic_day' => '07-14',
        
        // Islamic holidays (dates change yearly based on lunar calendar)
        // These should be updated annually or calculated
        'islamic_new_year' => null, // To be calculated
        'ashura' => null, // To be calculated
        'mawlid' => null, // To be calculated
        'eid_al_fitr' => null, // To be calculated (3 days)
        'eid_al_adha' => null, // To be calculated (4 days)
    ],
];
