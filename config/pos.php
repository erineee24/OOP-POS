<?php

return [
    'timezone' => env('POS_TIMEZONE', 'Asia/Manila'),
    'vat_rate' => (float) env('POS_VAT_RATE', 0.12),
    'default_reorder_level' => (int) env('POS_REORDER_LEVEL', 5),

    'store_name' => env('POS_STORE_NAME', 'CRC Store'),
    'register_name' => env('POS_REGISTER_NAME', 'Register #01'),
    'branch_name' => env('POS_BRANCH_NAME', 'Main Branch'),
    'terminal_id' => env('POS_TERMINAL_ID', 'NCR-7879-POS'),
    'vat_tin' => env('POS_VAT_TIN', '000-123-456-000'),
];
