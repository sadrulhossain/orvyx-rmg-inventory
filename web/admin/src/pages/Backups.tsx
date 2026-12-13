import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'
import { showError } from '../merch/data'
import { Table } from '../purchasing/ui'

interface Backup {
  name: string
  created_at: string
  files: { file: string; bytes: number; sha256: string }[]
  figures: { entries: number; total: string }
}

interface Check {
  check: string
  ok: boolean
  detail: string
}

const size = (bytes: number) => (bytes > 1_048_576 ? `${(bytes / 1_048_576).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`)

/** Make a backup, and verify one: checksums, then a test restore into a scratch database. Restoring is done by hand (docs/RESTORE.md). */
export function BackupsPage() {
  const queryClient = useQueryClient()
  const list = useQuery({ queryKey: ['crud', 'backups'], queryFn: async () => ((await api.request('GET', '/v1/backups')) as { data: Backup[] }).data })
  const [busy, setBusy] = useState<string | null>(null)
  const [results, setResults] = useState<Record<string, Check[]>>({})

  async function make() {
    setBusy('new')
    try {
      await api.request('POST', '/v1/backups')
      toast.success('Backup made')
      await queryClient.invalidateQueries({ queryKey: ['crud', 'backups'] })
    } catch (error) {
      showError(error, 'The backup failed')
    } finally {
      setBusy(null)
    }
  }

  async function verify(name: string) {
    setBusy(name)
    try {
      const { data } = (await api.request('POST', `/v1/backups/${name}/verify`)) as { data: { ok: boolean; checks: Check[] } }
      setResults((r) => ({ ...r, [name]: data.checks }))
      if (data.ok) toast.success('Backup verified')
      else toast.error('Verification failed. See the checks below.')
    } catch (error) {
      showError(error, 'Could not verify the backup')
    } finally {
      setBusy(null)
    }
  }

  return (
    <section className="space-y-6">
      <header className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold">Backups</h1>
          <p className="text-ink-muted">A database dump and a copy of the files, kept for the number of days set in Settings. Keep a copy off the server too. To restore, follow docs/RESTORE.md.</p>
        </div>
        <IconButton showText variant="primary" icon="save" label={busy === 'new' ? 'Working...' : 'Back up now'} disabled={busy !== null} onClick={() => void make()} />
      </header>

      <Table
        headers={['Backup', 'Made', 'Size', 'Ledger entries', 'Total stock', '']}
        empty="No backups yet."
        rows={(list.data ?? []).map((b) => [
          b.name,
          new Date(b.created_at).toLocaleString(),
          size(b.files.reduce((sum, f) => sum + f.bytes, 0)),
          String(b.figures.entries),
          b.figures.total,
          <IconButton key={b.name} showText variant="secondary" icon="check" label={busy === b.name ? 'Verifying...' : 'Verify'} disabled={busy !== null} onClick={() => void verify(b.name)} />,
        ])}
      />

      {Object.entries(results).map(([name, checks]) => (
        <div key={name} className="space-y-2">
          <h2 className="text-lg font-semibold">Checks for {name}</h2>
          <Table headers={['Check', 'Result', 'Detail']} rows={checks.map((c) => [c.check, c.ok ? 'OK' : <strong key={c.check} className="text-danger">Failed</strong>, c.detail])} />
        </div>
      ))}
    </section>
  )
}
