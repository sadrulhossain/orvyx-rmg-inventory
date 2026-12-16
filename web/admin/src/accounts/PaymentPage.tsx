import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { AttachmentPanel } from '../components/AttachmentPanel'
import { IconButton } from '../components/IconButton'
import { showError, today } from '../merch/data'
import { labelOf, money, qty } from '../purchasing/data'
import { PageHeader, Table, useRecord } from '../purchasing/ui'
import { AllocationTable } from './Allocations'
import { DIRECTIONS, PAYMENT_STATUSES } from './data'
import { toAllocations } from './toAllocations'

interface Payment {
  id: number
  number: string
  direction: string
  party_id: number
  party: string
  method: string
  payment_date: string
  transaction_number: string | null
  amount: number
  currency: string
  exchange_rate: string
  bdt_amount: number
  unallocated: number
  note: string | null
  status: string
  reverses_id: number | null
  reverses: string | null
  reversed_by_id: number | null
  reversed_by: string | null
  recorded_by: string | null
  decided_by: string | null
  allocations: { invoice_id: number; invoice: string; amount: number }[]
}

export function PaymentPage() {
  const { id } = useParams()
  const can = useAuth((s) => s.can)
  const navigate = useNavigate()
  const { record, run } = useRecord<Payment>(`/v1/payments/${id}`)
  const [allocations, setAllocations] = useState<Record<number, string>>({})
  const [reason, setReason] = useState('')

  if (record.isError) return <p role="alert" className="text-danger">Could not load the payment.</p>
  if (!record.data) return <p className="text-ink-muted">Loading...</p>

  const p = record.data
  const open = !p.reverses_id && !p.reversed_by_id && p.status !== 'rejected'
  const decide = (status: string, done: string) => void run(() => api.request('PATCH', `/v1/payments/${p.id}/status`, { body: { status } }), done)
  const link = (to: number, text: string | null) => (
    <Link className="text-link underline" to={`/payments/${to}`}>
      {text}
    </Link>
  )

  async function allocate() {
    const done = await run(() => api.request('POST', `/v1/payments/${p.id}/allocations`, { body: { allocations: toAllocations(allocations) } }), 'Allocated')
    if (done) setAllocations({})
  }

  async function reverse() {
    if (!window.confirm(`Reverse ${p.number}? Its allocations are taken back.`)) return

    try {
      const created = (await api.request('POST', `/v1/payments/${p.id}/reversal`, { body: { payment_date: today(), reason } })) as { data: { id: number } }
      setReason('')
      void navigate(`/payments/${created.data.id}`)
    } catch (error) {
      showError(error, 'Could not reverse')
    }
  }

  return (
    <section className="space-y-6">
      <PageHeader
        back="/payments"
        backLabel="All payments"
        title={`Payment ${p.number}`}
        actions={
          p.status === 'submitted' &&
          can('payments.approve') && (
            <>
              <IconButton showText variant="primary" icon="check" label="Approve" onClick={() => decide('approved', 'Approved')} />
              <IconButton showText variant="secondary" icon="x" label="Reject" onClick={() => decide('rejected', 'Rejected')} />
            </>
          )
        }
      >
        {labelOf(DIRECTIONS, p.direction)} · {p.party} · <strong>{money(p.amount, p.currency)}</strong>
        {p.currency !== 'BDT' ? ` at ${qty(p.exchange_rate)} = ${money(p.bdt_amount)}` : ''} · {p.payment_date} · {p.method}
        {p.transaction_number ? ` ${p.transaction_number}` : ''} · recorded by {p.recorded_by ?? '-'}
        {p.decided_by ? ` · decided by ${p.decided_by}` : ''} · <strong>{labelOf(PAYMENT_STATUSES, p.status)}</strong>
        {p.note ? ` · ${p.note}` : ''}
        {p.reverses_id && <> · reverses {link(p.reverses_id, p.reverses)}</>}
        {p.reversed_by_id && <> · reversed by {link(p.reversed_by_id, p.reversed_by)}</>}
      </PageHeader>

      <div className="space-y-2">
        <h2 className="text-lg font-semibold">Allocated to invoices</h2>
        <Table headers={['Invoice', 'Amount']} empty="Nothing allocated." rows={p.allocations.map((a) => [a.invoice, money(a.amount, p.currency)])} />
      </div>

      {open && p.unallocated > 0 && can('payments.create') && (
        <div className="space-y-2">
          <h2 className="text-lg font-semibold">{`Advance of ${money(p.unallocated, p.currency)}`}</h2>
          <AllocationTable direction={p.direction} partyId={p.party_id} currency={p.currency} values={allocations} onChange={setAllocations} />
          <div className="flex justify-end">
            <IconButton showText variant="primary" icon="save" label="Allocate" disabled={toAllocations(allocations).length === 0} onClick={() => void allocate()} />
          </div>
        </div>
      )}

      {open && p.status === 'approved' && can('payments.approve') && (
        <div className="card flex flex-wrap items-end gap-3 p-4">
          <label className="min-w-72 flex-1">
            <span className="text-sm text-ink-muted">Wrong entry? Say why, then reverse it.</span>
            <input className="field" value={reason} onChange={(e) => setReason(e.target.value)} />
          </label>
          <IconButton showText variant="secondary" icon="history" label="Reverse payment" disabled={!reason.trim()} onClick={() => void reverse()} />
        </div>
      )}

      <AttachmentPanel type="payment" id={p.id} canEdit={can('payments.create')} />
    </section>
  )
}
