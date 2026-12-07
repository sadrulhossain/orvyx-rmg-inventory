import { Link } from 'react-router'
import type { CrudConfig, CrudField } from '../components/CrudPage'
import { ORDER_STATUSES, PACKING_METHODS, statusLabel, today, type Option } from './data'

const optionsFrom = (resource: string) => ({ endpoint: `/v1/${resource}/options`, map: (o: Option) => ({ value: o.id, label: o.label }) })
const pick = (name: string, label: string, resource: string, required = true): CrudField => ({ name, label, type: 'select', required, optionsFrom: optionsFrom(resource) })
const open = (path: string, text: unknown) => (
  <Link className="text-link underline" to={path}>
    {String(text)}
  </Link>
)

/** The order's header fields, used by the list's create/edit form. */
export const orderFields: CrudField[] = [
  { name: 'number', label: 'Order number', required: true },
  pick('buyer_id', 'Buyer', 'buyers'),
  { ...pick('style_id', 'Style', 'styles'), hint: "The style's bill of materials is copied into the order." },
  { name: 'buyer_reference', label: "Buyer's reference" },
  { name: 'order_date', label: 'Order date', type: 'date', required: true, initial: today() },
  { name: 'ship_date', label: 'Ship date', type: 'date' },
  { name: 'certification_ids', label: 'Certifications needed', type: 'checkgroup', optionsFrom: optionsFrom('certifications') },
  { name: 'packing_method', label: 'Packing method', type: 'select', options: PACKING_METHODS },
  // Text, not number: a cleared box must reach the API as empty.
  { name: 'pieces_per_carton', label: 'Pieces per carton' },
  { name: 'packing_notes', label: 'Packing notes', type: 'textarea' },
  { name: 'notes', label: 'Notes', type: 'textarea' },
]

export const merchandising: CrudConfig[] = [
  {
    key: 'orders',
    path: '/orders',
    title: 'Orders',
    noun: 'Order',
    endpoint: '/v1/orders',
    search: true,
    filters: [
      { name: 'status', label: 'Status', options: ORDER_STATUSES },
      { name: 'buyer_id', label: 'Buyer', optionsEndpoint: '/v1/buyers/options' },
    ],
    rowLabel: (r) => String(r.number),
    rowCanEdit: (r) => Array.isArray(r.next_statuses) && r.next_statuses.length > 0,
    rowCanDelete: (r) => r.status === 'draft' || r.status === 'cancelled',
    columns: [
      { key: 'number', header: 'Order', sortable: true, render: (r) => open(`/orders/${r.id}`, r.number) },
      { key: 'buyer', header: 'Buyer' },
      { key: 'style', header: 'Style' },
      { key: 'total_quantity', header: 'Pieces' },
      { key: 'order_date', header: 'Ordered', sortable: true },
      { key: 'ship_date', header: 'Ships', sortable: true },
      { key: 'status', header: 'Status', render: (r) => statusLabel(r.status) },
    ],
    fields: orderFields,
  },
  {
    key: 'styles',
    path: '/styles',
    title: 'Styles',
    noun: 'Style',
    endpoint: '/v1/styles',
    search: true,
    filters: [{ name: 'buyer_id', label: 'Buyer', optionsEndpoint: '/v1/buyers/options' }],
    rowLabel: (r) => String(r.code),
    columns: [
      { key: 'code', header: 'Style', sortable: true, render: (r) => open(`/styles/${r.id}`, r.code) },
      { key: 'name', header: 'Name', sortable: true },
      { key: 'buyer', header: 'Buyer' },
      { key: 'bom_lines_count', header: 'Materials' },
      { key: 'active', header: 'Active', render: (r) => (r.active ? 'Yes' : 'No') },
    ],
    fields: [
      { name: 'code', label: 'Style code', required: true },
      { name: 'name', label: 'Name', required: true },
      pick('buyer_id', 'Buyer', 'buyers', false),
      { name: 'description', label: 'Description', type: 'textarea' },
      { name: 'active', label: 'Active', type: 'checkbox', initial: true },
    ],
  },
]
