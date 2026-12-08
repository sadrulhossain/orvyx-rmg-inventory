import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { Link } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { BarChart } from '../components/BarChart'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'
import { downloadFile } from '../lib/download'
import { today } from '../merch/data'
import { DIVISIONS, labelOf, money, OWNERSHIP, qty } from '../purchasing/data'
import { Table } from '../purchasing/ui'

type Row = Record<string, string>

const QUANTITIES: Record<string, [key: string, header: string][]> = {
  movement: [
    ['opening', 'At start'],
    ['received', 'In'],
    ['issued', 'Out'],
    ['closing', 'At end'],
  ],
  'stock-age': [
    ['days_30', '0-30 days'],
    ['days_90', '31-90'],
    ['days_180', '91-180'],
    ['older', 'Over 180'],
    ['total', 'Total'],
  ],
}

export function ReportsPage() {
  const can = useAuth((s) => s.can)
  const [report, setReport] = useState('movement')
  const [from, setFrom] = useState(`${today().slice(0, 7)}-01`)
  const [to, setTo] = useState(today())
  const params: Record<string, string> = report === 'movement' ? { from, to } : {}
  const rows = useQuery({
    queryKey: ['record', 'report', report, params],
    staleTime: 0,
    queryFn: async () => ((await api.request('GET', `/v1/reports/${report}?${new URLSearchParams(params)}`)) as { data: Row[] }).data,
  })

  // Value per division, owners added together.
  const byDivision = DIVISIONS.map((d) => ({ label: d.label, value: (rows.data ?? []).filter((r) => r.division === d.value).reduce((sum, r) => sum + Number(r.value), 0) })).filter((d) => d.value > 0)

  return (
    <section className="space-y-4">
      <header className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold">Reports</h1>
          <p className="text-ink-muted">
            Also: <Link className="text-link underline" to="/stock-ledger">stock ledger</Link>
            {can('payments.reports') && (
              <>
                {' '}
                and <Link className="text-link underline" to="/ageing">supplier statements and ageing</Link>
              </>
            )}
            .
          </p>
        </div>
        <IconButton showText variant="secondary" icon="download" label="Export CSV" onClick={() => void downloadFile(`/v1/reports/${report}/export`, `${report}.csv`, params).catch(() => toast.error('Export failed'))} />
      </header>

      <div className="flex flex-wrap items-end gap-3">
        <label>
          <span className="text-sm text-ink-muted">Report</span>
          <select className="field" value={report} onChange={(e) => setReport(e.target.value)}>
            <option value="movement">Stock movement</option>
            <option value="stock-age">Stock age</option>
            {can('stock.value') && <option value="valuation">Valuation</option>}
          </select>
        </label>
        {report === 'movement' && (
          <>
            <label>
              <span className="text-sm text-ink-muted">From</span>
              <input className="field" type="date" value={from} onChange={(e) => setFrom(e.target.value)} />
            </label>
            <label>
              <span className="text-sm text-ink-muted">To</span>
              <input className="field" type="date" value={to} onChange={(e) => setTo(e.target.value)} />
            </label>
          </>
        )}
      </div>

      {rows.isError ? (
        <p role="alert" className="text-danger">Could not load the report.</p>
      ) : !rows.data ? (
        <p className="text-ink-muted">Loading...</p>
      ) : report === 'valuation' ? (
        <>
          {byDivision.length > 0 && <BarChart title="Stock value by division" variant="bars" data={byDivision} format={money} />}
          <Table headers={['Division', 'Owner', 'Value']} empty="No stock." rows={rows.data.map((r) => [labelOf(DIVISIONS, r.division), labelOf(OWNERSHIP, r.ownership), money(r.value)])} />
        </>
      ) : (
        <Table
          headers={['Code', 'Material', 'Unit', ...(QUANTITIES[report] ?? []).map(([, header]) => header)]}
          empty="No stock in this report."
          rows={rows.data.map((r) => [r.code, r.material, r.unit, ...(QUANTITIES[report] ?? []).map(([key]) => qty(r[key]))])}
        />
      )}
    </section>
  )
}
