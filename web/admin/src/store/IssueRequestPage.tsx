import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { IconButton } from '../components/IconButton'
import { showError, today, useOptions } from '../merch/data'
import { labelOf, qty } from '../purchasing/data'
import { LineGrid } from '../purchasing/LineGrid'
import { PageHeader, Table, useRecord } from '../purchasing/ui'
import { DESTINATIONS, ISSUE_REQUEST_STATUSES } from './data'

interface IssueRequest {
  id: number
  number: string
  order: string | null
  destination_type: string
  destination: string
  needed_by: string | null
  note: string | null
  status: string
  next_statuses: string[]
  requested_by: string | null
  decided_by: string | null
  issue_id: number | null
  lines: { material_id: number; material: string; material_code: string; unit: string; quantity: string }[]
}

interface Available {
  lot_id: number
  lot: string
  material_id: number
  location_id: number
  location: string
  quantity: string
  shade_lot: string | null
  certification: string | null
  refusal: string | null
}

/** The storekeeper types how much to take from each lot; lots that may not be used say why. */
function IssueForm({ request }: { request: IssueRequest }) {
  const navigate = useNavigate()
  const [date, setDate] = useState(today())
  const [take, setTake] = useState<Record<string, string>>({})
  const available = useQuery({
    queryKey: ['record', 'available', request.id],
    staleTime: 0,
    queryFn: async () => ((await api.request('GET', `/v1/issue-requests/${request.id}/available`)) as { data: Available[] }).data,
  })

  if (!available.data) return <p className="text-ink-muted">Loading stock...</p>

  const key = (a: Available) => `${a.lot_id}:${a.location_id}`
  const lines = available.data.filter((a) => (take[key(a)] ?? '').trim() !== '').map((a) => ({ lot_id: a.lot_id, location_id: a.location_id, quantity: take[key(a)]!.trim() }))

  async function issue() {
    try {
      const created = (await api.request('POST', `/v1/issue-requests/${request.id}/issue`, { body: { issued_date: date, lines } })) as { data: { id: number } }
      void navigate(`/issues/${created.data.id}`)
    } catch (error) {
      showError(error, 'Could not issue')
    }
  }

  return (
    <div className="space-y-4">
      <h2 className="text-lg font-semibold">Issue from stock</h2>
      {request.lines.map((line) => (
        <div key={line.material_id} className="space-y-2">
          <h3 className="font-semibold">{`${line.material_code} - ${line.material}: ${qty(line.quantity)} ${line.unit} requested`}</h3>
          <Table
            headers={['Lot', 'Location', 'In stock', 'Shade', 'Certificate', 'Issue']}
            empty="None in stock."
            rows={available.data
              .filter((a) => a.material_id === line.material_id)
              .map((a) => [
                a.lot,
                a.location,
                qty(a.quantity),
                a.shade_lot ?? '-',
                a.certification ?? '-',
                a.refusal ? (
                  <span className="text-sm text-danger">{a.refusal}</span>
                ) : (
                  <input className="field !w-32 text-right" inputMode="decimal" aria-label={`Quantity from ${a.lot} at ${a.location}`} value={take[key(a)] ?? ''} onChange={(e) => setTake((t) => ({ ...t, [key(a)]: e.target.value }))} />
                ),
              ])}
          />
        </div>
      ))}
      <div className="flex flex-wrap items-end justify-end gap-3">
        <label>
          <span className="text-sm text-ink-muted">Issued on</span>
          <input className="field" type="date" value={date} onChange={(e) => setDate(e.target.value)} />
        </label>
        <IconButton showText variant="primary" icon="check" label="Issue goods" disabled={lines.length === 0} onClick={() => void issue()} />
      </div>
      <p className="text-sm text-ink-muted">A request is issued once. What is left out needs a new request.</p>
    </div>
  )
}

export function IssueRequestPage() {
  const { id } = useParams()
  const can = useAuth((s) => s.can)
  const { record, run } = useRecord<IssueRequest>(`/v1/issue-requests/${id}`)
  const materials = useOptions('materials')

  if (record.isError) return <p role="alert" className="text-danger">Could not load the request.</p>
  if (!record.data) return <p className="text-ink-muted">Loading...</p>

  const r = record.data
  const draft = r.status === 'draft'
  const move = (status: string, done: string) => void run(() => api.request('PATCH', `/v1/issue-requests/${r.id}/status`, { body: { status } }), done)

  return (
    <section className="space-y-6">
      <PageHeader
        back="/issue-requests"
        backLabel="All issue requests"
        title={`Issue request ${r.number}`}
        actions={
          <>
            {draft && can('issue_requests.update') && <IconButton showText variant="primary" icon="check" label="Submit for approval" onClick={() => move('submitted', 'Submitted')} />}
            {r.status === 'submitted' && can('issue_requests.approve') && (
              <>
                <IconButton showText variant="primary" icon="check" label="Approve" onClick={() => move('approved', 'Approved')} />
                <IconButton showText variant="secondary" icon="x" label="Reject" onClick={() => move('rejected', 'Rejected')} />
              </>
            )}
            {r.next_statuses.includes('cancelled') && can('issue_requests.update') && (
              <IconButton showText variant="secondary" icon="x" label="Cancel request" onClick={() => window.confirm(`Cancel ${r.number}?`) && move('cancelled', 'Cancelled')} />
            )}
          </>
        }
      >
        {`${labelOf(DESTINATIONS, r.destination_type)}: ${r.destination}`}
        {r.order ? ` · order ${r.order}` : ''}
        {r.needed_by ? ` · needed by ${r.needed_by}` : ''} · requested by {r.requested_by ?? '-'}
        {r.decided_by ? ` · decided by ${r.decided_by}` : ''} · <strong>{labelOf(ISSUE_REQUEST_STATUSES, r.status)}</strong>
        {r.note ? ` · ${r.note}` : ''}
      </PageHeader>

      {draft && can('issue_requests.update') ? (
        <LineGrid
          key={JSON.stringify(r.lines)}
          columns={[
            { name: 'material_id', label: 'Material', options: materials },
            { name: 'quantity', label: 'Quantity (stock unit)' },
          ]}
          initial={r.lines.map((l) => ({ material_id: String(l.material_id), quantity: qty(l.quantity) }))}
          onSave={(lines) => run(() => api.request('PUT', `/v1/issue-requests/${r.id}/lines`, { body: { lines } }), 'Lines saved')}
        />
      ) : (
        <Table headers={['Material', 'Quantity', 'Unit']} rows={r.lines.map((l) => [`${l.material_code} - ${l.material}`, qty(l.quantity), l.unit])} />
      )}

      {r.status === 'approved' && can('issues.create') && <IssueForm request={r} />}
      {r.issue_id && can('issues.view') && (
        <p>
          <Link className="text-link underline" to={`/issues/${r.issue_id}`}>
            Open the issue note
          </Link>
        </p>
      )}
    </section>
  )
}
