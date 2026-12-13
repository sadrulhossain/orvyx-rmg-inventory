import { useState, type FormEvent } from 'react'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { IconButton } from '../components/IconButton'
import { qty } from '../purchasing/data'
import { Table, useRecord } from '../purchasing/ui'

interface Data {
  requirements: { material_id: number; code: string; name: string; unit: string; required: string; reserved: string; held: string; available: string }[]
  reservations: { id: number; material: string; material_code: string; unit: string; lot: string | null; quantity: string; status: string }[]
}

/** Stock held back for the order, against what its plan needs. Whatever is unused is released when the order closes. */
export function Reservations({ orderId, locked }: { orderId: number; locked: boolean }) {
  const can = useAuth((s) => s.can)
  const { record, run } = useRecord<Data>(`/v1/orders/${orderId}/reservations`)
  const [values, setValues] = useState<Record<string, string>>({})

  if (!record.data) return <p className="text-ink-muted">{record.isError ? 'Could not load reservations.' : 'Loading...'}</p>

  const { requirements, reservations } = record.data
  const canReserve = can('reservations.create') && !locked

  async function reserve(event: FormEvent) {
    event.preventDefault()
    const body = Object.fromEntries(Object.entries(values).filter(([, v]) => v !== ''))
    if (await run(() => api.request('POST', `/v1/orders/${orderId}/reservations`, { body }), 'Reserved')) setValues({})
  }

  return (
    <div className="space-y-3">
      <Table
        headers={['Material', 'Plan needs', 'Reserved', 'Still held', 'Free in store']}
        rows={requirements.map((r) => [`${r.code} - ${r.name}`, `${qty(r.required)} ${r.unit}`, qty(r.reserved), qty(r.held), qty(r.available)])}
        empty="The order plan has no materials yet."
      />

      {canReserve && requirements.length > 0 && (
        <form className="card grid gap-3 p-4 sm:grid-cols-3" onSubmit={(e) => void reserve(e)} aria-label="Reserve stock">
          <label>
            <span className="text-sm text-ink-muted">Material</span>
            <select className="field" required value={values.material_id ?? ''} onChange={(e) => setValues((v) => ({ ...v, material_id: e.target.value }))}>
              <option value="">Choose...</option>
              {requirements.map((r) => (
                <option key={r.material_id} value={r.material_id}>
                  {`${r.code} - ${r.name}`}
                </option>
              ))}
            </select>
          </label>
          <label>
            <span className="text-sm text-ink-muted">Quantity</span>
            <input className="field" inputMode="decimal" required value={values.quantity ?? ''} onChange={(e) => setValues((v) => ({ ...v, quantity: e.target.value }))} />
          </label>
          <div className="flex items-end justify-end">
            <IconButton type="submit" showText variant="primary" icon="save" label="Reserve" />
          </div>
        </form>
      )}

      <Table
        headers={['Reservation', 'Quantity', 'Status', '']}
        rows={reservations.map((r) => [
          `${r.material_code} - ${r.material}${r.lot ? ` (lot ${r.lot})` : ''}`,
          `${qty(r.quantity)} ${r.unit}`,
          r.status === 'active' ? 'Reserved' : 'Released',
          can('reservations.create') && r.status === 'active' ? (
            <IconButton key={r.id} icon="x" label="Release" onClick={() => void run(() => api.request('DELETE', `/v1/reservations/${r.id}`), 'Released')} />
          ) : (
            ''
          ),
        ])}
        empty="Nothing reserved yet."
      />
    </div>
  )
}
