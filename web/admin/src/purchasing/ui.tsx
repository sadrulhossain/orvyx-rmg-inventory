import { useQuery, useQueryClient } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { Link } from 'react-router'
import { api } from '../api'
import { toast } from '../components/Toast'
import { showError } from '../merch/data'

/** One record from `GET <path>`, and a way to reload it and the lists after a change. */
export function useRecord<T>(path: string) {
  const queryClient = useQueryClient()
  // One change moves other records (a check-in moves its purchase order), so each visit reloads.
  const record = useQuery({ queryKey: ['record', path], staleTime: 0, queryFn: async () => ((await api.request('GET', path)) as { data: T }).data })
  const refresh = () => Promise.all([['record', path], ['crud'], ['check-in-choices']].map((queryKey) => queryClient.invalidateQueries({ queryKey })))

  /** Runs a write, reloads, and says how it went. Resolves to whether it worked. */
  async function run(action: () => Promise<unknown>, done: string): Promise<boolean> {
    try {
      await action()
      await refresh()
      toast.success(done)

      return true
    } catch (error) {
      showError(error, 'Could not save')

      return false
    }
  }

  return { record, run }
}

export function PageHeader({ back, backLabel, title, children, actions }: { back: string; backLabel: string; title: string; children: ReactNode; actions?: ReactNode }) {
  return (
    <header className="flex flex-wrap items-start justify-between gap-3">
      <div>
        <Link to={back} className="text-sm text-link underline">
          {backLabel}
        </Link>
        <h1 className="text-2xl font-semibold">{title}</h1>
        <p className="text-ink-muted">{children}</p>
      </div>
      <div className="flex flex-wrap gap-2">{actions}</div>
    </header>
  )
}

/** A read-only table in a card. */
export function Table({ headers, rows, empty = 'Nothing yet.' }: { headers: string[]; rows: ReactNode[][]; empty?: string }) {
  if (rows.length === 0) return <p className="text-ink-muted">{empty}</p>

  return (
    <div className="card overflow-x-auto">
      <table className="w-full text-left">
        <thead className="border-b border-line bg-surface-muted text-sm text-ink-muted">
          <tr>
            {headers.map((h) => (
              <th key={h} scope="col" className="px-3 py-2">
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map((cells, i) => (
            <tr key={i} className="border-b border-line last:border-0">
              {cells.map((cell, n) => (
                <td key={n} className="px-3 py-2">
                  {cell}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
