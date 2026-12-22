<?php

/*
|--------------------------------------------------------------------------
| Car insurance domain settings
|--------------------------------------------------------------------------
| Business values that change per deployment live here (or in .env),
| never hardcoded in services. Pricing factors themselves are stored
| in the database and managed by admins.
*/

return [

    'currency' => env('INSURANCE_CURRENCY', 'LYD'),
    'currency_label' => env('INSURANCE_CURRENCY_LABEL', 'دينار ليبي'),

    'company' => [
        'name_ar' => env('COMPANY_NAME_AR', 'العربية الكبرى للتأمين المساهمة'),
        'name_en' => env('COMPANY_NAME_EN', 'Alarabia Kobrah Insurance Company'),
        'address' => env('COMPANY_ADDRESS', 'بنغازي - ليبيا'),
        'phone' => env('COMPANY_PHONE', '0925441206'),
        'website' => env('COMPANY_WEBSITE', 'https://akobrah.ly'),
        // Company box of the regulator's compulsory motor policy (may differ from the app's contact details).
        'policy_form' => [
            'legal_name' => env('COMPANY_LEGAL_NAME', 'شركة العربية الكبرى'),
            'address' => env('COMPANY_POLICY_ADDRESS', 'بنغازي'),
            'founded_on' => env('COMPANY_FOUNDED_ON', '27/10/2015'),
            'subscribed_capital' => env('COMPANY_SUBSCRIBED_CAPITAL', '30,000,000.00'),
            'phone' => env('COMPANY_POLICY_PHONE', '0911764759'),
        ],
        // Shown in the app under "Branches & agents". Add agents here as they are appointed.
        'branches' => [
            [
                'name_ar' => 'الإدارة العامة',
                'name_en' => 'General management',
                'city_ar' => 'بنغازي',
                'city_en' => 'Benghazi',
                'phone' => env('COMPANY_PHONE', '0925441206'),
                'is_head_office' => true,
            ],
        ],
        // Absolute paths (PNG/JPG/SVG). Colour logo (company's choice); the rest of the document is black & white.
        // The stamp is still a placeholder.
        'logo_path' => env('COMPANY_LOGO_PATH', resource_path('pdf/logo.png')),
        'stamp_path' => env('COMPANY_STAMP_PATH', resource_path('pdf/stamp.svg')),
        // Public verification page (served by this app at /verify). The QR code on every policy
        // points to {verification_url}/{policy_no}/{token}.
        'verification_url' => env('POLICY_VERIFICATION_URL', rtrim((string) env('APP_URL', 'http://localhost'), '/').'/verify'),
    ],

    // Insurance Supervisory Authority (هيئة الإشراف على التأمين): its logo heads the compulsory motor policy.
    'authority' => [
        'logo_path' => env('AUTHORITY_LOGO_PATH', resource_path('pdf/authority-logo.png')),
    ],

    // Signs the QR codes printed on policies. Keep it stable: changing it invalidates every printed QR.
    // Falls back to APP_KEY when empty.
    'verification_secret' => env('POLICY_VERIFICATION_SECRET'),

    'policy' => [
        'number_prefix' => 'POL',
        'duration_months' => (int) env('POLICY_DURATION_MONTHS', 12),
        // Company rule: cover begins this many hours after issuance at the earliest (every product),
        // and never before the policy period starts. 0 turns it off.
        'activation_delay_hours' => (float) env('POLICY_ACTIVATION_DELAY_HOURS', 2),
        // How far in the future a customer may set the policy start date.
        'max_start_days_ahead' => (int) env('POLICY_MAX_START_DAYS_AHEAD', 60),
        'pdf_disk' => env('POLICY_PDF_DISK', 'local'),
        'pdf_directory' => 'policies',
        // "مركز إصدار الوثيقة" and "إعداد" on the regulator's form, for policies issued in the app.
        'issuing_center' => env('POLICY_ISSUING_CENTER', 'التطبيق الإلكتروني'),
        'prepared_by' => env('POLICY_PREPARED_BY', 'إصدار إلكتروني'),

        // Charges added to the net premium of a compulsory motor policy, each printed on the policy as
        // the regulator's form requires (labels in lang/{locale}/fees.php). "fixed" is an amount in LYD,
        // "percent" a percentage of the net premium. Values taken from the company's current policies
        // (net 13.18 → tax 0.50, supervision 0.07, stamp 0.25, issuance 10.00); confirm with the tariff.
        'fees' => [
            ['key' => 'tax', 'type' => 'fixed', 'value' => 0.50],
            ['key' => 'supervision', 'type' => 'percent', 'value' => 0.5],
            ['key' => 'stamp', 'type' => 'fixed', 'value' => 0.25],
            ['key' => 'issuance', 'type' => 'fixed', 'value' => 10.00],
        ],
    ],

    'travel' => [
        // Travellers per policy.
        'max_travellers' => (int) env('TRAVEL_MAX_TRAVELLERS', 10),
    ],

    'claim' => [
        'number_prefix' => 'CLM',
    ],

    'quote' => [
        // Look-back window used to compute the claims_history factor.
        'claims_history_years' => (int) env('QUOTE_CLAIMS_HISTORY_YEARS', 3),
    ],

    'otp' => [
        'length' => 6,
        'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 5),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
        'resend_after_seconds' => 60,
        // Fixed code for local development ONLY. Ignored outside local/testing environments.
        'fixed_code' => env('OTP_FIXED_CODE'),
    ],

    'auth' => [
        // Send an SMS code to confirm the phone before creating an account. Needs a working SMS
        // driver in production; set to false only until one is connected.
        'verify_phone_on_register' => (bool) env('AUTH_VERIFY_PHONE', true),
        'password_min_length' => 6,
        // Sign-in tokens expire: staff (dashboard) every working day, customers (app) after months
        // without signing in again. A stolen token stops working on its own.
        'staff_token_hours' => (int) env('AUTH_STAFF_TOKEN_HOURS', 12),
        'customer_token_days' => (int) env('AUTH_CUSTOMER_TOKEN_DAYS', 90),
        // Dashboard sign-in in two steps: password, then a code texted to the staff member's phone.
        'staff_two_factor' => (bool) env('AUTH_STAFF_TWO_FACTOR', true),
    ],

    'sms' => [
        // "log": codes are written to storage/logs (development). "resala": real SMS through resala.ly.
        'driver' => env('SMS_DRIVER', 'log'),

        'resala' => [
            'base_url' => env('RESALA_BASE_URL', 'https://dev.resala.ly/api/v1'),
            // From the Resala dashboard → الربط البرمجي API (starts with "rsl_"). Never commit it.
            'api_key' => env('RESALA_API_KEY'),
            // A sender name registered under أسماء المرسل, exact case. Empty = the account default.
            'sender' => env('RESALA_SENDER'),
            // Added to the code text: "رمز التحقق: 482913 - <service name>".
            'service_name' => env('RESALA_SERVICE_NAME', 'العربية الكبرى للتأمين'),
            // Test mode: Resala sends nothing and charges nothing; the code is written to the log.
            'test' => (bool) env('RESALA_TEST', false),
            'timeout_seconds' => (int) env('RESALA_TIMEOUT_SECONDS', 15),
        ],
    ],

    'regulator' => [
        // Link with the Insurance Supervisory Authority's system (هيئة الإشراف على التأمين, "LISA" API):
        //   off      no link: prices from our pricing table; policies are numbered and printed here.
        //   inquiry  official prices (POST /inquiry) and the authority's vehicle classes; policies are still
        //            numbered and printed here. Nothing is reserved at the authority: safe for testing.
        //   live     as inquiry, and each paid policy is issued at the authority (POST /create): it gets the
        //            official number (LISA-…) and the authority's PDF, and uses one code from the company's
        //            pool. The authority has no test system: every live issue is a real policy.
        'mode' => env('REGULATOR_MODE', 'off'),
        'base_url' => env('REGULATOR_BASE_URL', 'https://in.eidc.gov.ly'),
        // From the authority's dashboard → إدارة مفاتيح الـ API (starts with "msk_"). Never commit it.
        'api_key' => env('REGULATOR_API_KEY'),
        'timeout_seconds' => (int) env('REGULATOR_TIMEOUT_SECONDS', 20),
        // Issuing also renders the PDF at the authority, so it may take longer.
        'issue_timeout_seconds' => (int) env('REGULATOR_ISSUE_TIMEOUT_SECONDS', 60),
        // Printed as the issuer on the authority's PDF and shown in its reports (as an employee).
        'issuer_name' => env('REGULATOR_ISSUER_NAME', 'التطبيق الإلكتروني'),
        // The vehicle classes (and their tariffs) change rarely.
        'catalog_cache_minutes' => (int) env('REGULATOR_CATALOG_CACHE_MINUTES', 360),
        // The authority accepts a cancellation only this long after issuing.
        'cancel_grace_hours' => 24,
        // The dashboard warns when fewer codes than this are left in the company's pool.
        'low_pool_warning' => (int) env('REGULATOR_LOW_POOL_WARNING', 100),
    ],

    'euroassist' => [
        // Link with Euro Assist's travel policy system (the company's travel policies, "Travel Insurance Core API"):
        //   off   no link: travel prices from our table (dashboard → pricing); policies numbered and printed here.
        //   live  the price of each travel policy is Euro Assist's: asking for the price in the app creates a draft
        //         policy there (nothing is owed for a draft). Once paid, the draft is published there: the
        //         customer gets Euro Assist's policy number and certificate (PDF). While payments are a test
        //         (simulator or DPAY sandbox) drafts are created for the price but never published.
        'mode' => env('EUROASSIST_MODE', 'off'),
        // The API host (its Swagger page: /swagger/index.html). travelpolicy.euro-assist.com is the web portal.
        'base_url' => env('EUROASSIST_BASE_URL', 'https://travelpolicy-api.euro-assist.com'),
        // "Policy" as in their guide; set "api/Policy" if euroassist:check says so.
        'policy_path' => env('EUROASSIST_POLICY_PATH', 'Policy'),
        // The company's partner account at Euro Assist. Never commit them.
        'username' => env('EUROASSIST_USERNAME'),
        'password' => env('EUROASSIST_PASSWORD'),
        'timeout_seconds' => (int) env('EUROASSIST_TIMEOUT_SECONDS', 30),
        // More tries when the connection to their server could not be opened (nothing was sent).
        'connect_retries' => (int) env('EUROASSIST_CONNECT_RETRIES', 2),
        // Coverage plan, one of the account's plans listed by euroassist:check (their guide: 8 Standard, 9 Premium;
        // the test account has only 1018 Demo).
        'plan' => (int) env('EUROASSIST_PLAN', 8),
        // Our zones → Euro Assist's: 1 Europe, 2 Worldwide excluding USA/Canada, 3 Worldwide.
        'zones' => [
            'arab' => (int) env('EUROASSIST_ZONE_ARAB', 2),
            'schengen' => (int) env('EUROASSIST_ZONE_SCHENGEN', 1),
            'worldwide' => (int) env('EUROASSIST_ZONE_WORLDWIDE', 3),
        ],
        // A price (draft) is reused for the same customer, travellers and dates for this long.
        'quote_minutes' => (int) env('EUROASSIST_QUOTE_MINUTES', 120),
        // The price calculator's price for a zone, trip length and age is kept this long (shared by all customers).
        'estimate_minutes' => (int) env('EUROASSIST_ESTIMATE_MINUTES', 720),
        // Their lists (countries, relationships, plans) are read again after this long.
        'lookups_minutes' => (int) env('EUROASSIST_LOOKUPS_MINUTES', 720),
    ],

    'validation' => [
        // Libyan mobile numbers, local format: 091 / 093 (Libyana), 092 / 094 (Almadar) + 7 digits.
        // These are the numbers the SMS provider can text, so sign-up codes always arrive.
        // +218 / 00218 prefixes are converted to the local format before validation.
        'phone_country_code' => env('PHONE_COUNTRY_CODE', '218'),
        'phone_regex' => env('PHONE_REGEX', '/^09[1-4][0-9]{7}$/'),
        // Libyan national number: 12 digits, first digit 1 (male) or 2 (female).
        'national_id_regex' => env('NATIONAL_ID_REGEX', '/^[12][0-9]{11}$/'),
        // ISO 3779 VIN: 17 chars, excludes I, O, Q.
        'vin_regex' => '/^[A-HJ-NPR-Z0-9]{17}$/',
        'policy_no_regex' => '/^POL-[0-9]{4}-[0-9]{6}$/',
        'min_vehicle_year' => 1950,
    ],

    'uploads' => [
        'disk' => env('UPLOADS_DISK', 'local'),
        'image_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'image_max_kb' => (int) env('UPLOAD_IMAGE_MAX_KB', 5120),
        'signed_url_ttl_minutes' => (int) env('SIGNED_URL_TTL_MINUTES', 15),
    ],

];
