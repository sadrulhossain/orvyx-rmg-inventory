import { useState, type FormEvent } from 'react'
import { useNavigate } from 'react-router'
import { api } from '../api'
import { IconButton } from '../components/IconButton'
import { showError, today, useOptions } from '../merch/data'
import { toPaisa } from '../purchasing/data'
import { PageHeader } from '../purchasing/ui'
import { AllocationTable } from './Allocations'
import { DIRECTIONS, party } from './data'
import { toAllocations } from './toAllocations'

export function NewPaymentPage() {
  const navigate = useNavigate()
  const [values, setValues] = useState<Record<string, string>>({ direction: 'supplier_payment', payment_date: today() })
  const [allocations, setAllocations] = useState<Record<number, string>>({})
  const side = party(values.direction!)
  const parties = useOptions(side.resource)
  const methods = useOptions('payment-methods')

  const field = (name: string) => ({ value: values[name] ?? '', onChange: (e: { target: { value: string } }) => setValues((v) => ({ ...v, [name]: e.target.value })) })
  const label = (text: string) => <span className="text-sm text-ink-muted">{text}</span>

  /** Changing who is paid drops what was typed against the other one's invoices. */
  function choose(changes: Record<string, string>) {
    setValues((v) => ({ ...v, ...changes }))
    setAllocations({})
  }

  async function save(event: FormEvent) {
    event.preventDefault()
    const body = { ...values, amount: toPaisa(values.amount), allocations: toAllocations(allocations) }

    try {
      const created = (await api.request('POST', '/v1/payments', { body })) as { data: { id: number } }
      void navigate(`/payments/${created.data.id}`)
    } catch (error) {
      showError(error, 'Could not record the payment')
    }
  }

  const select = (name: string, text: string, list: { id: number; label: string }[], onChange: (value: string) => void) => (
    <label>
      {label(text)}
      <select className="field" required value={values[name] ?? ''} onChange={(e) => onChange(e.target.value)}>
        <option value="">Choose...</option>
        {list.map((o) => (
          <option key={o.id} value={o.id}>
            {o.label}
          </option>
        ))}
      </select>
    </label>
  )

  return (
    <section className="space-y-6">
      <PageHeader back="/payments" backLabel="All payments" title="New payment">
        It counts after approval. Anything not put against an invoice is kept as an advance.
      </PageHeader>
      <form className="space-y-4" onSubmit={(e) => void save(e)} aria-label="New payment">
        <div className="card grid gap-3 p-4 sm:grid-cols-3">
          <label>
            {label('Direction')}
            <select className="field" value={values.direction} onChange={(e) => choose({ direction: e.target.value, supplier_id: '', buyer_id: '' })}>
              {DIRECTIONS.map((o) => (
                <option key={o.value} value={o.value}>
                  {o.label}
                </option>
              ))}
            </select>
          </label>
          {select(side.field, side.label, parties, (value) => choose({ [side.field]: value }))}
          <label>
            {label('Date')}
            <input className="field" type="date" required {...field('payment_date')} />
          </label>
          {select('payment_method_id', 'Method', methods, (value) => setValues((v) => ({ ...v, payment_method_id: value })))}
          <label>
            {label('Transaction or cheque number')}
            <input className="field" {...field('transaction_number')} />
          </label>
          <label>
            {label('Amount (৳)')}
            <input className="field" inputMode="decimal" required {...field('amount')} />
          </label>
          <label className="sm:col-span-3">
            {label('Note')}
            <input className="field" {...field('note')} />
          </label>
        </div>
        <AllocationTable direction={values.direction!} partyId={values[side.field] ?? ''} values={allocations} onChange={setAllocations} />
        <div className="flex justify-end">
          <IconButton type="submit" showText variant="primary" icon="save" label="Record payment" />
        </div>
      </form>
    </section>
  )
}
