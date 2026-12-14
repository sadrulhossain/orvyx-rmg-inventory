<?php

/*
|--------------------------------------------------------------------------
| Inventory catalogs
|--------------------------------------------------------------------------
|
| What is fixed lives here; what a factory changes lives in the database. Records store the key,
| never the label. Entries marked "default" seed or back a database record the client can change.
| Roles, units and unit conversions are database records only.
|
*/

return [

    // Money is stored as integer paisa. Business dates are read in this timezone.
    'currency' => ['code' => 'BDT', 'symbol' => '৳', 'minor_units' => 100],
    'currencies' => ['BDT', 'USD', 'EUR', 'CNY', 'INR'],
    'timezone' => 'Asia/Dhaka',

    // Quantities are exact decimals with this many places.
    'quantity_scale' => 4,

    'default_batches' => 12,

    // How much more than a purchase order line may be received, in percent of the line quantity.
    'over_receipt_percent' => 5,

    // Where goods are issued to. A section works on an order, so an issue to a section must name one.
    'issue_destinations' => [
        'section' => 'Section',
        'office' => 'Office',
        'external' => 'Outside the factory',
    ],

    // Store divisions whose lots must carry one of the order's certifications to be issued to it.
    'certified_divisions' => ['fabric'],

    // Divisions received from the floor without a purchase order.
    'floor_receipt_divisions' => ['finished_goods', 'scrap'],

    // Lots with these inspection results leave only to outside the factory.
    'blocked_inspection_results' => ['failed', 'hold'],

    // Shared store computers: how a staff PIN is checked, and the only things a station account may change.
    'station' => [
        'batch_minutes' => 5,
        'max_attempts' => 5,
        'lock_minutes' => 15,
        'writes' => [
            'deliveries', 'deliveries/*',
            'lots/*/inspections', 'lots/*/transfers',
            'issue-requests', 'issue-requests/*',
            'issues/*/lines/*/returns',
            'store-receipts', 'adjustments', 'stock-counts', 'stock-counts/*',
            'attachments/*',
        ],
    ],

    'inspection_results' => [
        'passed' => 'Passed',
        'failed' => 'Failed',
        'hold' => 'On hold',
    ],

    'packing_methods' => [
        'solid_solid' => 'Solid colour, solid size',
        'solid_assorted' => 'Solid colour, assorted sizes',
        'assorted' => 'Assorted colours and sizes',
    ],

    // Who owns the goods in a stock entry.
    'ownership' => [
        'own' => 'Own',
        'buyer_nominated' => 'Buyer-nominated',
        'free_issue' => 'Free issue',
    ],

    // Stock ledger entry types. sign: how the quantity moves the balance of its location
    // (0 = either way; a transfer is one entry out and one in).
    'movements' => [
        'opening' => ['label' => 'Opening stock', 'sign' => 1],
        'receipt' => ['label' => 'Receipt', 'sign' => 1],
        'issue' => ['label' => 'Issue', 'sign' => -1],
        'return' => ['label' => 'Return to store', 'sign' => 1],
        'supplier_return' => ['label' => 'Return to supplier', 'sign' => -1],
        'transfer' => ['label' => 'Transfer', 'sign' => 0],
        'adjustment' => ['label' => 'Adjustment', 'sign' => 0],
        'damage' => ['label' => 'Damage', 'sign' => -1],
    ],

    // Default store divisions.
    'store_divisions' => [
        'fabric' => 'Fabric',
        'trims' => 'Trims and accessories',
        'packing' => 'Packing materials',
        'finished_goods' => 'Finished goods',
        'scrap' => 'Scrap and leftovers',
    ],

    // Default certifications.
    'certifications' => [
        'gots' => 'GOTS',
        'ocs' => 'OCS',
        'grs' => 'GRS',
        'oeko_tex_100' => 'OEKO-TEX Standard 100',
        'better_cotton' => 'Better Cotton',
    ],

    'payments' => [
        // Default methods.
        'methods' => [
            'cash' => 'Cash',
            'bank' => 'Bank transfer',
            'cheque' => 'Cheque',
            'bkash' => 'bKash',
            'nagad' => 'Nagad',
            'rocket' => 'Rocket',
        ],
        'directions' => [
            'supplier_payment' => 'Payment to supplier',
            'buyer_receipt' => 'Receipt from buyer',
        ],
        // Calculated from allocations, never set by hand.
        'invoice_statuses' => ['unpaid', 'partly_paid', 'paid'],
    ],

    // Document status flows: status => statuses it may move to. The first status is the starting one.
    'flows' => [
        'order' => [
            'draft' => ['confirmed', 'cancelled'],
            'confirmed' => ['closed', 'cancelled'],
            'closed' => [],
            'cancelled' => [],
        ],
        'requisition' => [
            'draft' => ['submitted', 'cancelled'],
            'submitted' => ['approved', 'rejected', 'cancelled'],
            'approved' => ['ordered', 'cancelled'],
            'rejected' => [],
            'ordered' => [],
            'cancelled' => [],
        ],
        'purchase_order' => [
            'draft' => ['submitted', 'cancelled'],
            'submitted' => ['approved', 'draft', 'cancelled'],
            'approved' => ['partly_received', 'received', 'cancelled'],
            'partly_received' => ['received', 'closed'],
            'received' => ['closed'],
            'closed' => [],
            'cancelled' => [],
        ],
        'delivery' => [
            'pending' => ['approved', 'rejected'],
            'approved' => [],
            'rejected' => [],
        ],
        'issue_request' => [
            'draft' => ['submitted', 'cancelled'],
            'submitted' => ['approved', 'rejected', 'cancelled'],
            'approved' => ['issued', 'cancelled'],
            'rejected' => [],
            'issued' => [],
            'cancelled' => [],
        ],
        'payment' => [
            'submitted' => ['approved', 'rejected'],
            'approved' => [],
            'rejected' => [],
        ],
        'stock_count' => [
            'open' => ['submitted', 'cancelled'],
            'submitted' => ['approved', 'rejected'],
            'approved' => [],
            'rejected' => [],
            'cancelled' => [],
        ],
        'adjustment' => [
            'submitted' => ['approved', 'rejected'],
            'approved' => [],
            'rejected' => [],
        ],
    ],

];
