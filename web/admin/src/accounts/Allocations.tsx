import { useQuery } from '@tanstack/react-query'
import { api } from '../api'
import { money } from '../purchasing/data'
import { Table } from '../purchasing/ui'

interface OpenInvoice {
  id: number
  number: string
  invoice_date: string
  due_date: string | null
  open: number
}

/** A party's unpaid invoices in one currency with a box (major units) to put money against each. */
export function AllocationTable({ direction, partyId, currency, values, onChange }: { direction: string; partyId: string | number; currency: string; values: Record<number, string>; onChange: (values: Record<number, string>) => void }) {
  const invoices = useQuery({
    queryKey: ['record', 'open-invoices', direction, String(partyId), currency],
    enabled: Boolean(partyId),
    staleTime: 0,
    queryFn: async () => ((await api.request('GET', `/v1/payments/open-invoices?direction=${direction}&party_id=${partyId}&currency=${currency}`)) as { data: OpenInvoice[] }).data,
  })

  if (!partyId) return <p className="text-ink-muted">Choose the party to see its unpaid invoices.</p>
  if (!invoices.data) return <p className="text-ink-muted">Loading invoices...</p>

  return (
    <Table
      headers={['Invoice', 'Date', 'Due', 'To be paid', `Allocate (${currency})`]}
      empty={`No unpaid ${currency} invoices: the whole amount is an advance.`}
      rows={invoices.data.map((i) => [
        i.number,
        i.invoice_date,
        i.due_date ?? '-',
        money(i.open, currency),
        <input className="field !w-36 text-right" inputMode="decimal" aria-label={`Amount for invoice ${i.number}`} value={values[i.id] ?? ''} onChange={(e) => onChange({ ...values, [i.id]: e.target.value })} />,
      ])}
    />
  )
}
