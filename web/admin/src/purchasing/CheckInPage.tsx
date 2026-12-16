import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useNavigate } from 'react-router'
import { ApiError } from '@orvyx/api-client'
import { api } from '../api'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'
import { showError, today, useOptions, type Option } from '../merch/data'
import { qty, toPaisa } from './data'

interface OpenOrder {
  id: number
  number: string
  supplier: string
  currency: string
  lines: { id: number; material: string; unit: string; ordered: string; outstanding: string }[]
}

type Line = Record<string, string>

/** One line per order line still due, filled with what is outstanding: usually only the location needs choosing. */
export const linesFor = (order: OpenOrder | undefined, location: string): Line[] =>
  (order?.lines ?? []).filter((l) => qty(l.outstanding) !== '0').map((l) => ({ purchase_order_line_id: String(l.id), location_id: location, quantity: qty(l.outstanding) }))

export function CheckInPage() {
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const choices = useQuery({ queryKey: ['check-in-choices'], queryFn: async () => (await api.request('GET', '/v1/deliveries/open-orders')) as { data: OpenOrder[]; buyers: Option[] } })
  const locations = useOptions('locations')
  const materials = useOptions('materials')
  const certifications = useOptions('certifications')
  const [freeIssue, setFreeIssue] = useState(false)
  const [header, setHeader] = useState<Line>({ received_date: today() })
  const [lines, setLines] = useState<Line[]>([])
  const [errors, setErrors] = useState<Record<string, string[]>>({})
  const [busy, setBusy] = useState(false)

  const orders = choices.data?.data ?? []
  const order = orders.find((o) => String(o.id) === header.purchase_order_id)
  const setField = (name: string, value: string) => setHeader((h) => ({ ...h, [name]: value }))
  const setLine = (index: number, name: string, value: string) => setLines((all) => all.map((l, i) => (i === index ? { ...l, [name]: value } : l)))

  async function save() {
    setBusy(true)
    setErrors({})
    const body = {
      ...Object.fromEntries(Object.entries(header).filter(([, v]) => v !== '')),
      ...(header.invoice_amount ? { invoice_amount: toPaisa(header.invoice_amount) } : {}),
      lines: lines.map((l) => ({ ...Object.fromEntries(Object.entries(l).filter(([, v]) => v !== '')), quantity: l.quantity || '0' })),
    }
    try {
      const created = (await api.request('POST', '/v1/deliveries', { body })) as { data: { id: number; number: string } }
      await Promise.all([['check-in-choices'], ['crud']].map((queryKey) => queryClient.invalidateQueries({ queryKey })))
      toast.success(`${created.data.number} saved, waiting for approval`)
      void navigate(`/deliveries/${created.data.id}`)
    } catch (error) {
      if (error instanceof ApiError) setErrors(error.details ?? {})
      showError(error, 'Could not save the check-in')
    } finally {
      setBusy(false)
    }
  }

  const input = (name: string, label: string, type = 'text') => (
    <label>
      <span className="text-sm text-ink-muted">{label}</span>
      <input className="field" type={type} value={header[name] ?? ''} onChange={(e) => setField(name, e.target.value)} />
    </label>
  )
  const select = (index: number, name: string, label: string, options: Option[], blank = 'Choose...') => (
    <select className="field" aria-label={`${label}, line ${index + 1}`} value={lines[index]![name] ?? ''} onChange={(e) => setLine(index, name, e.target.value)}>
      <option value="">{blank}</option>
      {options.map((o) => (
        <option key={o.id} value={o.id}>
          {o.label}
        </option>
      ))}
    </select>
  )
  const text = (index: number, name: string, label: string, decimal = false) => (
    <input className={`field !w-24 ${decimal ? 'text-right' : ''}`} inputMode={decimal ? 'decimal' : undefined} aria-label={`${label}, line ${index + 1}`} value={lines[index]![name] ?? ''} onChange={(e) => setLine(index, name, e.target.value)} />
  )
  const poLines: Option[] = (order?.lines ?? []).map((l) => ({ id: l.id, label: `${l.material} (due ${qty(l.outstanding)} ${l.unit})` }))
  const blankLine = (): Line => ({ location_id: String(locations[0]?.id ?? '') })

  return (
    <section className="space-y-4">
      <header>
        <Link to="/deliveries" className="text-sm text-link underline">
          All check-ins
        </Link>
        <h1 className="text-2xl font-semibold">New check-in</h1>
      </header>

      <div className="card grid gap-3 p-4 sm:grid-cols-3">
        <label>
          <span className="text-sm text-ink-muted">Goods come from</span>
          <select
            className="field"
            value={freeIssue ? 'buyer' : 'order'}
            onChange={(e) => {
              setFreeIssue(e.target.value === 'buyer')
              setHeader({ received_date: header.received_date ?? today() })
              setLines([])
            }}
          >
            <option value="order">A purchase order</option>
            <option value="buyer">A buyer (free issue)</option>
          </select>
        </label>
        {freeIssue ? (
          <label>
            <span className="text-sm text-ink-muted">Buyer</span>
            <select
              className="field"
              value={header.buyer_id ?? ''}
              onChange={(e) => {
                setField('buyer_id', e.target.value)
                if (lines.length === 0) setLines([blankLine()])
              }}
            >
              <option value="">Choose...</option>
              {(choices.data?.buyers ?? []).map((b) => (
                <option key={b.id} value={b.id}>
                  {b.label}
                </option>
              ))}
            </select>
          </label>
        ) : (
          <label>
            <span className="text-sm text-ink-muted">Purchase order</span>
            <select
              className="field"
              value={header.purchase_order_id ?? ''}
              onChange={(e) => {
                setField('purchase_order_id', e.target.value)
                setLines(
                  linesFor(
                    orders.find((o) => String(o.id) === e.target.value),
                    String(locations[0]?.id ?? ''),
                  ),
                )
              }}
            >
              <option value="">Choose...</option>
              {orders.map((o) => (
                <option key={o.id} value={o.id}>
                  {o.number} - {o.supplier}
                </option>
              ))}
            </select>
          </label>
        )}
        {input('received_date', 'Received on', 'date')}
        {input('challan_number', 'Challan number')}
        {!freeIssue && input('invoice_number', 'Invoice number')}
        {!freeIssue && input('invoice_date', 'Invoice date', 'date')}
        {!freeIssue && input('invoice_amount', `Invoice amount (${order?.currency ?? 'BDT'})`)}
        {input('note', 'Note')}
      </div>

      {lines.length > 0 && (
        <div className="card overflow-x-auto">
          <table className="w-full text-left">
            <thead className="border-b border-line bg-surface-muted text-sm text-ink-muted">
              <tr>
                {['Material', 'Location', 'Good quantity', 'Damaged', 'Shade lot', ...(freeIssue ? ['Certification'] : []), 'Certificate no.', ''].map((h) => (
                  <th key={h} scope="col" className="px-2 py-2">
                    {h}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {lines.map((line, i) => {
                const problem = Object.entries(errors).find(([key]) => key.startsWith(`lines.${i}.`))?.[1][0]

                return (
                  <tr key={i} className="border-b border-line align-top last:border-0">
                    <td className="min-w-52 px-2 py-1">
                      {freeIssue ? select(i, 'material_id', 'Material', materials) : select(i, 'purchase_order_line_id', 'Material', poLines)}
                      {problem && <p className="text-sm text-danger">{problem}</p>}
                    </td>
                    <td className="min-w-40 px-2 py-1">{select(i, 'location_id', 'Location', locations)}</td>
                    <td className="px-2 py-1">{text(i, 'quantity', 'Good quantity', true)}</td>
                    <td className="px-2 py-1">{text(i, 'damaged_quantity', 'Damaged', true)}</td>
                    <td className="px-2 py-1">{text(i, 'shade_lot', 'Shade lot')}</td>
                    {freeIssue && <td className="min-w-36 px-2 py-1">{select(i, 'certification_id', 'Certification', certifications, 'None')}</td>}
                    <td className="px-2 py-1">{text(i, 'certificate_number', 'Certificate number')}</td>
                    <td className="flex gap-1 px-2 py-1">
                      {/* A second roll or shade of the same material. */}
                      <IconButton variant="row" icon="plus" label={`Split line ${i + 1}`} onClick={() => setLines([...lines.slice(0, i + 1), { ...line, quantity: '', damaged_quantity: '', shade_lot: '' }, ...lines.slice(i + 1)])} />
                      <IconButton variant="row-danger" icon="trash" label={`Remove line ${i + 1}`} onClick={() => setLines(lines.filter((_, n) => n !== i))} />
                    </td>
                  </tr>
                )
              })}
            </tbody>
          </table>
        </div>
      )}
      {locations.length === 0 && <p className="text-danger">Add a store location first (Store → Locations).</p>}
      <p className="text-sm text-ink-muted">Damaged goods are recorded and refused; they do not enter stock. Quantities are in the material's stock unit.</p>
      <div className="flex justify-end gap-2">
        {freeIssue && <IconButton showText variant="secondary" icon="plus" label="Add line" onClick={() => setLines([...lines, blankLine()])} />}
        <IconButton showText variant="primary" icon="save" label="Save check-in" disabled={busy || lines.length === 0} onClick={() => void save()} />
      </div>
    </section>
  )
}
