import type { CrudConfig, CrudField } from './components/CrudPage'
import { CURRENCIES, fromPaisa, toPaisa } from './purchasing/data'

type Option = { id: number; label: string }

/** Choices from `GET <resource>/options`. */
const optionsFrom = (resource: string) => ({ endpoint: `/v1/${resource}/options`, map: (o: Option) => ({ value: o.id, label: o.label }) })

const pick = (name: string, label: string, resource: string, required = true): CrudField => ({ name, label, type: 'select', required, optionsFrom: optionsFrom(resource) })

/** Keys of `store_divisions` in the API's config/inventory.php. */
export const divisions = [
  { value: 'fabric', label: 'Fabric' },
  { value: 'trims', label: 'Trims and accessories' },
  { value: 'packing', label: 'Packing materials' },
  { value: 'finished_goods', label: 'Finished goods' },
  { value: 'scrap', label: 'Scrap and leftovers' },
]

const activeFilter = { name: 'active', label: 'Active', options: [{ value: 'yes', label: 'Active' }, { value: 'no', label: 'Inactive' }] }
const activeField: CrudField = { name: 'active', label: 'Active', type: 'checkbox', initial: true }
const activeColumn = { key: 'active', header: 'Active', render: (r: Record<string, unknown>) => (r.active ? 'Yes' : 'No') }

type Contact = { name: string; role: string | null; phone: string | null; email: string | null }

/** Lines of "name | role | phone | email" to the API's contact list; blank lines are skipped. */
export function parseContacts(text: unknown): Contact[] {
  return String(text ?? '')
    .split('\n')
    .map((line) => line.split('|').map((p) => p.trim()))
    .filter((p) => p[0])
    .map(([name, role, phone, email]) => ({ name, role: role || null, phone: phone || null, email: email || null }))
}

function party(key: 'buyers' | 'suppliers', title: string, noun: string, extra: Partial<CrudConfig> = {}): CrudConfig {
  const { fields: more = [], ...rest } = extra

  return {
    key,
    path: `/${key}`,
    title,
    noun,
    endpoint: `/v1/${key}`,
    search: true,
    filters: [activeFilter],
    csv: { export: true, import: ['code', 'name', 'country', 'contact_person', 'phone', 'email', 'address'] },
    rowLabel: (r) => String(r.name),
    columns: [
      { key: 'code', header: 'Code', sortable: true },
      { key: 'name', header: 'Name', sortable: true },
      { key: 'country', header: 'Country', sortable: true },
      { key: 'contact_person', header: 'Contact' },
      { key: 'phone', header: 'Phone' },
      activeColumn,
    ],
    fields: [
      { name: 'code', label: 'Code', required: true },
      { name: 'name', label: 'Name', required: true },
      { name: 'country', label: 'Country' },
      { name: 'contact_person', label: 'Contact person' },
      { name: 'phone', label: 'Phone' },
      { name: 'email', label: 'Email' },
      { name: 'address', label: 'Address', type: 'textarea' },
      activeField,
      ...more,
    ],
    ...rest,
  }
}

function lookup(key: string, title: string, noun: string, columns: CrudConfig['columns'], fields: CrudField[], extra: Partial<CrudConfig> = {}): CrudConfig {
  const path = `/${key.replace(/_/g, '-')}`

  return { key, path, title, noun, endpoint: `/v1${path}`, search: true, columns, fields, rowLabel: (r) => String(r.name ?? ''), ...extra }
}

const name: CrudField = { name: 'name', label: 'Name', required: true }
const nameColumn = { key: 'name', header: 'Name', sortable: true }

