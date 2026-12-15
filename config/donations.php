<?php

$useLocalDemoDetails = env('APP_ENV', 'production') === 'local';

return [
    'payment_details' => [
        'kpay' => [
            'account_name' => env('DONATION_KPAY_ACCOUNT_NAME', $useLocalDemoDetails ? 'Wah Wah Khaing' : ''),
            'phone' => env('DONATION_KPAY_PHONE', $useLocalDemoDetails ? '09970750150' : ''),
            'qr_image' => env('DONATION_KPAY_QR_IMAGE', 'donation-payment-qr.png'),
        ],
        'wavepay' => [
            'account_name' => env('DONATION_WAVEPAY_ACCOUNT_NAME', $useLocalDemoDetails ? 'Wah Wah Khaing' : ''),
            'phone' => env('DONATION_WAVEPAY_PHONE', $useLocalDemoDetails ? '09970750150' : ''),
            'qr_image' => env('DONATION_WAVEPAY_QR_IMAGE', 'donation-payment-qr.png'),
        ],
        'bank_transfer' => [
            'bank_name' => env('DONATION_BANK_NAME', $useLocalDemoDetails ? 'CB bank' : ''),
            'account_holder' => env('DONATION_BANK_ACCOUNT_HOLDER', $useLocalDemoDetails ? 'Wah Wah Khaing' : ''),
            'account_number' => env('DONATION_BANK_ACCOUNT_NUMBER', $useLocalDemoDetails ? '09970750150' : ''),
            'branch' => env('DONATION_BANK_BRANCH'),
        ],
    ],
    'cash_instructions' => env(
        'DONATION_CASH_INSTRUCTIONS',
        'Please coordinate with a project administrator to arrange a cash handover. Your donation will be recorded after the full amount is received and confirmed.'
    ),
];
