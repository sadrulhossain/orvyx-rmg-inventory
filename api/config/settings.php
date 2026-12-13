<?php

/*
|--------------------------------------------------------------------------
| Settings
|--------------------------------------------------------------------------
|
| The only place settings are declared: key => definition. A definition has
|   type    string|text|email|boolean|integer|json|image|secret
|   default value used until the setting is edited (never stored just to hold it)
|   rules   Laravel validation rules for the value (PATCH sends only changed keys)
|   nested  rules for sub-keys of a json value, e.g. 'hours.*.closed'
|   public  true = included in GET /public/settings (secrets can never be public)
| Types: `image` settings are changed only through their upload endpoint; `secret`
| settings are stored encrypted, write-only (the API says whether one is set, never its value).
|
*/

return [

    'settings' => [
        'site_name' => ['type' => 'string', 'default' => 'RMG Inventory', 'public' => true, 'rules' => ['required', 'string', 'max:120']],
        'logo' => ['type' => 'image', 'default' => null, 'public' => true],
        'favicon' => ['type' => 'image', 'default' => null, 'public' => true],
        'address' => ['type' => 'text', 'default' => null, 'public' => true, 'rules' => ['nullable', 'string', 'max:500']],
        'phone' => ['type' => 'string', 'default' => null, 'public' => true, 'rules' => ['nullable', 'string', 'max:40']],
        'email' => ['type' => 'email', 'default' => null, 'public' => true, 'rules' => ['nullable', 'email', 'max:255']],

        // Approval routing (App\Support\Approvals). A limit is in paisa (100 = 1 taka); above it the senior role must
        // approve. No limit means the module's approve permission is enough.
        'approval_requisition_limit' => ['type' => 'integer', 'default' => null, 'rules' => ['nullable', 'integer', 'min:0', 'max:9999999999999']],
        'approval_requisition_role' => ['type' => 'string', 'default' => 'general_manager', 'rules' => ['nullable', 'string', 'exists:roles,name']],
        'approval_purchase_order_limit' => ['type' => 'integer', 'default' => null, 'rules' => ['nullable', 'integer', 'min:0', 'max:9999999999999']],
        'approval_purchase_order_role' => ['type' => 'string', 'default' => 'general_manager', 'rules' => ['nullable', 'string', 'exists:roles,name']],
        'approval_adjustment_limit' => ['type' => 'integer', 'default' => null, 'rules' => ['nullable', 'integer', 'min:0', 'max:9999999999999']],
        'approval_adjustment_role' => ['type' => 'string', 'default' => 'general_manager', 'rules' => ['nullable', 'string', 'exists:roles,name']],
        'approval_stock_count_limit' => ['type' => 'integer', 'default' => null, 'rules' => ['nullable', 'integer', 'min:0', 'max:9999999999999']],
        'approval_stock_count_role' => ['type' => 'string', 'default' => 'general_manager', 'rules' => ['nullable', 'string', 'exists:roles,name']],

        // Backups (App\Support\Backups): days of backups to keep. The folder is BACKUP_PATH (config/backup.php).
        'backup_retention_days' => ['type' => 'integer', 'default' => 14, 'rules' => ['required', 'integer', 'min:1', 'max:3650']],
    ],

];
