import { useState } from 'react'
import { useNavigate, useParams } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { IconButton } from '../components/IconButton'
import { showError, today, useOptions } from '../merch/data'
import { labelOf, qty, REQUISITION_STATUSES } from './data'
import { LineGrid } from './LineGrid'
import { PageHeader, Table, useRecord } from './ui'

interface Requisition {
  id: number
  number: string
  order: string | null
  needed_by: string | null
  note: string | null
  status: string
  next_statuses: string[]
  requested_by: string | null
  decided_by: string | null
  lines: { material_id: number; material: string; material_code: string; unit: string; quantity: string }[]
}

export function RequisitionPage() {
  const { id } = useParams()
  const can = useAuth((s) => s.can)
  const navigate = useNavigate()
  const { record, run } = useRecord<Requisition>(`/v1/requisitions/${id}`)
  const materials = useOptions('materials')
  const suppliers = useOptions('suppliers', can('purchase_orders.create'))
  const [supplier, setSupplier] = useState('')

  if (record.isError) return <p role="alert" className="text-danger">Could not load the requisition.</p>
  if (!record.data) return <p className="text-ink-muted">Loading...</p>

  const r = record.data
  const draft = r.status === 'draft'
  const move = (status: string, done: string, reason?: string) => void run(() => api.request('PATCH', `/v1/requisitions/${r.id}/status`, { body: { status, reason } }), done)
  /** A rejection needs a reason. */
  const reject = () => {
    const reason = window.prompt(`Reason for rejecting ${r.number}:`)?.trim()

    if (reason) move('rejected', 'Rejected', reason)
  }

  async function order() {
    try {
      const created = (await api.request('POST', '/v1/purchase-orders', { body: { requisition_id: r.id, supplier_id: Number(supplier), order_date: today() } })) as { data: { id: number } }
      void navigate(`/purchase-orders/${created.data.id}`)
    } catch (error) {
      showError(error, 'Could not make the purchase order')
    }
  }

  return (
    <section className="space-y-6">
      <PageHeader
        back="/requisitions"
        backLabel="All requisitions"
        title={`Requisition ${r.number}`}
        actions={
          <>
            {draft && can('requisitions.update') && <IconButton showText variant="primary" icon="check" label="Submit for approval" onClick={() => move('submitted', 'Submitted')} />}
            {r.status === 'submitted' && can('requisitions.approve') && (
              <>
                <IconButton showText variant="primary" icon="check" label="Approve" onClick={() => move('approved', 'Approved')} />
                <IconButton showText variant="secondary" icon="x" label="Reject" onClick={reject} />
              </>
            )}
            {r.next_statuses.includes('cancelled') && can('requisitions.update') && (
              <IconButton showText variant="secondary" icon="x" label="Cancel requisition" onClick={() => window.confirm(`Cancel ${r.number}?`) && move('cancelled', 'Cancelled')} />
            )}
          </>
        }
      >
        {r.order ? `For order ${r.order} · ` : ''}
        {r.needed_by ? `needed by ${r.needed_by} · ` : ''}
        requested by {r.requested_by ?? '-'}
        {r.decided_by ? ` · decided by ${r.decided_by}` : ''} · <strong>{labelOf(REQUISITION_STATUSES, r.status)}</strong>
        {r.note ? ` · ${r.note}` : ''}
      </PageHeader>

      {draft && can('requisitions.update') ? (
        <LineGrid
          key={JSON.stringify(r.lines)}
          columns={[
            { name: 'material_id', label: 'Material', options: materials },
            { name: 'quantity', label: 'Quantity (stock unit)' },
          ]}
          initial={r.lines.map((l) => ({ material_id: String(l.material_id), quantity: qty(l.quantity) }))}
          onSave={(lines) => run(() => api.request('PUT', `/v1/requisitions/${r.id}/lines`, { body: { lines } }), 'Lines saved')}
        />
      ) : (
        <Table headers={['Material', 'Quantity', 'Unit']} rows={r.lines.map((l) => [`${l.material_code} - ${l.material}`, qty(l.quantity), l.unit])} />
      )}

      {(r.status === 'approved' || r.status === 'ordered') && can('purchase_orders.create') && (
        <div className="card flex flex-wrap items-end gap-3 p-4">
          <label className="min-w-60">
            <span className="text-sm text-ink-muted">Supplier</span>
            <select className="field" value={supplier} onChange={(e) => setSupplier(e.target.value)}>
              <option value="">Choose...</option>
              {suppliers.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.label}
                </option>
              ))}
            </select>
          </label>
          <IconButton showText variant="primary" icon="plus" label="Make purchase order" disabled={!supplier} onClick={() => void order()} />
          <p className="text-sm text-ink-muted">The lines are copied; remove what this supplier will not deliver and enter prices.</p>
        </div>
      )}
    </section>
  )
}
