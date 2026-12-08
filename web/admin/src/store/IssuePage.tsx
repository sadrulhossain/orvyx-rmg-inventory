import { useState, type FormEvent } from 'react'
import { useParams } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { IconButton } from '../components/IconButton'
import { PrintDialog, PrintDocument } from '../components/Print'
import { today, useOptions } from '../merch/data'
import { labelOf, qty } from '../purchasing/data'
import { PageHeader, Table, useRecord } from '../purchasing/ui'
import { DESTINATIONS } from './data'

interface Line {
  id: number
  lot: string
  material: string
  material_code: string
  unit: string
  location_id: number
  location: string
  quantity: string
  returns: { number: string; returned_date: string; quantity: string; location: string; reason: string | null }[]
}

interface Issue {
  id: number
  number: string
  request: string
  order: string | null
  destination_type: string
  destination: string
  issued_date: string
  note: string | null
  issued_by: string | null
  lines: Line[]
}

export function IssuePage() {
  const { id } = useParams()
  const can = useAuth((s) => s.can)
  const { record, run } = useRecord<Issue>(`/v1/issues/${id}`)
  const locations = useOptions('locations', can('issues.return'))
  const [printing, setPrinting] = useState(false)
  const [values, setValues] = useState<Record<string, string>>({ returned_date: today() })

  if (record.isError) return <p role="alert" className="text-danger">Could not load the issue note.</p>
  if (!record.data) return <p className="text-ink-muted">Loading...</p>

  const issue = record.data
  const to = `${labelOf(DESTINATIONS, issue.destination_type)}: ${issue.destination}`
  const field = (name: string) => ({ value: values[name] ?? '', onChange: (e: { target: { value: string } }) => setValues((v) => ({ ...v, [name]: e.target.value })) })
  const label = (text: string) => <span className="text-sm text-ink-muted">{text}</span>
  const returns = issue.lines.flatMap((l) => l.returns.map((r) => ({ ...r, lot: l.lot })))

  async function takeBack(event: FormEvent) {
    event.preventDefault()
    const { line_id, ...body } = values
    const done = await run(() => api.request('POST', `/v1/issues/${issue.id}/lines/${line_id}/returns`, { body }), 'Taken back into stock')
    if (done) setValues({ returned_date: today() })
  }

  return (
    <section className="space-y-6">
      <PageHeader back="/issues" backLabel="All issues" title={`Issue note ${issue.number}`} actions={<IconButton showText variant="secondary" icon="printer" label="Print delivery note" onClick={() => setPrinting(true)} />}>
        {to}
        {issue.order ? ` · order ${issue.order}` : ''} · {issue.issued_date} · request {issue.request} · issued by {issue.issued_by ?? '-'}
        {issue.note ? ` · ${issue.note}` : ''}
      </PageHeader>

      <Table headers={['Material', 'Lot', 'From', 'Quantity']} rows={issue.lines.map((l) => [`${l.material_code} - ${l.material}`, l.lot, l.location, `${qty(l.quantity)} ${l.unit}`])} />

      {can('issues.return') && (
        <form className="card grid gap-3 p-4 sm:grid-cols-2" onSubmit={(e) => void takeBack(e)} aria-label="Return to store">
          <h2 className="text-lg font-semibold sm:col-span-2">Return to store</h2>
          <label>
            {label('Issued line')}
            <select className="field" required {...field('line_id')}>
              <option value="">Choose...</option>
              {issue.lines.map((l) => (
                <option key={l.id} value={l.id}>
                  {`${l.lot} - ${l.material} (${qty(l.quantity)} ${l.unit})`}
                </option>
              ))}
            </select>
          </label>
          <label>
            {label('Quantity')}
            <input className="field" inputMode="decimal" required {...field('quantity')} />
          </label>
          <label>
            {label('Put at location')}
            <select className="field" required {...field('location_id')}>
              <option value="">Choose...</option>
              {locations.map((l) => (
                <option key={l.id} value={l.id}>
                  {l.label}
                </option>
              ))}
            </select>
          </label>
          <label>
            {label('Returned on')}
            <input className="field" type="date" required {...field('returned_date')} />
          </label>
          <label className="sm:col-span-2">
            {label('Reason')}
            <input className="field" {...field('reason')} />
          </label>
          <div className="flex justify-end sm:col-span-2">
            <IconButton type="submit" showText variant="primary" icon="save" label="Take back" />
          </div>
        </form>
      )}

      {returns.length > 0 && (
        <div className="space-y-2">
          <h2 className="text-lg font-semibold">Returned</h2>
          <Table headers={['Return', 'Date', 'Lot', 'Quantity', 'To', 'Reason']} rows={returns.map((r) => [r.number, r.returned_date, r.lot, qty(r.quantity), r.location, r.reason ?? ''])} />
        </div>
      )}

      <PrintDialog open={printing} title="Delivery note" onClose={() => setPrinting(false)}>
        <PrintDocument
          title={`Delivery note ${issue.number}`}
          fields={[
            ['Date', issue.issued_date],
            ['To', to],
            ['Order', issue.order ?? '-'],
            ['Request', issue.request],
          ]}
          columns={[
            { key: 'material', header: 'Material' },
            { key: 'lot', header: 'Lot' },
            { key: 'quantity', header: 'Quantity', align: 'right' },
            { key: 'unit', header: 'Unit' },
          ]}
          rows={issue.lines.map((l) => ({ material: `${l.material_code} - ${l.material}`, lot: l.lot, quantity: qty(l.quantity), unit: l.unit }))}
          signatures={['Issued by', 'Checked by', 'Received by']}
        />
      </PrintDialog>
    </section>
  )
}
