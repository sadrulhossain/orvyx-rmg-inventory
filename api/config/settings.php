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
    ],

];
