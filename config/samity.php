<?php

return [
    'name' => env('SAMITY_NAME', 'Bondhu Somobay Somitee'),
    'member_prefix' => env('SAMITY_MEMBER_PREFIX', 'BSS'),
    'currency_symbol' => '৳',
    'currency_code' => 'BDT',
    'timezone' => 'Asia/Dhaka',
    'default_due_day' => 10,

    'income_categories' => [
        'monthly_deposit' => 'Monthly Deposit',
        'admission_fee' => 'Admission / Registration Fee',
        'late_fee' => 'Late Fee / Fine',
        'bank_profit' => 'Bank Profit / Dividend',
        'donation' => 'Donation / Grant',
        'other_income' => 'Other Income',
    ],

    'expense_categories' => [
        'office_rent' => 'Office Rent',
        'electricity_bill' => 'Electricity Bill',
        'transport' => 'Transport',
        'administrative_cost' => 'Administrative Cost',
        'stationary' => 'Stationary & Printing',
        'meeting_refreshment' => 'Meeting & Refreshment',
        'other_expenses' => 'Other Expenses',
    ],
];
