import { useQuery } from '@tanstack/react-query'
import { useEffect, useState, type FormEvent } from 'react'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { IconButton } from '../components/IconButton'
import { showError } from '../merch/data'
import { useBatch, type Batch } from './batch'

/** Shown on shared store computers only: who is entering, or a place to say so. */
export function StationBar() {
  const station = useAuth((s) => s.user?.is_station ?? false)
  const { batch, set } = useBatch()
  const [user, setUser] = useState('')
  const [pin, setPin] = useState('')
  const staff = useQuery({
    queryKey: ['station-staff'],
    enabled: station && !batch,
    staleTime: 0,
    queryFn: async () => ((await api.request('GET', '/v1/station/staff')) as { data: { id: number; name: string }[] }).data,
  })

  // The batch ends by itself, so the next person has to enter their own PIN.
  useEffect(() => {
    if (!batch) return
    const timer = window.setTimeout(() => set(null), Math.max(0, Date.parse(batch.expires_at) - Date.now()))

    return () => window.clearTimeout(timer)
  }, [batch, set])

  if (!station) return null

  async function open(event: FormEvent) {
    event.preventDefault()
    try {
      set(((await api.request('POST', '/v1/station/batches', { body: { user_id: Number(user), pin } })) as { data: Batch }).data)
      setUser('')
    } catch (error) {
      showError(error, 'Could not check the PIN')
    } finally {
      setPin('')
    }
  }

  async function done() {
    // Ask the API to forget the batch before this computer does.
    await api.request('DELETE', '/v1/station/batches').catch(() => undefined)
    set(null)
  }

  return (
    <div className="flex flex-wrap items-end gap-3 border-b border-line bg-surface-muted px-4 py-2">
      {batch ? (
        <>
          <p>
            Entering as <strong>{batch.staff}</strong>
          </p>
          <IconButton showText variant="secondary" icon="check" label="Done" onClick={() => void done()} />
        </>
      ) : (
        <form className="flex flex-wrap items-end gap-3" onSubmit={(e) => void open(e)} aria-label="Enter your PIN">
          <label>
            <span className="text-sm text-ink-muted">Your name</span>
            <select className="field" required value={user} onChange={(e) => setUser(e.target.value)}>
              <option value="">Choose...</option>
              {staff.data?.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.name}
                </option>
              ))}
            </select>
          </label>
          <label>
            <span className="text-sm text-ink-muted">PIN</span>
            <input className="field !w-28" type="password" inputMode="numeric" autoComplete="off" required maxLength={6} value={pin} onChange={(e) => setPin(e.target.value)} />
          </label>
          <IconButton type="submit" showText variant="primary" icon="check" label="Start" />
        </form>
      )}
    </div>
  )
}
