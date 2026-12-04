<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            [
                'code' => 'bkash_manual',
                'name' => 'Payment Method 01 – Mobile Banking (bKash)',
                'type' => 'manual',
                'channel' => 'bkash',
                'account_name' => 'Bondhu Somobay Somitee',
                'account_number' => '01764645093',
                'instructions' => 'Send Money / Payment to bKash 01764645093 (Bondhu Somobay Somitee), then enter your TrxID and sender mobile number below for verification.',
                'is_online' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'nagad_manual',
                'name' => 'Payment Method 01 – Mobile Banking (Nagad)',
                'type' => 'manual',
                'channel' => 'nagad',
                'account_name' => 'Bondhu Somobay Somitee',
                'account_number' => '01764645093',
                'instructions' => 'Send Money to Nagad 01764645093 (Bondhu Somobay Somitee), then submit your Transaction ID and sender mobile number below.',
                'is_online' => false,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'bank_transfer',
                'name' => 'Payment Method 02 – Bank (Dutch-Bangla Bank)',
                'type' => 'manual',
                'channel' => 'bank_transfer',
                'account_name' => 'Yeasin Arafat',
                'account_number' => '2111030541527',
                'bank_name' => 'Dutch-Bangla Bank',
                'branch_name' => 'Bangladesh',
                'routing_number' => null,
                'instructions' => 'Deposit or transfer via BEFTN/NPSB to Dutch-Bangla Bank, Account Name: Yeasin Arafat, Account No: 2111030541527. Submit your Bank Reference / Deposit Slip No below.',
                'is_online' => false,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'code' => 'sslcommerz',
                'name' => 'SSLCommerz Online Gateway',
                'type' => 'gateway',
                'channel' => 'sslcommerz',
                'account_name' => 'Bondhu Somobay Somitee',
                'account_number' => null,
                'instructions' => 'Pay securely online via Cards, bKash, Nagad, Rocket, or Internet Banking through SSLCommerz.',
                'is_online' => true,
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'code' => 'bkash_api',
                'name' => 'bKash Checkout (Official API)',
                'type' => 'gateway',
                'channel' => 'bkash',
                'account_name' => 'Bondhu Somobay Somitee',
                'account_number' => null,
                'instructions' => 'Direct bKash tokenized checkout. Requires active bKash Merchant API credentials in Settings.',
                'is_online' => true,
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'code' => 'nagad_api',
                'name' => 'Nagad Checkout (Official API)',
                'type' => 'gateway',
                'channel' => 'nagad',
                'account_name' => 'Bondhu Somobay Somitee',
                'account_number' => null,
                'instructions' => 'Direct Nagad online checkout. Requires active Nagad Merchant API credentials in Settings.',
                'is_online' => true,
                'is_active' => true,
                'sort_order' => 6,
            ],
        ];

        foreach ($methods as $method) {
            PaymentMethod::query()->updateOrCreate(
                ['code' => $method['code']],
                $method
            );
        }
    }
}
