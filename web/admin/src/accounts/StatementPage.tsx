import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { useParams } from 'react-router'
import { api } from '../api'
import { IconButton } from '../components/IconButton'
import { PrintDialog, PrintDocument } from '../components/Print'
import { toast } from '../components/Toast'
import { downloadFile } from '../lib/download'
import { money } from '../purchasing/data'
import { PageHeader, Table } from '../purchasing/ui'
import { isDirection } from './data'

interface Statement {
  party: string
  opening: number
  closing: number
  lines: { date: string; kind: string; reference: string; charge: number; paid: number; balance: number }[]
}

const KINDS: Record<string, string> = { invoice: 'Invoice', payment: 'Payment', reversal: 'Reversal' }

export function StatementPage() {
  const { direction, id } = useParams()
  const [from, setFrom] = useState('')
  const [to, setTo] = useState('')
  const [printing, setPrinting] = useState(false)
  const params = Object.fromEntries(Object.entries({ from, to }).filter(([, v]) => v !== ''))
  const path = `/v1/statements/${direction}/${id}`
  const statement = useQuery({
    queryKey: ['record', path, params],
    enabled: isDirection(direction),
    staleTime: 0,
    queryFn: async () => ((await api.request('GET', `${path}?${new URLSearchParams(params)}`)) as { data: Statement }).data,
  })

  if (!isDirection(direction) || statement.isError) return <p role="alert" className="text-danger">Could not load the statement.</p>
  if (!statement.data) return <p className="text-ink-muted">Loading...</p>

  const s = statement.data
  const rows = s.lines.map((l) => [l.date, KINDS[l.kind] ?? l.kind, l.reference, l.charge ? money(l.charge) : '', l.paid ? money(l.paid) : '', money(l.balance)])

  return (
    <section className="space-y-4">
      <PageHeader
        back="/ageing"
        backLabel="Ageing and statements"
        title={`Statement: ${s.party}`}
        actions={
          <>
            <IconButton showText variant="secondary" icon="download" label="Export CSV" onClick={() => void downloadFile(`${path}/export`, 'statement.csv', params).catch(() => toast.error('Export failed'))} />
            <IconButton showText variant="secondary" icon="printer" label="Print" onClick={() => setPrinting(true)} />
          </>
        }
      >
        Brought forward {money(s.opening)} · balance <strong>{money(s.closing)}</strong> (a negative balance is an advance)
      </PageHeader>

      <div className="flex flex-wrap gap-3">
        <label>
          <span className="text-sm text-ink-muted">From</span>
          <input className="field" type="date" value={from} onChange={(e) => setFrom(e.target.value)} />
        </label>
        <label>
          <span className="text-sm text-ink-muted">To</span>
          <input className="field" type="date" value={to} onChange={(e) => setTo(e.target.value)} />
        </label>
      </div>

      <Table headers={['Date', 'Entry', 'Reference', 'Invoiced', 'Paid', 'Balance']} rows={rows} empty="No entries in this period." />

      <PrintDialog open={printing} title="Statement" onClose={() => setPrinting(false)}>
        <PrintDocument
          title={`Statement of ${s.party}`}
          fields={[
            ['Period', `${from || 'start'} to ${to || 'today'}`],
            ['Brought forward', money(s.opening)],
            ['Balance', money(s.closing)],
          ]}
          columns={[
            { key: 'date', header: 'Date' },
            { key: 'reference', header: 'Reference' },
            { key: 'charge', header: 'Invoiced', align: 'right' },
            { key: 'paid', header: 'Paid', align: 'right' },
            { key: 'balance', header: 'Balance', align: 'right' },
          ]}
          rows={s.lines.map((l) => ({ date: l.date, reference: l.reference, charge: l.charge ? money(l.charge) : '', paid: l.paid ? money(l.paid) : '', balance: money(l.balance) }))}
          signatures={['Prepared by', 'Confirmed by']}
        />
      </PrintDialog>
    </section>
  )
}
