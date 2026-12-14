import { Link } from 'react-router'
import { useAuth } from '../auth/store'
import { CrudPage, type CrudConfig, type CrudField, type Row } from '../components/CrudPage'
import { Icon } from '../components/Icon'
import { INVOICE_STATUSES } from '../accounts/data'
import { today, type Option } from '../merch/data'
import { CURRENCIES, DELIVERY_STATUSES, DIVISIONS, fromPaisa, INSPECTION_RESULTS, labelOf, money, OWNERSHIP, PO_STATUSES, qty, REQUISITION_STATUSES, toPaisa } from './data'

const optionsFrom = (resource: string) => ({ endpoint: `/v1/${resource}/options`, map: (o: Option) => ({ value: o.id, label: o.label }) })
const pick = (name: string, label: string, resource: string, required = true): CrudField => ({ name, label, type: 'select', required, optionsFrom: optionsFrom(resource) })
const open = (path: string, text: unknown) => (
  <Link className="text-link underline" to={path}>
    {String(text)}
  </Link>
)
const drafts = (r: Row) => r.status === 'draft'

export const purchasing: CrudConfig[] = [
  {
    key: 'requisitions',
    path: '/requisitions',
    title: 'Requisitions',
    noun: 'Requisition',
    endpoint: '/v1/requisitions',
    search: true,
    filters: [{ name: 'status', label: 'Status', options: REQUISITION_STATUSES }],
    rowLabel: (r) => String(r.number),
    rowCanEdit: drafts,
    rowCanDelete: drafts,
    columns: [
      { key: 'number', header: 'Requisition', sortable: true, render: (r) => open(`/requisitions/${r.id}`, r.number) },
      { key: 'order', header: 'Order' },
      { key: 'needed_by', header: 'Needed by', sortable: true },
      { key: 'requested_by', header: 'Requested by' },
      { key: 'status', header: 'Status', render: (r) => labelOf(REQUISITION_STATUSES, r.status) },
    ],
    fields: [
      pick('order_id', 'For order', 'orders', false),
      { name: 'from_order', label: "Start with the order's required materials", type: 'checkbox', when: (values, row) => row === null && Boolean(values.order_id) },
      { name: 'needed_by', label: 'Needed by', type: 'date' },
      { name: 'note', label: 'Note', type: 'textarea' },
    ],
  },
  {
    key: 'purchase_orders',
    path: '/purchase-orders',
    title: 'Purchase orders',
    noun: 'Purchase order',
    endpoint: '/v1/purchase-orders',
    search: true,
    filters: [
      { name: 'status', label: 'Status', options: PO_STATUSES },
      { name: 'supplier_id', label: 'Supplier', optionsEndpoint: '/v1/suppliers/options' },
    ],
    rowLabel: (r) => String(r.number),
    rowCanEdit: drafts,
    rowCanDelete: drafts,
    columns: [
      { key: 'number', header: 'Purchase order', sortable: true, render: (r) => open(`/purchase-orders/${r.id}`, r.number) },
      { key: 'supplier', header: 'Supplier' },
      { key: 'order', header: 'For order' },
      { key: 'order_date', header: 'Ordered', sortable: true },
      { key: 'expected_date', header: 'Expected', sortable: true },
      { key: 'status', header: 'Status', render: (r) => labelOf(PO_STATUSES, r.status) },
    ],
    fields: [
      pick('supplier_id', 'Supplier', 'suppliers'),
      pick('order_id', 'For order', 'orders', false),
      { name: 'order_date', label: 'Order date', type: 'date', required: true, initial: today() },
      { name: 'expected_date', label: 'Expected delivery', type: 'date' },
      { name: 'ownership', label: 'Ownership', type: 'select', required: true, initial: 'own', options: OWNERSHIP.filter((o) => o.value !== 'free_issue') },
      { name: 'currency', label: 'Currency', type: 'select', required: true, initial: 'BDT', options: CURRENCIES },
      { name: 'exchange_rate', label: 'Exchange rate (৳ for 1 unit)', type: 'number', hint: 'Needed when the currency is not BDT; stock is valued in BDT at this rate.', when: (v) => v.currency !== 'BDT' },
      { name: 'payment_terms_days', label: 'Payment terms (days)', type: 'number', clearable: true },
      { name: 'note', label: 'Note', type: 'textarea' },
    ],
  },
  {
    // Created on its own page (CheckInPage), never edited: a wrong pending one is deleted and entered again.
    key: 'deliveries',
    path: '/deliveries',
    title: 'Check-in',
    noun: 'Check-in',
    endpoint: '/v1/deliveries',
    search: true,
    canCreate: false,
    filters: [{ name: 'status', label: 'Status', options: DELIVERY_STATUSES }],
    rowLabel: (r) => String(r.number),
    rowCanEdit: () => false,
    rowCanDelete: (r) => r.status === 'pending',
    columns: [
      { key: 'number', header: 'Check-in', sortable: true, render: (r) => open(`/deliveries/${r.id}`, r.number) },
      { key: 'supplier', header: 'From', render: (r) => String(r.supplier ?? `${r.buyer} (free issue)`) },
      { key: 'purchase_order', header: 'Purchase order' },
      { key: 'challan_number', header: 'Challan' },
      { key: 'received_date', header: 'Received', sortable: true },
      { key: 'status', header: 'Status', render: (r) => labelOf(DELIVERY_STATUSES, r.status) },
    ],
    fields: [],
  },
  {
    key: 'invoices',
    path: '/invoices',
    title: 'Supplier invoices',
    noun: 'Invoice',
    endpoint: '/v1/invoices',
    search: true,
    filters: [{ name: 'supplier_id', label: 'Supplier', optionsEndpoint: '/v1/suppliers/options' }],
    attachments: 'invoice',
    rowLabel: (r) => String(r.number),
    columns: [
      { key: 'number', header: 'Invoice', sortable: true },
      { key: 'supplier', header: 'Supplier' },
      { key: 'invoice_date', header: 'Date', sortable: true },
      { key: 'amount', header: 'Amount', sortable: true, render: (r) => money(r.amount, String(r.currency)) },
      { key: 'currency', header: 'Currency' },
      { key: 'due_date', header: 'Due', sortable: true },
      { key: 'balance', header: 'To be paid', render: (r) => money(r.balance, String(r.currency)) },
      { key: 'status', header: 'Payment', render: (r) => labelOf(INVOICE_STATUSES, r.status) },
      { key: 'deliveries', header: 'Check-ins' },
    ],
    fields: [
      pick('supplier_id', 'Supplier', 'suppliers'),
      { name: 'number', label: 'Invoice number', required: true },
      { name: 'invoice_date', label: 'Invoice date', type: 'date', required: true, initial: today() },
      { name: 'due_date', label: 'Due date', type: 'date' },
      { name: 'currency', label: 'Currency', type: 'select', required: true, initial: 'BDT', options: CURRENCIES },
      { name: 'amount', label: 'Amount, tax included', required: true },
      { name: 'tax_amount', label: 'Tax in the amount', initial: '0.00' },
    ],
    toForm: (r) => ({ ...r, amount: fromPaisa(r.amount), tax_amount: fromPaisa(r.tax_amount) }),
    toPayload: (body) => ({ ...body, amount: toPaisa(body.amount), tax_amount: toPaisa(body.tax_amount) }),
  },
  {
    key: 'lots',
    path: '/lots',
    title: 'Lots',
    noun: 'Lot',
    endpoint: '/v1/lots',
    search: true,
    canCreate: false,
    canDelete: false,
    rowCanEdit: () => false,
    filters: [
      { name: 'inspection', label: 'Inspection', options: [{ value: 'none', label: 'Not inspected' }, ...INSPECTION_RESULTS] },
      { name: 'material_id', label: 'Material', optionsEndpoint: '/v1/materials/options' },
    ],
    labels: (r) => ({ code: String(r.number), title: String(r.number), lines: [`${r.material_code} - ${r.material}`] }),
    columns: [
      { key: 'number', header: 'Lot', sortable: true, render: (r) => open(`/lots/${r.id}`, r.number) },
      { key: 'material', header: 'Material', render: (r) => `${r.material_code} - ${r.material}` },
      { key: 'balance', header: 'In stock', render: (r) => `${qty(r.balance)} ${r.unit}` },
      { key: 'shade_lot', header: 'Shade lot' },
      { key: 'supplier', header: 'Supplier' },
      { key: 'received_date', header: 'Received', sortable: true },
      { key: 'inspection_result', header: 'Inspection', render: (r) => (r.inspection_result ? labelOf(INSPECTION_RESULTS, r.inspection_result) : '-') },
    ],
    fields: [],
  },
  {
    key: 'locations',
    path: '/locations',
    title: 'Locations',
    noun: 'Location',
    endpoint: '/v1/locations',
    search: true,
    filters: [{ name: 'division', label: 'Division', options: DIVISIONS }],
    rowLabel: (r) => String(r.code),
    columns: [
      { key: 'code', header: 'Code', sortable: true },
      { key: 'name', header: 'Name', sortable: true },
      { key: 'division', header: 'Division', sortable: true, render: (r) => labelOf(DIVISIONS, r.division) },
      { key: 'active', header: 'Active', render: (r) => (r.active ? 'Yes' : 'No') },
    ],
    fields: [
      { name: 'code', label: 'Code', required: true },
      { name: 'name', label: 'Name', required: true },
      { name: 'division', label: 'Store division', type: 'select', required: true, options: DIVISIONS },
      { name: 'active', label: 'Active', type: 'checkbox', initial: true },
    ],
  },
]

/** The check-in list with the way in to a new one. */
export function DeliveriesPage({ config }: { config: CrudConfig }) {
  const canCreate = useAuth((s) => s.can)('deliveries.create')

  return (
    <div className="space-y-3">
      {canCreate && (
        <div className="flex justify-end">
          <Link to="/deliveries/new" className="btn btn-primary">
            <Icon name="plus" className="size-[18px]" />
            <span>New check-in</span>
          </Link>
        </div>
      )}
      <CrudPage config={config} />
    </div>
  )
}
