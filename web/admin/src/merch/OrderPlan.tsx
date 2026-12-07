import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { IconButton } from '../components/IconButton'
import { PrintDialog, PrintDocument } from '../components/Print'
import { toast } from '../components/Toast'
import { BomEditor, type BomLine } from './BomEditor'
import { showError } from './data'

interface Plan {
  order: { id: number; number: string; buyer: string | null; style: string | null; ship_date: string | null; total_quantity: number }
  materials_due: string | null
  production_start: string | null
  production_end: string | null
  materials: (BomLine & { id: number; material: string; material_code: string; unit: string; colour: string | null; size: string | null; pieces: number; required: string })[]
  totals: { material_id: number; code: string; name: string; unit: string; required: string }[]
  batches: { id: number; number: number; colour: string; size: string; quantity: number; shade_lot: string | null }[]
}

const DATES = [
  ['materials_due', 'Materials in house by'],
  ['production_start', 'Production starts'],
  ['production_end', 'Production ends'],
] as const

/** What the order needs and how it is split. `locked` = the order is closed or cancelled. */
export function OrderPlan({ orderId, locked }: { orderId: number; locked: boolean }) {
  const canEdit = useAuth((s) => s.can('order_plans.update')) && !locked
  const queryClient = useQueryClient()
  const [count, setCount] = useState('12')
  const [printing, setPrinting] = useState(false)
  const key = ['order-plan', orderId]
  const plan = useQuery({ queryKey: key, queryFn: async () => ((await api.request('GET', `/v1/orders/${orderId}/plan`)) as { data: Plan }).data })

  async function send(method: 'POST' | 'PATCH' | 'PUT', path: string, body: Record<string, unknown>, done: string) {
    try {
      await api.request(method, `/v1/orders/${orderId}/plan${path}`, { body })
      await queryClient.invalidateQueries({ queryKey: key })
      toast.success(done)
    } catch (error) {
      showError(error, 'Could not save the plan')
    }
  }

  if (plan.isError) return <p role="alert" className="text-danger">Could not load the plan.</p>
  if (!plan.data) return <p className="text-ink-muted">Loading...</p>

  const p = plan.data

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap gap-4">
        {DATES.map(([name, label]) => (
          <label key={name} className="block text-sm text-ink-muted">
            {label}
            <input type="date" className="field mt-1" disabled={!canEdit} defaultValue={p[name] ?? ''} onBlur={(e) => e.target.value !== (p[name] ?? '') && void send('PATCH', '', { [name]: e.target.value || null }, 'Date saved')} />
          </label>
        ))}
      </div>

      <div className="flex flex-wrap items-center justify-between gap-2">
        <h3 className="font-semibold">Required materials</h3>
        {p.totals.length > 0 && <IconButton showText variant="secondary" icon="printer" label="Print requirement" onClick={() => setPrinting(true)} />}
      </div>
      <div className="card overflow-x-auto">
        <table className="w-full text-left">
          <thead className="border-b border-line bg-surface-muted text-sm text-ink-muted">
            <tr>
              <th scope="col" className="px-3 py-2">Material</th>
              <th scope="col" className="px-3 py-2 text-right">Required</th>
              <th scope="col" className="px-3 py-2">Unit</th>
            </tr>
          </thead>
          <tbody>
            {p.totals.length === 0 && (
              <tr>
                <td colSpan={3} className="px-3 py-3 text-ink-muted">Nothing is required yet.</td>
              </tr>
            )}
            {p.totals.map((t) => (
              <tr key={t.material_id} className="border-b border-line last:border-0">
                <td className="px-3 py-1.5">{t.code} - {t.name}</td>
                <td className="px-3 py-1.5 text-right tabular-nums">{t.required}</td>
                <td className="px-3 py-1.5">{t.unit}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <details>
        <summary className="cursor-pointer font-semibold">Materials used by this order</summary>
        <div className="mt-2 space-y-2">
          <BomEditor key={JSON.stringify(p.materials)} initial={p.materials} canEdit={canEdit} onSave={async (lines) => {
            await api.request('PUT', `/v1/orders/${orderId}/plan/materials`, { body: { lines } })
            await queryClient.invalidateQueries({ queryKey: key })
          }} />
          {canEdit && (
            <IconButton showText variant="secondary" icon="download" label="Copy again from the style" onClick={() => window.confirm("Replace this order's materials with the style's current list?") && void send('POST', '/materials/copy', {}, 'Copied from the style')} />
          )}
        </div>
      </details>

      <div className="flex flex-wrap items-end justify-between gap-2">
        <h3 className="font-semibold">Batches</h3>
        {canEdit && (
          <span className="flex items-end gap-2">
            <input className="field !w-20 text-right" inputMode="numeric" aria-label="Number of batches" value={count} onChange={(e) => setCount(e.target.value)} />
            <IconButton showText variant="secondary" icon="layers" label="Split into batches" onClick={() => void send('POST', '/batches', { count }, 'Batches made')} />
          </span>
        )}
      </div>
      <div className="card overflow-x-auto">
        <table className="w-full text-left">
          <thead className="border-b border-line bg-surface-muted text-sm text-ink-muted">
            <tr>
              {['Batch', 'Colour', 'Size', 'Pieces', 'Shade lot'].map((h) => (
                <th key={h} scope="col" className="px-3 py-2">{h}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {p.batches.length === 0 && (
              <tr>
                <td colSpan={5} className="px-3 py-3 text-ink-muted">Not split yet.</td>
              </tr>
            )}
            {p.batches.map((b) => (
              <tr key={b.id} className="border-b border-line last:border-0">
                <td className="px-3 py-1">{b.number}</td>
                <td className="px-3 py-1">{b.colour}</td>
                <td className="px-3 py-1">{b.size}</td>
                <td className="px-3 py-1 tabular-nums">{b.quantity}</td>
                <td className="px-3 py-1">
                  <input className="field !w-32" disabled={!canEdit} aria-label={`Shade lot, batch ${b.number}`} defaultValue={b.shade_lot ?? ''} onBlur={(e) => e.target.value !== (b.shade_lot ?? '') && void send('PATCH', `/batches/${b.id}`, { shade_lot: e.target.value || null }, 'Shade lot saved')} />
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {printing && (
        <PrintDialog open title="Material requirement" onClose={() => setPrinting(false)}>
          <PrintDocument
            title={`Material requirement: order ${p.order.number}`}
            fields={[['Buyer', p.order.buyer], ['Style', p.order.style], ['Pieces', p.order.total_quantity], ['Ship date', p.order.ship_date ?? '-']]}
            columns={[{ key: 'material', header: 'Material' }, { key: 'required', header: 'Required', align: 'right' }, { key: 'unit', header: 'Unit' }]}
            rows={p.totals.map((t) => ({ material: `${t.code} - ${t.name}`, required: t.required, unit: t.unit }))}
            signatures={['Prepared by', 'Approved by']}
          />
        </PrintDialog>
      )}
    </div>
  )
}
