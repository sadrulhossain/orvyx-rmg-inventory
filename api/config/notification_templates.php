<?php

/*
|--------------------------------------------------------------------------
| Notification templates
|--------------------------------------------------------------------------
|
| The code decides which notifications exist: key => defaults. Seeding copies each into the
| notification_templates table, where wording and channels are edited in the admin. {name} style
| placeholders are replaced with the data passed to App\Support\Notify::send().
|
*/

return [

    'account.password_changed' => [
        'subject' => 'Your password was changed',
        'body' => 'Hello {name}, an administrator changed your password. If you did not expect this, contact your administrator.',
        'in_app' => true,
        'email' => true,
    ],

    'requisition.submitted' => [
        'subject' => 'Requisition {number} is waiting for approval',
        'body' => 'Requisition {number} was submitted and is waiting for your approval.',
        'in_app' => true,
        'email' => false,
    ],

    'purchase_order.submitted' => [
        'subject' => 'Purchase order {number} is waiting for approval',
        'body' => 'Purchase order {number} was submitted and is waiting for your approval.',
        'in_app' => true,
        'email' => false,
    ],

    'issue_request.submitted' => [
        'subject' => 'Issue request {number} is waiting for approval',
        'body' => 'Issue request {number} was submitted and is waiting for your approval.',
        'in_app' => true,
        'email' => false,
    ],

    'adjustment.submitted' => [
        'subject' => 'Stock adjustment {number} is waiting for approval',
        'body' => 'Adjustment {number} changes stock only after you approve it.',
        'in_app' => true,
        'email' => false,
    ],

    'stock_count.submitted' => [
        'subject' => 'Stock count {number} is waiting for approval',
        'body' => 'Count {number} changes stock only after you approve its variances.',
        'in_app' => true,
        'email' => false,
    ],

    'stock.low' => [
        'subject' => '{material} is below its reorder level',
        'body' => '{material} is down to {quantity}; its reorder level is {level}.',
        'in_app' => true,
        'email' => true,
    ],

    'payment.submitted' => [
        'subject' => 'Payment {number} is waiting for approval',
        'body' => 'Payment {number} counts only after you approve it.',
        'in_app' => true,
        'email' => false,
    ],

    'invoice.overdue' => [
        'subject' => 'Invoice {number} is overdue',
        'body' => 'Invoice {number} was due on {date} and is not fully paid.',
        'in_app' => true,
        'email' => true,
    ],

    'delivery.pending' => [
        'subject' => 'Check-in {number} is waiting for approval',
        'body' => 'Goods were checked in as {number}. Approve it to add them to stock.',
        'in_app' => true,
        'email' => false,
    ],

];
