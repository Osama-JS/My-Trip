<?php

namespace App\Helpers;

use App\Models\Setting;

class PaymentHelper
{
    public const ALLOWED_METHODS = [
        'mada',
        'visa_master',
        'apple_pay',
        'tabby',
        'tamara',
        'tap',
        'wallet',
        'bank_transfer',
    ];

    /**
     * Authoritative backend check to verify whether a payment method is enabled
     * for the given booking type.
     */
    public static function isMethodEnabled(string $method, string $bookingType = 'trip'): bool
    {
        $method = strtolower(trim($method));
        $bookingType = strtolower(trim($bookingType));

        if (!in_array($method, self::ALLOWED_METHODS, true)) {
            return false;
        }

        // Bank transfer is strictly restricted to Trip bookings
        if ($method === 'bank_transfer' && $bookingType !== 'trip') {
            return false;
        }

        // Wallet cannot be used to top up the wallet itself
        if ($method === 'wallet' && $bookingType === 'wallet_topup') {
            return false;
        }

        // Tap and Wallet default to disabled unless explicitly enabled in settings
        $default = in_array($method, ['tap', 'wallet'], true) ? '0' : '1';

        return Setting::get("payment_{$method}_enabled", $default) == '1';
    }

    /**
     * Get a list of enabled payment methods based on platform settings.
     * 
     * @param int|null $bookingId
     * @param string $bookingType (flight, hotel, trip)
     * @return array
     */
    public static function getAvailableMethods($bookingId = null, $bookingType = 'trip')
    {
        $allMethods = [
            [
                'key' => 'mada',
                'name' => __('Mada'),
                'id' => 'mada', // For backward compatibility with mobile app
                'type' => 'card',
                'icon' => asset('assets/img/payments/mada.png'),
                'logo' => asset('assets/img/payments/mada.png') // For backward compatibility
            ],
            [
                'key' => 'visa_master',
                'name' => __('Visa / MasterCard'),
                'id' => 'visa_master',
                'type' => 'card',
                'icon' => asset('assets/img/payments/visa.png'),
                'logo' => asset('assets/img/payments/visa.png')
            ],
            [
                'key' => 'apple_pay',
                'name' => __('Apple Pay'),
                'id' => 'apple_pay',
                'type' => 'digital_wallet',
                'icon' => asset('assets/img/payments/apple-pay.png'),
                'logo' => asset('assets/img/payments/apple-pay.png')
            ],
            [
                'key' => 'tabby',
                'name' => __('Tabby (Installments)'),
                'id' => 'tabby',
                'type' => 'redirect',
                'icon' => asset('assets/img/payments/tabby.png'),
                'logo' => asset('assets/img/payments/tabby.png')
            ],
            [
                'key' => 'tamara',
                'name' => __('Tamara'),
                'id' => 'tamara',
                'type' => 'redirect',
                'icon' => asset('assets/img/payments/tamara.png'),
                'logo' => asset('assets/img/payments/tamara.png')
            ],
            [
                'key' => 'tap',
                'name' => __('Tap Payment'),
                'id' => 'tap',
                'type' => 'redirect',
                'icon' => asset('assets/img/payments/tap.png'),
                'logo' => asset('assets/img/payments/tap.png')
            ]
        ];

        // Add Wallet payment option for bookings (never for wallet_topup)
        if ($bookingType !== 'wallet_topup') {
            $allMethods[] = [
                'key' => 'wallet',
                'name' => __('FlyVio Wallet'),
                'id' => 'wallet',
                'type' => 'wallet',
                'icon' => asset('assets/img/payments/wallet.png'),
                'logo' => asset('assets/img/payments/wallet.png')
            ];
        }

        // Add Bank Transfer EXCLUSIVELY for Trips
        if ($bookingType === 'trip') {
            $allMethods[] = [
                'key' => 'bank_transfer',
                'name' => __('Bank Transfer'),
                'id' => 'bank_transfer',
                'type' => 'manual',
                'icon' => asset('assets/img/payments/bank-transfer.png'),
                'logo' => asset('assets/img/payments/bank-transfer.png')
            ];
        }

        $enabledMethods = [];

        foreach ($allMethods as $method) {
            if (self::isMethodEnabled($method['key'], $bookingType)) {
                // Attach signed temporary URL if booking ID is provided (protects against checkout IDOR while supporting Mobile WebView)
                if ($bookingId) {
                    $method['url'] = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                        'payments.web.checkout',
                        now()->addHours(2),
                        [
                            'booking_id' => $bookingId,
                            'method' => $method['key'],
                            'type' => $bookingType,
                        ]
                    );
                }
                
                $enabledMethods[] = $method;
            }
        }

        return $enabledMethods;
    }
}
