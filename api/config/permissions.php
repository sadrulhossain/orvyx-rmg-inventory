<?php

/*
|--------------------------------------------------------------------------
| Permissions
|--------------------------------------------------------------------------
|
| The only place permissions are declared: module => [action => label]. The
| name is "<module>.<action>". Apply with `php artisan permissions:sync`
| (module seeders run it too). Every admin route must be guarded by one.
|
*/

return [

    'modules' => [
        'dashboard' => [
            'view' => 'View the dashboard',
        ],
        'users' => [
            'view' => 'View users and their sessions',
            'create' => 'Create users',
            'update' => 'Edit, suspend and sign out users',
            'delete' => 'Delete users',
        ],
        'roles' => [
            'view' => 'View roles and permissions',
            'create' => 'Create roles',
            'update' => 'Edit roles and their permissions',
            'delete' => 'Delete roles',
        ],
        'menus' => [
            'view' => 'View the menu tree',
            'update' => 'Edit and reorder menus',
        ],
        'settings' => [
            'view' => 'View settings',
            'update' => 'Edit settings',
        ],
        'audit' => [
            'view' => 'View the audit log',
        ],
        'notification_templates' => [
            'view' => 'View notification templates',
            'update' => 'Edit notification templates',
        ],
        'units' => [
            'view' => 'View units',
            'create' => 'Create units',
            'update' => 'Edit units',
            'delete' => 'Delete units',
        ],
        'unit_conversions' => [
            'view' => 'View unit conversions',
            'create' => 'Create unit conversions',
            'update' => 'Edit unit conversions',
            'delete' => 'Delete unit conversions',
        ],
        'material_categories' => [
            'view' => 'View material categories',
            'create' => 'Create material categories',
            'update' => 'Edit material categories',
            'delete' => 'Delete material categories',
        ],
        'colours' => [
            'view' => 'View colours',
            'create' => 'Create colours',
            'update' => 'Edit colours',
            'delete' => 'Delete colours',
        ],
        'sizes' => [
            'view' => 'View sizes',
            'create' => 'Create sizes',
            'update' => 'Edit sizes',
            'delete' => 'Delete sizes',
        ],
        'certifications' => [
            'view' => 'View certifications',
            'create' => 'Create certifications',
            'update' => 'Edit certifications',
            'delete' => 'Delete certifications',
        ],
        'materials' => [
            'view' => 'View materials',
            'create' => 'Create materials',
            'update' => 'Edit materials',
            'delete' => 'Delete materials',
        ],
        'buyers' => [
            'view' => 'View buyers',
            'create' => 'Create buyers',
            'update' => 'Edit buyers',
            'delete' => 'Delete buyers',
        ],
        'suppliers' => [
            'view' => 'View suppliers',
            'create' => 'Create suppliers',
            'update' => 'Edit suppliers',
            'delete' => 'Delete suppliers',
        ],
        'supplier_materials' => [
            'view' => 'View supplier materials',
            'create' => 'Create supplier materials',
            'update' => 'Edit supplier materials',
            'delete' => 'Delete supplier materials',
        ],
        'styles' => [
            'view' => 'View Styles',
            'create' => 'Create Styles',
            'update' => 'Edit Styles',
            'delete' => 'Delete Styles',
        ],
        'orders' => [
            'view' => 'View Orders',
            'create' => 'Create Orders',
            'update' => 'Edit Orders',
            'delete' => 'Delete Orders',
        ],
        'order_plans' => [
            'view' => 'View order plans and material requirements',
            'update' => 'Edit order plans and batches',
        ],
        'locations' => [
            'view' => 'View store locations',
            'create' => 'Create store locations',
            'update' => 'Edit store locations',
            'delete' => 'Delete store locations',
        ],
        'requisitions' => [
            'view' => 'View requisitions',
            'create' => 'Create requisitions',
            'update' => 'Edit, submit and cancel requisitions',
            'delete' => 'Delete draft requisitions',
            'approve' => 'Approve or reject requisitions',
        ],
        'purchase_orders' => [
            'view' => 'View purchase orders and prices',
            'create' => 'Create purchase orders',
            'update' => 'Edit, submit, cancel and close purchase orders',
            'delete' => 'Delete draft purchase orders',
            'approve' => 'Approve purchase orders',
        ],
        'deliveries' => [
            'view' => 'View goods check-ins',
            'create' => 'Check goods in',
            'update' => 'Add files to check-ins',
            'delete' => 'Delete pending check-ins',
            'approve' => 'Approve or reject check-ins',
        ],
        'invoices' => [
            'view' => 'View supplier invoices',
            'create' => 'Record supplier invoices',
            'update' => 'Edit supplier invoices',
            'delete' => 'Delete supplier invoices',
        ],
        'lots' => [
            'view' => 'View lots and their stock',
            'update' => 'Add files to lots',
            'inspect' => 'Record lot inspections',
            'return' => 'Return goods to the supplier',
        ],
        'stock' => [
            'view' => 'View stock balances and the ledger',
            'value' => 'See stock value',
            'alerts' => 'Be told when stock is low',
            'transfer' => 'Move stock between locations',
            'import' => 'Load opening stock from CSV',
        ],
        'issue_requests' => [
            'view' => 'View issue requests',
            'create' => 'Create issue requests',
            'update' => 'Edit, submit and cancel issue requests',
            'delete' => 'Delete draft issue requests',
            'approve' => 'Approve or reject issue requests',
        ],
        'issues' => [
            'view' => 'View issue notes',
            'create' => 'Issue goods from the store',
            'return' => 'Take returns back into the store',
        ],
        'store_receipts' => [
            'view' => 'View finished goods and scrap receipts',
            'create' => 'Receive finished goods and scrap',
        ],
        'adjustments' => [
            'view' => 'View stock adjustments',
            'create' => 'Record adjustments and damage',
            'approve' => 'Approve or reject adjustments',
        ],
        'stock_counts' => [
            'view' => 'View stock counts and variances',
            'create' => 'Make count sheets and enter counts',
            'approve' => 'Approve or reject count variances',
        ],
        'reservations' => [
            'view' => 'View stock reserved for orders',
            'create' => 'Reserve and release stock for orders',
        ],
        'payments' => [
            'view' => 'View payments and receipts',
            'create' => 'Record payments, add proof and allocate advances',
            'approve' => 'Approve, reject and reverse payments',
            'reports' => 'View ageing and statements',
            'alerts' => 'Be told about overdue invoices',
        ],
        'buyer_invoices' => [
            'view' => 'View buyer invoices',
            'create' => 'Record buyer invoices',
            'update' => 'Edit buyer invoices',
            'delete' => 'Delete buyer invoices',
        ],
        'payment_methods' => [
            'view' => 'View payment methods',
            'create' => 'Add payment methods',
            'update' => 'Edit payment methods',
            'delete' => 'Delete payment methods',
        ],
        'reports' => [
            'view' => 'View stock reports',
        ],
        'backups' => [
            'manage' => 'Make, list and verify backups',
        ],
        // <make:module permissions> new modules are added above this line
    ],

    /*
    | Default role => permissions. Roles are created on first install and then belong to the client.
    | A permission is granted only when it is first synced, so add each module's grants here in the
    | same change that declares its permissions.
    */
    'grants' => [
        // Administrator
        'admin' => [
            'dashboard.view', 'backups.manage',
            'users.view', 'users.create', 'users.update', 'users.delete',
            'roles.view', 'roles.create', 'roles.update', 'roles.delete',
            'menus.view', 'menus.update',
            'settings.view', 'settings.update',
            'audit.view',
            'notification_templates.view', 'notification_templates.update',
            'units.view', 'units.create', 'units.update', 'units.delete',
            'unit_conversions.view', 'unit_conversions.create', 'unit_conversions.update', 'unit_conversions.delete',
            'material_categories.view', 'material_categories.create', 'material_categories.update', 'material_categories.delete',
            'colours.view', 'colours.create', 'colours.update', 'colours.delete',
            'sizes.view', 'sizes.create', 'sizes.update', 'sizes.delete',
            'certifications.view', 'certifications.create', 'certifications.update', 'certifications.delete',
            'materials.view', 'materials.create', 'materials.update', 'materials.delete',
            'buyers.view', 'buyers.create', 'buyers.update', 'buyers.delete',
            'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete',
            'supplier_materials.view', 'supplier_materials.create', 'supplier_materials.update', 'supplier_materials.delete',
            'styles.view', 'styles.create', 'styles.update', 'styles.delete',
            'orders.view', 'orders.create', 'orders.update', 'orders.delete',
            'order_plans.view', 'order_plans.update',
            'locations.view', 'locations.create', 'locations.update', 'locations.delete', 'requisitions.view', 'requisitions.create', 'requisitions.update', 'requisitions.delete', 'requisitions.approve', 'purchase_orders.view', 'purchase_orders.create', 'purchase_orders.update', 'purchase_orders.delete', 'purchase_orders.approve', 'deliveries.view', 'deliveries.create', 'deliveries.update', 'deliveries.delete', 'deliveries.approve', 'invoices.view', 'invoices.create', 'invoices.update', 'invoices.delete', 'lots.view', 'lots.update', 'lots.inspect', 'lots.return',
            'stock.view', 'stock.value', 'stock.alerts', 'stock.transfer', 'stock.import', 'issue_requests.view', 'issue_requests.create', 'issue_requests.update', 'issue_requests.delete', 'issue_requests.approve', 'issues.view', 'issues.create', 'issues.return', 'store_receipts.view', 'store_receipts.create', 'adjustments.view', 'adjustments.create', 'adjustments.approve',
            'payments.view', 'payments.create', 'payments.approve', 'payments.reports', 'payments.alerts', 'buyer_invoices.view', 'buyer_invoices.create', 'buyer_invoices.update', 'buyer_invoices.delete', 'payment_methods.view', 'payment_methods.create', 'payment_methods.update', 'payment_methods.delete',
            'stock_counts.view', 'stock_counts.create', 'stock_counts.approve', 'reservations.view', 'reservations.create',
            'reports.view',
        ],
        'general_manager' => [
            'dashboard.view',
            'units.view', 'unit_conversions.view', 'material_categories.view', 'colours.view', 'sizes.view', 'certifications.view', 'materials.view', 'buyers.view', 'suppliers.view', 'supplier_materials.view',
            'styles.view', 'orders.view', 'order_plans.view',
            'locations.view', 'requisitions.view', 'purchase_orders.view', 'deliveries.view', 'invoices.view', 'lots.view', 'requisitions.approve', 'purchase_orders.approve',
            'stock.view', 'stock.value', 'issue_requests.view', 'issues.view', 'store_receipts.view', 'adjustments.view', 'adjustments.approve',
            'payments.view', 'payments.approve', 'payments.reports', 'buyer_invoices.view', 'payment_methods.view',
            'stock_counts.view', 'stock_counts.approve', 'reservations.view',
            'reports.view',
        ],
        'merchandiser' => [
            'dashboard.view',
            'buyers.view', 'buyers.create', 'buyers.update', 'buyers.delete', 'colours.view', 'colours.create', 'colours.update', 'sizes.view', 'sizes.create', 'sizes.update', 'materials.view', 'material_categories.view', 'units.view', 'unit_conversions.view', 'certifications.view', 'suppliers.view', 'supplier_materials.view',
            'styles.view', 'styles.create', 'styles.update', 'styles.delete',
            'orders.view', 'orders.create', 'orders.update', 'orders.delete',
            'order_plans.view', 'order_plans.update',
            'requisitions.view', 'requisitions.create', 'requisitions.update', 'lots.view',
            'stock.view', 'issue_requests.view', 'issues.view',
            'reservations.view', 'reservations.create',
        ],
        'purchase_officer' => [
            'dashboard.view',
            'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete', 'supplier_materials.view', 'supplier_materials.create', 'supplier_materials.update', 'supplier_materials.delete', 'materials.view', 'materials.create', 'materials.update', 'material_categories.view', 'colours.view', 'sizes.view', 'units.view', 'unit_conversions.view', 'certifications.view',
            'styles.view', 'orders.view', 'order_plans.view',
            'locations.view', 'requisitions.view', 'requisitions.create', 'requisitions.update', 'requisitions.delete', 'purchase_orders.view', 'purchase_orders.create', 'purchase_orders.update', 'purchase_orders.delete', 'deliveries.view', 'invoices.view', 'invoices.create', 'invoices.update', 'lots.view', 'lots.return',
            'stock.view', 'stock.value', 'stock.alerts',
            'reports.view',
        ],
        'store_manager' => [
            'dashboard.view',
            'materials.view', 'materials.create', 'materials.update', 'material_categories.view', 'material_categories.create', 'material_categories.update', 'colours.view', 'colours.create', 'colours.update', 'sizes.view', 'sizes.create', 'sizes.update', 'units.view', 'units.create', 'units.update', 'unit_conversions.view', 'unit_conversions.create', 'unit_conversions.update', 'certifications.view', 'suppliers.view', 'supplier_materials.view',
            'styles.view', 'orders.view', 'order_plans.view',
            'locations.view', 'locations.create', 'locations.update', 'locations.delete', 'requisitions.view', 'requisitions.create', 'requisitions.update', 'requisitions.approve', 'deliveries.view', 'deliveries.create', 'deliveries.update', 'deliveries.delete', 'deliveries.approve', 'invoices.view', 'lots.view', 'lots.update', 'lots.inspect', 'lots.return',
            'stock.view', 'stock.value', 'stock.alerts', 'stock.transfer', 'stock.import', 'issue_requests.view', 'issue_requests.create', 'issue_requests.update', 'issue_requests.delete', 'issue_requests.approve', 'issues.view', 'issues.create', 'issues.return', 'store_receipts.view', 'store_receipts.create', 'adjustments.view', 'adjustments.create',
            'stock_counts.view', 'stock_counts.create', 'stock_counts.approve', 'reservations.view', 'reservations.create',
            'reports.view',
        ],
        'storekeeper' => [
            'dashboard.view',
            'materials.view', 'material_categories.view', 'colours.view', 'sizes.view', 'units.view', 'unit_conversions.view', 'certifications.view',
            'orders.view', 'order_plans.view',
            'locations.view', 'requisitions.view', 'deliveries.view', 'deliveries.create', 'deliveries.update', 'lots.view', 'lots.update', 'lots.inspect',
            'stock.view', 'issue_requests.view', 'issue_requests.create', 'issue_requests.update', 'issues.view', 'issues.create', 'issues.return', 'store_receipts.view', 'store_receipts.create', 'adjustments.view',
            'stock_counts.view', 'stock_counts.create',
        ],
        'accounts_officer' => [
            'dashboard.view',
            'suppliers.view', 'buyers.view',
            'orders.view',
            'purchase_orders.view', 'deliveries.view', 'invoices.view', 'invoices.create', 'invoices.update', 'invoices.delete',
            'stock.view', 'stock.value',
            'payments.view', 'payments.create', 'payments.reports', 'payments.alerts', 'buyer_invoices.view', 'buyer_invoices.create', 'buyer_invoices.update', 'buyer_invoices.delete', 'payment_methods.view', 'payment_methods.create', 'payment_methods.update',
            'reports.view',
        ],
        'viewer' => ['dashboard.view'],
    ],

    /* Seeded roles that cannot be renamed or deleted (the superadmin role is always protected). */
    'system_roles' => ['admin'],

];
