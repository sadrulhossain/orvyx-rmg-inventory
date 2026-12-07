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

    'delivery.pending' => [
        'subject' => 'Check-in {number} is waiting for approval',
        'body' => 'Goods were checked in as {number}. Approve it to add them to stock.',
        'in_app' => true,
        'email' => false,
    ],

];
