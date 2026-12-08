import { useState, type FormEvent } from 'react'
import { useParams } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { AttachmentPanel } from '../components/AttachmentPanel'
import { IconButton } from '../components/IconButton'
import { LabelSheet, PrintDialog } from '../components/Print'
import { today, useOptions } from '../merch/data'
import { ADJUSTMENT_TYPES } from '../store/data'
import { INSPECTION_RESULTS, labelOf, OWNERSHIP, qty } from './data'
import { PageHeader, Table, useRecord } from './ui'

interface Lot {
  id: number
  number: string
  material: string
  material_code: string
  unit: string
  supplier: string | null
  order: string | null
  ownership: string
  shade_lot: string | null
  certification: string | null
  certificate_number: string | null
  received_date: string
  inspection_result: string | null
  balance: string
  balances: { location_id: number; location: string; quantity: string }[]
  inspections: { inspected_date: string; result: string; inspected_quantity: string | null; defect_points: number | null; note: string | null; inspected_by: string | null }[]
  returns: { number: string; returned_date: string; quantity: string; location: string; reason: string }[]
  entries: { entry_date: string; type: string; location: string; quantity: string }[]
}

type Values = Record<string, string>

/** A short form in a card; it is cleared after a successful save. */
function ActionForm({ title, submit, start, children, onSubmit }: { title: string; submit: string; start: Values; children: (field: (name: string) => { value: string; onChange: (e: { target: { value: string } }) => void }) => React.ReactNode; onSubmit: (values: Values) => Promise<boolean> }) {
  const [values, setValues] = useState<Values>(start)
  const field = (name: string) => ({ value: values[name] ?? '', onChange: (e: { target: { value: string } }) => setValues((v) => ({ ...v, [name]: e.target.value })) })

  async function save(event: FormEvent) {
    event.preventDefault()
    if (await onSubmit(Object.fromEntries(Object.entries(values).filter(([, v]) => v !== '')))) setValues(start)
  }

  return (
    <form className="card grid content-start gap-3 p-4 sm:grid-cols-2" onSubmit={(e) => void save(e)} aria-label={title}>
      <h2 className="text-lg font-semibold sm:col-span-2">{title}</h2>
      {children(field)}
      <div className="flex justify-end sm:col-span-2">
        <IconButton type="submit" showText variant="primary" icon="save" label={submit} />
      </div>
    </form>
  )
}

