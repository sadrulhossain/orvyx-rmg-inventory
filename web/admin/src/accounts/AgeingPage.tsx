import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { Link } from 'react-router'
import { api } from '../api'
import { money } from '../purchasing/data'
import { Table } from '../purchasing/ui'

interface Row {
  party_id: number
  party: string
  not_due: number
  days_30: number
  days_60: number
  days_90: number
  older: number
  advance: number
  net: number
}

export function AgeingPage() {
  const [direction, setDirection] = useState('supplier_payment')
  const rows = useQuery({
    queryKey: ['record', 'ageing', direction],
    staleTime: 0,
    queryFn: async () => ((await api.request('GET', `/v1/ageing?direction=${direction}`)) as { data: Row[] }).data,
  })

  return (
    <section className="space-y-4">
      <header className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold">Ageing and statements</h1>
          <p className="text-ink-muted">Unpaid invoice amounts by days past due. Choose a name for its statement.</p>
        </div>
        <label>
          <span className="text-sm text-ink-muted">Show</span>
          <select className="field" value={direction} onChange={(e) => setDirection(e.target.value)}>
            <option value="supplier_payment">Owed to suppliers</option>
            <option value="buyer_receipt">Owed by buyers</option>
          </select>
        </label>
      </header>

      {rows.isError ? (
        <p role="alert" className="text-danger">Could not load.</p>
      ) : !rows.data ? (
        <p className="text-ink-muted">Loading...</p>
      ) : (
        <Table
          headers={[direction === 'buyer_receipt' ? 'Buyer' : 'Supplier', 'Not due', '1-30 days', '31-60', '61-90', 'Over 90', 'Advance', 'Net']}
          empty="Nothing is owed."
          rows={rows.data.map((r) => [
            <Link className="text-link underline" to={`/statements/${direction}/${r.party_id}`}>
              {r.party}
            </Link>,
            money(r.not_due),
            money(r.days_30),
            money(r.days_60),
            money(r.days_90),
            money(r.older),
            money(r.advance),
            money(r.net),
          ])}
        />
      )}
    </section>
  )
}
