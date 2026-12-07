import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { AttachmentPanel } from '../components/AttachmentPanel'
import { IconButton } from '../components/IconButton'
import { LabelSheet, PrintDialog, PrintDocument } from '../components/Print'
import { DELIVERY_STATUSES, labelOf, qty } from './data'
import { PageHeader, Table, useRecord } from './ui'

interface Delivery {
  id: number
  number: string
  purchase_order_id: number | null
  purchase_order: string | null
  supplier: string | null
  buyer: string | null
  invoice: string | null
  challan_number: string | null
  received_date: string
  note: string | null
  status: string
  received_by: string | null
  decided_by: string | null
  lines: { id: number; material: string; material_code: string; unit: string; location: string; quantity: string; damaged_quantity: string; shade_lot: string | null; certification: string | null; certificate_number: string | null; lot_id: number | null; lot: string | null }[]
}

export function DeliveryPage() {
  const { id } = useParams()
  const can = useAuth((s) => s.can)
  const { record, run } = useRecord<Delivery>(`/v1/deliveries/${id}`)
  const [printing, setPrinting] = useState<'note' | 'labels' | null>(null)

  if (record.isError) return <p role="alert" className="text-danger">Could not load the check-in.</p>
  if (!record.data) return <p className="text-ink-muted">Loading...</p>

  const d = record.data
  const from = d.supplier ?? `${d.buyer} (free issue)`
  const lots = d.lines.filter((l) => l.lot !== null)
  const decide = (status: string, done: string) => void run(() => api.request('PATCH', `/v1/deliveries/${d.id}/status`, { body: { status } }), done)

  return (
    <section className="space-y-6">
      <PageHeader
        back="/deliveries"
        backLabel="All check-ins"
        title={`Check-in ${d.number}`}
        actions={
          <>
            {d.status === 'pending' && can('deliveries.approve') && (
              <>
                <IconButton showText variant="primary" icon="check" label="Approve into stock" onClick={() => decide('approved', 'Added to stock')} />
                <IconButton showText variant="secondary" icon="x" label="Reject" onClick={() => window.confirm(`Reject ${d.number}? Nothing enters stock.`) && decide('rejected', 'Rejected')} />
              </>
            )}
            <IconButton showText variant="secondary" icon="printer" label="Receiving note" onClick={() => setPrinting('note')} />
            {lots.length > 0 && <IconButton showText variant="secondary" icon="tag" label="Lot labels" onClick={() => setPrinting('labels')} />}
          </>
        }
      >
        {from} · received {d.received_date} by {d.received_by ?? '-'}
        {d.purchase_order && (
          <>
            {' · '}
            {can('purchase_orders.view') ? (
              <Link className="text-link underline" to={`/purchase-orders/${d.purchase_order_id}`}>
                {d.purchase_order}
              </Link>
            ) : (
              d.purchase_order
            )}
          </>
        )}
        {d.challan_number ? ` · challan ${d.challan_number}` : ''}
        {d.invoice ? ` · invoice ${d.invoice}` : ''}
        {d.decided_by ? ` · decided by ${d.decided_by}` : ''} · <strong>{labelOf(DELIVERY_STATUSES, d.status)}</strong>
        {d.note ? ` · ${d.note}` : ''}
      </PageHeader>

      <Table
        headers={['Material', 'Location', 'Good', 'Damaged', 'Shade lot', 'Certification', 'Lot']}
        rows={d.lines.map((l) => [
          `${l.material_code} - ${l.material}`,
          l.location,
          `${qty(l.quantity)} ${l.unit}`,
          qty(l.damaged_quantity),
          l.shade_lot ?? '-',
          [l.certification, l.certificate_number].filter(Boolean).join(' ') || '-',
          l.lot && can('lots.view') ? (
            <Link className="text-link underline" to={`/lots/${l.lot_id}`}>
              {l.lot}
            </Link>
          ) : (
            (l.lot ?? '-')
          ),
        ])}
      />

      <AttachmentPanel type="delivery" id={d.id} canEdit={can('deliveries.update')} />

      <PrintDialog open={printing === 'note'} title="Receiving note" onClose={() => setPrinting(null)}>
        <PrintDocument
          title={`Goods receiving note ${d.number}`}
          fields={[
            ['From', from],
            ['Date', d.received_date],
            ['Purchase order', d.purchase_order ?? '-'],
            ['Challan', d.challan_number ?? '-'],
            ['Invoice', d.invoice ?? '-'],
            ['Status', labelOf(DELIVERY_STATUSES, d.status)],
          ]}
          columns={[
            { key: 'material', header: 'Material' },
            { key: 'good', header: 'Good', align: 'right' },
            { key: 'damaged', header: 'Damaged', align: 'right' },
            { key: 'lot', header: 'Lot' },
            { key: 'location', header: 'Location' },
          ]}
          rows={d.lines.map((l) => ({ material: `${l.material_code} - ${l.material}`, good: `${qty(l.quantity)} ${l.unit}`, damaged: qty(l.damaged_quantity), lot: l.lot ?? '', location: l.location }))}
          signatures={['Received by', 'Checked by', 'Approved by']}
        />
      </PrintDialog>
      <PrintDialog open={printing === 'labels'} title="Lot labels" onClose={() => setPrinting(null)}>
        <LabelSheet labels={lots.map((l) => ({ code: l.lot!, title: l.lot!, lines: [`${l.material_code} - ${l.material}`, `${qty(l.quantity)} ${l.unit}${l.shade_lot ? ` · shade ${l.shade_lot}` : ''}`] }))} />
      </PrintDialog>
    </section>
  )
}