export function LotPage() {
  const { id } = useParams()
  const can = useAuth((s) => s.can)
  const { record, run } = useRecord<Lot>(`/v1/lots/${id}`)
  const locations = useOptions('locations', can('stock.transfer'))
  const [printing, setPrinting] = useState(false)

  if (record.isError) return <p role="alert" className="text-danger">Could not load the lot.</p>
  if (!record.data) return <p className="text-ink-muted">Loading...</p>

  const lot = record.data
  const label = (text: string) => <span className="text-sm text-ink-muted">{text}</span>

  return (
    <section className="space-y-6">
      <PageHeader back="/lots" backLabel="All lots" title={`Lot ${lot.number}`} actions={<IconButton showText variant="secondary" icon="tag" label="Print label" onClick={() => setPrinting(true)} />}>
        {lot.material_code} - {lot.material} · in stock <strong>{`${qty(lot.balance)} ${lot.unit}`}</strong> · received {lot.received_date}
        {lot.supplier ? ` from ${lot.supplier}` : ''} · {labelOf(OWNERSHIP, lot.ownership)}
        {lot.order ? ` · order ${lot.order}` : ''}
        {lot.shade_lot ? ` · shade ${lot.shade_lot}` : ''}
        {lot.certification ? ` · ${lot.certification} ${lot.certificate_number ?? ''}` : ''} · inspection: {lot.inspection_result ? labelOf(INSPECTION_RESULTS, lot.inspection_result) : 'not done'}
      </PageHeader>

      <div className="space-y-2">
        <h2 className="text-lg font-semibold">Where it is</h2>
        <Table headers={['Location', 'Quantity']} empty="Nothing left in stock." rows={lot.balances.map((b) => [b.location, `${qty(b.quantity)} ${lot.unit}`])} />
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        {can('lots.inspect') && (
          <ActionForm title="Record inspection" submit="Save inspection" start={{ inspected_date: today() }} onSubmit={(body) => run(() => api.request('POST', `/v1/lots/${lot.id}/inspections`, { body }), 'Inspection saved')}>
            {(field) => (
              <>
                <label>
                  {label('Inspected on')}
                  <input className="field" type="date" required {...field('inspected_date')} />
                </label>
                <label>
                  {label('Result')}
                  <select className="field" required {...field('result')}>
                    <option value="">Choose...</option>
                    {INSPECTION_RESULTS.map((o) => (
                      <option key={o.value} value={o.value}>
                        {o.label}
                      </option>
                    ))}
                  </select>
                </label>
                <label>
                  {label(`Quantity inspected (${lot.unit})`)}
                  <input className="field" inputMode="decimal" {...field('inspected_quantity')} />
                </label>
                <label>
                  {label('Defect points')}
                  <input className="field" inputMode="numeric" {...field('defect_points')} />
                </label>
                <label className="sm:col-span-2">
                  {label('Note')}
                  <input className="field" {...field('note')} />
                </label>
              </>
            )}
          </ActionForm>
        )}
        {can('stock.transfer') && lot.balances.length > 0 && (
          <ActionForm title="Move to another location" submit="Move" start={{ transferred_date: today(), from_location_id: String(lot.balances[0]!.location_id) }} onSubmit={(body) => run(() => api.request('POST', `/v1/lots/${lot.id}/transfers`, { body }), 'Moved')}>
            {(field) => (
              <>
                <label>
                  {label('From')}
                  <select className="field" required {...field('from_location_id')}>
                    {lot.balances.map((b) => (
                      <option key={b.location_id} value={b.location_id}>
                        {b.location} ({qty(b.quantity)})
                      </option>
                    ))}
                  </select>
                </label>
                <label>
                  {label('To')}
                  <select className="field" required {...field('to_location_id')}>
                    <option value="">Choose...</option>
                    {locations.map((l) => (
                      <option key={l.id} value={l.id}>
                        {l.label}
                      </option>
                    ))}
                  </select>
                </label>
                <label>
                  {label(`Quantity (${lot.unit})`)}
                  <input className="field" inputMode="decimal" required {...field('quantity')} />
                </label>
                <label>
                  {label('Moved on')}
                  <input className="field" type="date" required {...field('transferred_date')} />
                </label>
              </>
            )}
          </ActionForm>
        )}
        {can('adjustments.create') && lot.balances.length > 0 && (
          <ActionForm
            title="Adjust or write off"
            submit="Send for approval"
            start={{ adjusted_date: today(), type: 'adjustment', location_id: String(lot.balances[0]!.location_id) }}
            onSubmit={(body) => run(() => api.request('POST', '/v1/adjustments', { body: { ...body, lot_id: lot.id } }), 'Sent for approval')}
          >
            {(field) => (
              <>
                <label>
                  {label('Type')}
                  <select className="field" required {...field('type')}>
                    {ADJUSTMENT_TYPES.map((o) => (
                      <option key={o.value} value={o.value}>
                        {o.label}
                      </option>
                    ))}
                  </select>
                </label>
                <label>
                  {label('Location')}
                  <select className="field" required {...field('location_id')}>
                    {lot.balances.map((b) => (
                      <option key={b.location_id} value={b.location_id}>
                        {b.location} ({qty(b.quantity)})
                      </option>
                    ))}
                  </select>
                </label>
                <label>
                  {label(`Quantity (${lot.unit}); a count correction can be negative`)}
                  <input className="field" required {...field('quantity')} />
                </label>
                <label>
                  {label('Date')}
                  <input className="field" type="date" required {...field('adjusted_date')} />
                </label>
                <label className="sm:col-span-2">
                  {label('Reason')}
                  <input className="field" required {...field('reason')} />
                </label>
              </>
            )}
          </ActionForm>
        )}
        {can('lots.return') && lot.supplier && lot.balances.length > 0 && (
          <ActionForm title="Return to supplier" submit="Return goods" start={{ returned_date: today(), location_id: String(lot.balances[0]!.location_id) }} onSubmit={(body) => run(() => api.request('POST', `/v1/lots/${lot.id}/returns`, { body }), 'Returned')}>
            {(field) => (
              <>
                <label>
                  {label('From location')}
                  <select className="field" required {...field('location_id')}>
                    {lot.balances.map((b) => (
                      <option key={b.location_id} value={b.location_id}>
                        {b.location} ({qty(b.quantity)})
                      </option>
                    ))}
                  </select>
                </label>
                <label>
                  {label(`Quantity (${lot.unit})`)}
                  <input className="field" inputMode="decimal" required {...field('quantity')} />
                </label>
                <label>
                  {label('Returned on')}
                  <input className="field" type="date" required {...field('returned_date')} />
                </label>
                <label>
                  {label('Reason')}
                  <input className="field" required {...field('reason')} />
                </label>
              </>
            )}
          </ActionForm>
        )}
      </div>

      {lot.inspections.length > 0 && (
        <div className="space-y-2">
          <h2 className="text-lg font-semibold">Inspections</h2>
          <Table
            headers={['Date', 'Result', 'Quantity', 'Defect points', 'By', 'Note']}
            rows={lot.inspections.map((i) => [i.inspected_date, labelOf(INSPECTION_RESULTS, i.result), i.inspected_quantity ? qty(i.inspected_quantity) : '-', i.defect_points ?? '-', i.inspected_by ?? '-', i.note ?? ''])}
          />
        </div>
      )}
      {lot.returns.length > 0 && (
        <div className="space-y-2">
          <h2 className="text-lg font-semibold">Returned to supplier</h2>
          <Table headers={['Return', 'Date', 'Quantity', 'From', 'Reason']} rows={lot.returns.map((r) => [r.number, r.returned_date, qty(r.quantity), r.location, r.reason])} />
        </div>
      )}
      <div className="space-y-2">
        <h2 className="text-lg font-semibold">Stock ledger</h2>
        <Table headers={['Date', 'Movement', 'Location', 'Quantity']} rows={lot.entries.map((e) => [e.entry_date, e.type, e.location, qty(e.quantity)])} />
      </div>

      <AttachmentPanel type="lot" id={lot.id} canEdit={can('lots.update')} />

      <PrintDialog open={printing} title="Lot label" onClose={() => setPrinting(false)}>
        <LabelSheet columns={1} labels={[{ code: lot.number, title: lot.number, lines: [`${lot.material_code} - ${lot.material}`, `Received ${lot.received_date}${lot.shade_lot ? ` · shade ${lot.shade_lot}` : ''}`] }]} />
      </PrintDialog>
    </section>
  )
}
