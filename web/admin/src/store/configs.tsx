import { Link } from 'react-router'
import { api } from '../api'
import { CrudPage, type CrudConfig, type CrudField } from '../components/CrudPage'
import { Icon } from '../components/Icon'
import { today, type Option } from '../merch/data'
import { DIVISIONS, labelOf, money, OWNERSHIP, qty } from '../purchasing/data'
import { ADJUSTMENT_STATUSES, ADJUSTMENT_TYPES, DESTINATIONS, ISSUE_REQUEST_STATUSES, MOVEMENTS } from './data'

const pick = (name: string, label: string, resource: string, required = true): CrudField => ({
  name,
  label,
  type: 'select',
  required,
  optionsFrom: { endpoint: `/v1/${resource}/options`, map: (o: Option) => ({ value: o.id, label: o.label }) },
})
const open = (path: string, text: unknown) => (
  <Link className="text-link underline" to={path}>
    {String(text)}
  </Link>
)
const decide = (id: unknown, status: string, reason?: string) => api.request('PATCH', `/v1/adjustments/${id}/status`, { body: { status, reason } })

/** Read-only: a movement is never edited, only followed by another one. */
export const ledger: CrudConfig = {
  key: 'stock',
  path: '/stock-ledger',
  title: 'Stock ledger',
  noun: 'Entry',
  endpoint: '/v1/stock-entries',
  canCreate: false,
  canDelete: false,
  rowCanEdit: () => false,
  csv: { export: true },
  filters: [
    { name: 'type', label: 'Movement', options: MOVEMENTS },
    { name: 'material_id', label: 'Material', optionsEndpoint: '/v1/materials/options' },
    { name: 'location_id', label: 'Location', optionsEndpoint: '/v1/locations/options' },
  ],
  columns: [
    { key: 'entry_date', header: 'Date', sortable: true },
    { key: 'type', header: 'Movement', render: (r) => labelOf(MOVEMENTS, r.type) },
    { key: 'material', header: 'Material', render: (r) => `${r.material_code} - ${r.material}` },
    { key: 'lot', header: 'Lot', render: (r) => open(`/lots/${r.lot_id}`, r.lot) },
    { key: 'location', header: 'Location' },
    { key: 'order', header: 'Order' },
    { key: 'ownership', header: 'Owner', render: (r) => labelOf(OWNERSHIP, r.ownership) },
    { key: 'quantity', header: 'Quantity', render: (r) => `${qty(r.quantity)} ${r.unit}` },
  ],
  fields: [],
}

