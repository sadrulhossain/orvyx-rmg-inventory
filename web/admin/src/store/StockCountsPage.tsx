import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { Link, useNavigate } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { IconButton } from '../components/IconButton'
import { showError, today, useOptions } from '../merch/data'
import { DIVISIONS, labelOf } from '../purchasing/data'
import { Table } from '../purchasing/ui'
import { COUNT_STATUSES } from './data'

interface Row {
  id: number
  number: string
  division: string | null
  location: string | null
  count_date: string
  status: string
}

/** Count sheets: start one for a division and/or a location, then open it to count. */
export function StockCountsPage() {
  const can = useAuth((s) => s.can)
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const locations = useOptions('locations', can('stock_counts.create'))
  const [values, setValues] = useState<Record<string, string>>({ count_date: today() })
  const list = useQuery({ queryKey: ['crud', 'stock-counts'], queryFn: async () => ((await api.request('GET', '/v1/stock-counts')) as { data: Row[] }).data })
  const field = (name: string) => ({ value: values[name] ?? '', onChange: (e: { target: { value: string } }) => setValues((v) => ({ ...v, [name]: e.target.value })) })

  async function start(event: FormEvent) {
    event.preventDefault()
    const body = Object.fromEntries(Object.entries(values).filter(([, v]) => v !== ''))

    try {
      const made = (await api.request('POST', '/v1/stock-counts', { body })) as { data: { id: number } }
      await queryClient.invalidateQueries({ queryKey: ['crud'] })
      void navigate(`/stock-counts/${made.data.id}`)
    } catch (error) {
      showError(error, 'Could not make the count sheet')
    }
  }

  return (
    <section className="space-y-6">
      <h1 className="text-2xl font-semibold">Stock counts</h1>

      {can('stock_counts.create') && (
        <form className="card grid gap-3 p-4 sm:grid-cols-3" onSubmit={(e) => void start(e)} aria-label="New count sheet">
          <h2 className="text-lg font-semibold sm:col-span-3">New count sheet</h2>
          <label>
            <span className="text-sm text-ink-muted">Store division</span>
            <select className="field" {...field('division')}>
              <option value="">Any</option>
              {DIVISIONS.map((d) => (
                <option key={d.value} value={d.value}>
                  {d.label}
                </option>
              ))}
            </select>
          </label>
          <label>
            <span className="text-sm text-ink-muted">Location</span>
            <select className="field" {...field('location_id')}>
              <option value="">Any</option>
              {locations.map((l) => (
                <option key={l.id} value={l.id}>
                  {l.label}
                </option>
              ))}
            </select>
          </label>
          <label>
            <span className="text-sm text-ink-muted">Count date</span>
            <input className="field" type="date" required {...field('count_date')} />
          </label>
          <div className="flex justify-end sm:col-span-3">
            <IconButton type="submit" showText variant="primary" icon="plus" label="Make sheet" />
          </div>
        </form>
      )}

      <Table
        headers={['Count', 'Date', 'Division', 'Location', 'Status']}
        rows={(list.data ?? []).map((r) => [
          <Link key={r.id} to={`/stock-counts/${r.id}`} className="text-link underline">
            {r.number}
          </Link>,
          r.count_date,
          r.division ? labelOf(DIVISIONS, r.division) : 'Any',
          r.location ?? 'Any',
          labelOf(COUNT_STATUSES, r.status),
        ])}
      />
    </section>
  )
}
