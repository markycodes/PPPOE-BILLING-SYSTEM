<?php

return [
    'currency' => env('BILLING_CURRENCY', 'PHP'),
    'due_days' => (int) env('BILLING_DUE_DAYS', 7),
    'reminder_days' => (int) env('BILLING_REMINDER_DAYS', 3),
    'suspension_grace_days' => (int) env('BILLING_SUSPENSION_GRACE_DAYS', 3),
];
