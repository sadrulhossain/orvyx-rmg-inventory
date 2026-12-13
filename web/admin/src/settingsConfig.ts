import type { FieldType } from './components/FormField'

export interface SettingsField {
  /** Dot path into the settings object: `phone`, `a.b.c`. */
  name: string
  label: string
  type?: Extract<FieldType, 'text' | 'textarea' | 'checkbox'>
  required?: boolean
  hint?: string
}

/** An uploaded image kept by its own endpoint (`POST|DELETE /v1/settings/<name>`), not by the PATCH form. */
export interface SettingsImage {
  name: string
  /** Tailwind size classes for the preview of the current image. */
  preview?: string
  label: string
  hint: string
  /** Also accept an .ico file. */
  ico?: boolean
}

export interface SettingsTab {
  id: string
  label: string
  fields: SettingsField[]
  images?: SettingsImage[]
}

/** The singleton screen: one record, one form, fields grouped into tabs. Edit-only, gated by settings.view / settings.update. */
export interface SingletonConfig {
  key: string
  path: string
  title: string
  endpoint: string
  tabs: SettingsTab[]
}

export const settings: SingletonConfig = {
  key: 'settings',
  path: '/settings',
  title: 'Settings',
  endpoint: '/v1/settings',
  tabs: [
    {
      id: 'general',
      label: 'General',
      images: [
        { name: 'logo', preview: 'max-h-24', label: 'Site logo', hint: 'Shown in this admin and wherever the site name is displayed. JPEG, PNG or WebP; a wide transparent PNG works best. Until you upload one, the built-in logo is shown.' },
        { name: 'favicon', preview: 'size-16', label: 'Favicon', hint: 'The small icon in the browser tab. An .ico or a square PNG (at least 64 x 64 px). Until you upload one, the built-in icon is shown.', ico: true },
      ],
      fields: [
        { name: 'site_name', label: 'Site name', required: true },
      ],
    },
    {
      id: 'contact',
      label: 'Contact',
      fields: [
        { name: 'address', label: 'Address', type: 'textarea' },
        { name: 'phone', label: 'Phone' },
        { name: 'email', label: 'Email' },
      ],
    },
    {
      id: 'approvals',
      label: 'Approvals',
      fields: [
        ...(['requisition', 'purchase_order', 'adjustment', 'stock_count'] as const).flatMap((kind) => {
          const name = { requisition: 'Requisitions', purchase_order: 'Purchase orders', adjustment: 'Stock adjustments', stock_count: 'Stock-count variances' }[kind]

          return [
            { name: `approval_${kind}_limit`, label: `${name}: limit in paisa`, hint: 'Above this amount the senior role must approve (100 paisa = 1 taka). Leave empty for no limit.' },
            { name: `approval_${kind}_role`, label: `${name}: senior role`, hint: 'The role name, for example general_manager.' },
          ]
        }),
      ],
    },
    {
      id: 'backups',
      label: 'Backups',
      fields: [{ name: 'backup_retention_days', label: 'Days to keep backups', required: true, hint: 'Older backups are removed each time a backup is made.' }],
    },
  ],
}

/** The API keys the form owns (the top-level part of each field path). */
export function settingsKeys(config: SingletonConfig): string[] {
  const keys = config.tabs.flatMap((tab) => tab.fields).map((f) => f.name.split('.')[0]!)

  return [...new Set(keys)]
}
