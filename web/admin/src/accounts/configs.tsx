import { Link } from 'react-router'
import { useAuth } from '../auth/store'
import { CrudPage, type CrudConfig, type CrudField } from '../components/CrudPage'
import { Icon } from '../components/Icon'
import { today, type Option } from '../merch/data'
import { CURRENCIES, fromPaisa, labelOf, money, toPaisa } from '../purchasing/data'
import { DIRECTIONS, INVOICE_STATUSES, PAYMENT_STATUSES } from './data'

const pick = (name: string, label: string, resource: string, required = true): CrudField => ({
  name,
  label,
  type: 'select',
  required,
  optionsFrom: { endpoint: `/v1/${resource}/options`, map: (o: Option) => ({ value: o.id, label: o.label }) },
})

export const accounts: CrudConfig[] = [
  {
    // Recorded and decided on their own pages; never edited or deleted.
    key: 'payments',
    path: '/payments',
    title: 'Payments',
    noun: 'Payment',
    endpoint: '/v1/payments',
    search: true,
    canCreate: false,
    canDelete: false,
    rowCanEdit: () => false,
    filters: [
      { name: 'direction', label: 'Direction', options: DIRECTIONS },
      { name: 'status', label: 'Status', options: PAYMENT_STATUSES },
    ],
    columns: [
      {
        key: 'number',
        header: 'Payment',
        sortable: true,
        render: (r) => (
          <Link className="text-link underline" to={`/payments/${r.id}`}>
            {String(r.number)}
          </Link>
        ),
      },
      { key: 'payment_date', header: 'Date', sortable: true },
      { key: 'direction', header: 'Direction', render: (r) => labelOf(DIRECTIONS, r.direction) },
      { key: 'party', header: 'Party' },
      { key: 'method', header: 'Method' },
      { key: 'transaction_number', header: 'Transaction no.' },
      { key: 'amount', header: 'Amount', sortable: true, render: (r) => money(r.amount, String(r.currency)) },
      { key: 'unallocated', header: 'Advance', render: (r) => (Number(r.unallocated) > 0 && !r.reversed_by ? money(r.unallocated, String(r.currency)) : '-') },
      { key: 'status', header: 'Status', render: (r) => (r.reversed_by ? `Reversed by ${r.reversed_by}` : labelOf(PAYMENT_STATUSES, r.status)) },
    ],
    fields: [],
  },
  {
    key: 'buyer_invoices',
    path: '/buyer-invoices',
    title: 'Buyer invoices',
    noun: 'Invoice',
    endpoint: '/v1/buyer-invoices',
    search: true,
    filters: [{ name: 'buyer_id', label: 'Buyer', optionsEndpoint: '/v1/buyers/options' }],
    attachments: 'buyer_invoice',
    rowLabel: (r) => String(r.number),
    columns: [
      { key: 'number', header: 'Invoice', sortable: true },
      { key: 'buyer', header: 'Buyer' },
      { key: 'order', header: 'Order' },
      { key: 'invoice_date', header: 'Date', sortable: true },
      { key: 'due_date', header: 'Due', sortable: true },
      { key: 'amount', header: 'Amount', sortable: true, render: (r) => money(r.amount, String(r.currency)) },
      { key: 'balance', header: 'To be paid', render: (r) => money(r.balance, String(r.currency)) },
      { key: 'status', header: 'Status', render: (r) => labelOf(INVOICE_STATUSES, r.status) },
    ],
    fields: [
      pick('buyer_id', 'Buyer', 'buyers'),
      pick('order_id', 'Order', 'orders', false),
      { name: 'number', label: 'Invoice number', required: true },
      { name: 'invoice_date', label: 'Invoice date', type: 'date', required: true, initial: today() },
      { name: 'due_date', label: 'Due date', type: 'date' },
      { name: 'currency', label: 'Currency', type: 'select', required: true, initial: 'BDT', options: CURRENCIES },
      { name: 'amount', label: 'Amount', required: true },
    ],
    toForm: (r) => ({ ...r, amount: fromPaisa(r.amount) }),
    toPayload: (body) => ({ ...body, amount: toPaisa(body.amount) }),
  },
  {
    key: 'payment_methods',
    path: '/payment-methods',
    title: 'Payment methods',
    noun: 'Method',
    endpoint: '/v1/payment-methods',
    search: true,
    rowLabel: (r) => String(r.name),
    columns: [
      { key: 'name', header: 'Name', sortable: true },
      { key: 'active', header: 'Active', render: (r) => (r.active ? 'Yes' : 'No') },
    ],
    fields: [
      { name: 'name', label: 'Name', required: true },
      { name: 'active', label: 'Active', type: 'checkbox', initial: true },
    ],
  },
]

/** The register with the way in to a new entry. */
export function PaymentsPage({ config }: { config: CrudConfig }) {
  const canCreate = useAuth((s) => s.can)('payments.create')

  return (
    <div className="space-y-3">
      {canCreate && (
        <div className="flex justify-end">
          <Link to="/payments/new" className="btn btn-primary">
            <Icon name="plus" className="size-[18px]" />
            <span>New payment</span>
          </Link>
        </div>
      )}
      <CrudPage config={config} />
    </div>
  )
}