export const masterData: CrudConfig[] = [
  {
    key: 'materials',
    path: '/materials',
    title: 'Materials',
    noun: 'Material',
    endpoint: '/v1/materials',
    search: true,
    filters: [{ name: 'material_category_id', label: 'Category', optionsEndpoint: '/v1/material-categories/options' }, activeFilter],
    csv: { export: true, import: ['code', 'name', 'category', 'unit', 'colour', 'size', 'description', 'reorder_level'] },
    rowLabel: (r) => String(r.name),
    columns: [
      { key: 'code', header: 'Code', sortable: true },
      nameColumn,
      { key: 'category', header: 'Category' },
      { key: 'colour', header: 'Colour' },
      { key: 'size', header: 'Size' },
      { key: 'unit', header: 'Unit' },
      { key: 'reorder_level', header: 'Reorder level' },
      activeColumn,
    ],
    fields: [
      { name: 'code', label: 'Code', required: true },
      name,
      pick('material_category_id', 'Category', 'material-categories'),
      pick('unit_id', 'Stock unit', 'units'),
      pick('colour_id', 'Colour', 'colours', false),
      pick('size_id', 'Size', 'sizes', false),
      { name: 'description', label: 'Description', type: 'textarea', hint: 'Composition, weight, width and similar.' },
      // Text, not number: quantities are exact decimals and must not pass through a float.
      { name: 'reorder_level', label: 'Reorder level', hint: 'In the stock unit, up to 4 decimals.' },
      activeField,
    ],
  },
  party('suppliers', 'Suppliers', 'Supplier', {
    attachments: 'supplier',
    fields: [
      { name: 'currency', label: 'Currency', type: 'select', required: true, initial: 'BDT', options: CURRENCIES },
      { name: 'payment_terms_days', label: 'Payment terms (days)', type: 'number', clearable: true },
      { name: 'lead_time_days', label: 'Lead time (days)', type: 'number', clearable: true },
      { name: 'tax_number', label: 'Tax or BIN number' },
      { name: 'credit_limit', label: 'Credit limit (৳)' },
      { name: 'bank_details', label: 'Bank details', type: 'textarea' },
      { name: 'contacts_text', label: 'Other contacts', type: 'textarea', hint: 'One per line: name | role | phone | email' },
    ],
    toForm: (r) => ({
      ...r,
      credit_limit: r.credit_limit == null ? '' : fromPaisa(r.credit_limit),
      contacts_text: ((r.contacts ?? []) as Contact[]).map((c) => [c.name, c.role, c.phone, c.email].map((v) => v ?? '').join(' | ').replace(/( \| )+$/, '')).join('\n'),
    }),
    toPayload: ({ contacts_text, credit_limit, ...body }) => ({
      ...body,
      credit_limit: credit_limit == null ? null : toPaisa(credit_limit),
      contacts: parseContacts(contacts_text),
    }),
  }),
  lookup(
    'supplier_materials',
    'Supplier catalogue',
    'Catalogue line',
    [
      { key: 'supplier', header: 'Supplier' },
      { key: 'material_code', header: 'Code' },
      { key: 'material', header: 'Material' },
      { key: 'quality', header: 'Quality', sortable: true },
      { key: 'certification', header: 'Certification' },
    ],
    [pick('supplier_id', 'Supplier', 'suppliers'), pick('material_id', 'Material', 'materials'), { name: 'quality', label: 'Quality' }, pick('certification_id', 'Certification', 'certifications', false)],
    {
      filters: [{ name: 'supplier_id', label: 'Supplier', optionsEndpoint: '/v1/suppliers/options' }],
      csv: { export: true, import: ['supplier', 'material', 'quality', 'certification'] },
      rowLabel: (r) => `${String(r.supplier)}: ${String(r.material)}`,
    },
  ),
  party('buyers', 'Buyers', 'Buyer'),
  lookup(
    'material_categories',
    'Material categories',
    'Category',
    [nameColumn, { key: 'division', header: 'Store division', sortable: true, render: (r) => divisions.find((d) => d.value === r.division)?.label ?? String(r.division) }],
    [name, { name: 'division', label: 'Store division', type: 'select', required: true, options: divisions }],
    { filters: [{ name: 'division', label: 'Division', options: divisions }] },
  ),
  lookup('colours', 'Colours', 'Colour', [nameColumn, { key: 'code', header: 'Colour code', sortable: true }], [name, { name: 'code', label: 'Colour code', hint: 'For example a Pantone number.' }]),
  lookup('sizes', 'Sizes', 'Size', [nameColumn, { key: 'sort', header: 'Order', sortable: true }], [name, { name: 'sort', label: 'Order', type: 'number', hint: 'Smaller numbers come first (S before M).' }]),
  lookup(
    'units',
    'Units',
    'Unit',
    [{ key: 'code', header: 'Code', sortable: true }, nameColumn],
    [{ name: 'code', label: 'Code', required: true, hint: 'Short form, such as pcs or m.' }, name],
  ),
  lookup(
    'unit_conversions',
    'Unit conversions',
    'Conversion',
    [{ key: 'from', header: 'One' }, { key: 'factor', header: 'Equals', sortable: true }, { key: 'to', header: 'Of' }],
    [pick('from_unit_id', 'One', 'units'), { name: 'factor', label: 'Equals', required: true, hint: 'Up to 6 decimals.' }, pick('to_unit_id', 'Of this unit', 'units')],
    { search: false, rowLabel: (r) => `${String(r.from)} to ${String(r.to)}` },
  ),
  lookup('certifications', 'Certifications', 'Certification', [nameColumn, activeColumn], [name, activeField], { filters: [activeFilter] }),
]
