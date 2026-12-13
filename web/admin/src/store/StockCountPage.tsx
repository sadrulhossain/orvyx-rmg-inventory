import { useState } from 'react'
import { useParams } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { IconButton } from '../components/IconButton'
import { PrintDialog, PrintDocument } from '../components/Print'
import { labelOf, qty } from '../purchasing/data'
import { PageHeader, Table, useRecord } from '../purchasing/ui'
import { COUNT_STATUSES } from './data'

interface Line {
  id: number
  material: string
  material_code: string
  unit: string
  lot: string
  shade_lot: string | null
  location: string
  counted_quantity: string | null
  expected_quantity: string | null
  variance: string | null
  reason: string | null
}

interface Count {
  id: number
  number: string
  division: string | null
  location: string | null
  count_date: string
  status: string
  lines: Line[]
}

/** One count: the printable sheet, blind entry, then variance review. The expected quantity shows only after submitting. */
export function StockCountPage() {
  const { id } = useParams()
  const can = useAuth((s) => s.can)
  const { record, run } = useRecord<Count>(`/v1/stock-counts/${id}`)
  const [counted, setCounted] = useState<Record<number, string>>({})
  const [reasons, setReasons] = useState<Record<number, string>>({})
  const [printing, setPrinting] = useState(false)

  if (record.isError) return <p role="alert" className="text-danger">Could not load the count.</p>
  if (!record.data) return <p className="text-ink-muted">Loading...</p>

  const count = record.data
  const open = count.status === 'open'
  const reviewing = count.status === 'submitted' && can('stock_counts.approve')
  const differs = (l: Line) => l.variance !== null && Number(l.variance) !== 0
  const move = (status: string, done: string, reason?: string) => run(() => api.request('PATCH', `/v1/stock-counts/${count.id}/status`, { body: { status, reason, ...(status === 'approved' ? { reasons } : {}) } }), done)
  /** A rejection needs a reason. */
  const reject = () => {
    const reason = window.prompt(`Reason for rejecting ${count.number}:`)?.trim()

    if (reason) void move('rejected', 'Rejected', reason)
  }
  const save = () =>
    run(
      () => api.request('PUT', `/v1/stock-counts/${count.id}/lines`, { body: { lines: Object.entries(counted).filter(([, v]) => v !== '').map(([line, v]) => ({ id: Number(line), counted_quantity: v })) } }),
      'Counts saved',
    )

  return (
    <section className="space-y-6">
      <PageHeader
        back="/stock-counts"
        backLabel="All counts"
        title={`Stock count ${count.number}`}
        actions={<IconButton showText variant="secondary" icon="printer" label="Print count sheet" onClick={() => setPrinting(true)} />}
      >
        {labelOf(COUNT_STATUSES, count.status)} · {count.count_date} · {count.division ?? 'any division'} · {count.location ?? 'any location'}
      </PageHeader>

      <Table
        headers={open ? ['Material', 'Lot', 'Location', 'Counted'] : ['Material', 'Lot', 'Location', 'Expected', 'Counted', 'Variance', 'Reason']}
        rows={count.lines.map((l) => {
          const base = [`${l.material_code} - ${l.material}`, l.shade_lot ? `${l.lot} (${l.shade_lot})` : l.lot, l.location]

          if (open) {
            return [
              ...base,
              <input
                key={l.id}
                className="field w-32"
                inputMode="decimal"
                aria-label={`Counted ${l.lot} at ${l.location}`}
                disabled={!can('stock_counts.create')}
                value={counted[l.id] ?? l.counted_quantity ?? ''}
                onChange={(e) => setCounted((c) => ({ ...c, [l.id]: e.target.value }))}
              />,
            ]
          }

          return [
            ...base,
            `${qty(l.expected_quantity)} ${l.unit}`,
            `${qty(l.counted_quantity)} ${l.unit}`,
            differs(l) ? <strong key={l.id}>{qty(l.variance)}</strong> : '0',
            reviewing && differs(l) ? (
              <input key={l.id} className="field" aria-label={`Reason for ${l.lot} at ${l.location}`} value={reasons[l.id] ?? ''} onChange={(e) => setReasons((r) => ({ ...r, [l.id]: e.target.value }))} />
            ) : (
              (l.reason ?? '')
            ),
          ]
        })}
      />

      <div className="flex flex-wrap justify-end gap-2">
        {open && can('stock_counts.create') && (
          <>
            <IconButton showText variant="secondary" icon="save" label="Save counts" onClick={() => void save()} />
            <IconButton showText variant="primary" icon="check" label="Submit for approval" onClick={() => void save().then((ok) => ok && move('submitted', 'Submitted'))} />
            <IconButton showText variant="secondary" icon="x" label="Cancel count" onClick={() => void move('cancelled', 'Cancelled')} />
          </>
        )}
        {reviewing && (
          <>
            <IconButton showText variant="primary" icon="check" label="Approve variances" onClick={() => void move('approved', 'Approved. Stock adjusted.')} />
            <IconButton showText variant="secondary" icon="x" label="Reject" onClick={reject} />
          </>
        )}
      </div>

      <PrintDialog open={printing} title="Count sheet" onClose={() => setPrinting(false)}>
        <PrintDocument
          title={`Count sheet ${count.number}`}
          fields={[
            ['Date', count.count_date],
            ['Division', count.division ?? 'Any'],
            ['Location', count.location ?? 'Any'],
          ]}
          columns={[
            { key: 'material', header: 'Material' },
            { key: 'lot', header: 'Lot' },
            { key: 'location', header: 'Location' },
            { key: 'unit', header: 'Unit' },
            { key: 'counted', header: 'Counted' },
          ]}
          rows={count.lines.map((l) => ({ material: `${l.material_code} - ${l.material}`, lot: l.lot, location: l.location, unit: l.unit, counted: '' }))}
          signatures={['Counted by', 'Checked by']}
        />
      </PrintDialog>
    </section>
  )
}
