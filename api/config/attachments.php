<?php

use App\Models\BuyerInvoice;
use App\Models\Delivery;
use App\Models\Invoice;
use App\Models\Lot;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\Style;
use App\Models\Supplier;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Attachments
|--------------------------------------------------------------------------
|
| `types`: key => model that can hold files (the model implements Attachable and uses HasAttachments). Reading files needs the
| model's `view` ability, adding and removing them needs `update`, so no extra permissions exist.
| `extensions`: the allowlist, checked against the file's content and its name.
| Files are private: they are downloaded through the API, never served by nginx. Size: uploads.max_mb.
|
*/

return [

    'types' => [
        'user' => User::class, 'supplier' => Supplier::class, 'style' => Style::class, 'order' => Order::class,
        'purchase_order' => PurchaseOrder::class, 'delivery' => Delivery::class, 'invoice' => Invoice::class, 'lot' => Lot::class,
        'payment' => Payment::class, 'buyer_invoice' => BuyerInvoice::class,
    ],

    'extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'csv', 'txt', 'docx', 'xlsx'],

    // Under the uploads disk. nginx refuses this path (see docker/nginx).
    'directory' => 'private/attachments',

];