export const store: CrudConfig[] = [
  {
    key: 'stock',
    path: '/stock',
    title: 'Stock',
    noun: 'Material',
    endpoint: '/v1/stock',
    search: true,
    canCreate: false,
    canDelete: false,
    rowCanEdit: () => false,
    csv: {
      export: true,
      import: ['material', 'location', 'quantity', 'unit_price', 'date', 'ownership', 'order', 'shade_lot', 'certification', 'certificate_number'],
      importPermission: 'stock.import',
    },
    filters: [
      { name: 'division', label: 'Division', options: DIVISIONS },
      {
        name: 'level',
        label: 'Level',
        options: [
          { value: 'in_stock', label: 'In stock' },
          { value: 'low', label: 'Below reorder level' },
        ],
      },
    ],
    columns: [
      { key: 'code', header: 'Code', sortable: true },
      { key: 'name', header: 'Material', sortable: true },
      { key: 'division', header: 'Division', render: (r) => labelOf(DIVISIONS, r.division) },
      { key: 'balance', header: 'In stock', render: (r) => `${qty(r.balance)} ${r.unit}` },
      { key: 'reorder_level', header: 'Reorder level', render: (r) => (r.reorder_level ? `${qty(r.reorder_level)}${r.low ? ' (low)' : ''}` : '-') },
      // Sent only to users who may see value.
      { key: 'value', header: 'Value', render: (r) => (r.value === undefined ? '-' : money(r.value)) },
    ],
    fields: [],
  },
  {
    key: 'issue_requests',
    path: '/issue-requests',
    title: 'Issue requests',
    noun: 'Issue request',
    endpoint: '/v1/issue-requests',
    search: true,
    filters: [{ name: 'status', label: 'Status', options: ISSUE_REQUEST_STATUSES }],
    rowLabel: (r) => String(r.number),
    rowCanEdit: (r) => r.status === 'draft',
    rowCanDelete: (r) => r.status === 'draft',
    columns: [
      { key: 'number', header: 'Request', sortable: true, render: (r) => open(`/issue-requests/${r.id}`, r.number) },
      { key: 'destination', header: 'To', render: (r) => `${labelOf(DESTINATIONS, r.destination_type)}: ${r.destination}` },
      { key: 'order', header: 'Order' },
      { key: 'needed_by', header: 'Needed by', sortable: true },
      { key: 'requested_by', header: 'Requested by' },
      { key: 'status', header: 'Status', render: (r) => labelOf(ISSUE_REQUEST_STATUSES, r.status) },
    ],
    fields: [
      { name: 'destination_type', label: 'Issue to', type: 'select', required: true, initial: 'section', options: DESTINATIONS },
      { name: 'destination', label: 'Section, office or receiver', required: true },
      { ...pick('order_id', 'For order', 'orders', false), hint: 'Required for a section.' },
      { name: 'needed_by', label: 'Needed by', type: 'date' },
      { name: 'note', label: 'Note', type: 'textarea' },
    ],
  },
  {
    // Made from an approved request, so there is nothing to create or edit here.
    key: 'issues',
    path: '/issues',
    title: 'Issues',
    noun: 'Issue',
    endpoint: '/v1/issues',
    search: true,
    canCreate: false,
    canDelete: false,
    rowCanEdit: () => false,
    filters: [{ name: 'destination_type', label: 'Issued to', options: DESTINATIONS }],
    columns: [
      { key: 'number', header: 'Issue note', sortable: true, render: (r) => open(`/issues/${r.id}`, r.number) },
      { key: 'issued_date', header: 'Date', sortable: true },
      { key: 'destination', header: 'To', render: (r) => `${labelOf(DESTINATIONS, r.destination_type)}: ${r.destination}` },
      { key: 'order', header: 'Order' },
      { key: 'request', header: 'Request' },
      { key: 'issued_by', header: 'Issued by' },
    ],
    fields: [],
  },
  {
    key: 'store_receipts',
    path: '/store-receipts',
    title: 'Finished goods and scrap',
    noun: 'Receipt',
    endpoint: '/v1/store-receipts',
    search: true,
    canDelete: false,
    rowCanEdit: () => false,
    columns: [
      { key: 'number', header: 'Receipt', sortable: true },
      { key: 'received_date', header: 'Date', sortable: true },
      { key: 'material', header: 'Item', render: (r) => `${r.material_code} - ${r.material}` },
      { key: 'quantity', header: 'Quantity', render: (r) => `${qty(r.quantity)} ${r.unit}` },
      { key: 'lot', header: 'Lot', render: (r) => open(`/lots/${r.lot_id}`, r.lot) },
      { key: 'location', header: 'Location' },
      { key: 'order', header: 'Order' },
      { key: 'source', header: 'From' },
    ],
    fields: [
      { ...pick('material_id', 'Item', 'materials'), hint: 'A material in a finished goods or scrap category.' },
      { name: 'quantity', label: 'Quantity', required: true },
      pick('location_id', 'Location', 'locations'),
      { name: 'source', label: 'Handed in by (section)', required: true },
      pick('order_id', 'Order', 'orders', false),
      { name: 'received_date', label: 'Date', type: 'date', required: true, initial: today() },
      { name: 'note', label: 'Note', type: 'textarea' },
    ],
  },
  {
    // Recorded on the lot's page; approved or rejected here.
    key: 'adjustments',
    path: '/adjustments',
    title: 'Adjustments',
    noun: 'Adjustment',
    endpoint: '/v1/adjustments',
    search: true,
    canCreate: false,
    canDelete: false,
    rowCanEdit: () => false,
    filters: [{ name: 'status', label: 'Status', options: ADJUSTMENT_STATUSES }],
    rowActions: [
      { label: 'Approve', icon: 'check', permission: 'adjustments.approve', show: (r) => r.status === 'submitted', confirm: (r) => `Approve ${r.number}? Stock changes at once.`, run: (r) => decide(r.id, 'approved'), done: 'Approved' },
      { label: 'Reject', icon: 'x', permission: 'adjustments.approve', show: (r) => r.status === 'submitted', reason: (r) => `Reason for rejecting ${r.number}:`, run: (r, reason) => decide(r.id, 'rejected', reason), done: 'Rejected' },
    ],
    columns: [
      { key: 'number', header: 'Adjustment', sortable: true },
      { key: 'adjusted_date', header: 'Date', sortable: true },
      { key: 'type', header: 'Type', render: (r) => labelOf(ADJUSTMENT_TYPES, r.type) },
      { key: 'lot', header: 'Lot', render: (r) => open(`/lots/${r.lot_id}`, r.lot) },
      { key: 'material', header: 'Material' },
      { key: 'location', header: 'Location' },
      { key: 'quantity', header: 'Quantity', render: (r) => `${qty(r.quantity)} ${r.unit}` },
      { key: 'reason', header: 'Reason' },
      { key: 'status', header: 'Status', render: (r) => labelOf(ADJUSTMENT_STATUSES, r.status) },
    ],
    fields: [],
  },
]

/** The stock list with the way in to the ledger behind it. */
export function StockPage({ config }: { config: CrudConfig }) {
  return (
    <div className="space-y-3">
      <div className="flex justify-end">
        <Link to="/stock-ledger" className="btn btn-secondary">
          <Icon name="history" className="size-[18px]" />
          <span>Stock ledger</span>
        </Link>
      </div>
      <CrudPage config={config} />
    </div>
  )
}

export const LedgerPage = () => <CrudPage config={ledger} />
