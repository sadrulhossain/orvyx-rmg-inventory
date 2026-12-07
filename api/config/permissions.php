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
            'dashboard.view',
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
        ],
        'general_manager' => [
            'dashboard.view',
            'units.view', 'unit_conversions.view', 'material_categories.view', 'colours.view', 'sizes.view', 'certifications.view', 'materials.view', 'buyers.view', 'suppliers.view', 'supplier_materials.view',
            'styles.view', 'orders.view', 'order_plans.view',
        ],
        'merchandiser' => [
            'dashboard.view',
            'buyers.view', 'buyers.create', 'buyers.update', 'buyers.delete', 'colours.view', 'colours.create', 'colours.update', 'sizes.view', 'sizes.create', 'sizes.update', 'materials.view', 'material_categories.view', 'units.view', 'unit_conversions.view', 'certifications.view', 'suppliers.view', 'supplier_materials.view',
            'styles.view', 'styles.create', 'styles.update', 'styles.delete',
            'orders.view', 'orders.create', 'orders.update', 'orders.delete',
            'order_plans.view', 'order_plans.update',
        ],
        'purchase_officer' => [
            'dashboard.view',
            'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete', 'supplier_materials.view', 'supplier_materials.create', 'supplier_materials.update', 'supplier_materials.delete', 'materials.view', 'materials.create', 'materials.update', 'material_categories.view', 'colours.view', 'sizes.view', 'units.view', 'unit_conversions.view', 'certifications.view',
            'styles.view', 'orders.view', 'order_plans.view',
        ],
        'store_manager' => [
            'dashboard.view',
            'materials.view', 'materials.create', 'materials.update', 'material_categories.view', 'material_categories.create', 'material_categories.update', 'colours.view', 'colours.create', 'colours.update', 'sizes.view', 'sizes.create', 'sizes.update', 'units.view', 'units.create', 'units.update', 'unit_conversions.view', 'unit_conversions.create', 'unit_conversions.update', 'certifications.view', 'suppliers.view', 'supplier_materials.view',
            'styles.view', 'orders.view', 'order_plans.view',
        ],
        'storekeeper' => [
            'dashboard.view',
            'materials.view', 'material_categories.view', 'colours.view', 'sizes.view', 'units.view', 'unit_conversions.view', 'certifications.view',
            'orders.view', 'order_plans.view',
        ],
        'accounts_officer' => [
            'dashboard.view',
            'suppliers.view', 'buyers.view',
            'orders.view',
        ],
        'viewer' => ['dashboard.view'],
    ],

    /* Seeded roles that cannot be renamed or deleted (the superadmin role is always protected). */
    'system_roles' => ['admin'],

];
