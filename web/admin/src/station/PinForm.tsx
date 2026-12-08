import { useState, type FormEvent } from 'react'
import { api } from '../api'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'
import { showError } from '../merch/data'

/** Your own PIN for the shared store computers. */
export function PinForm() {
  const [pin, setPin] = useState('')
  const [password, setPassword] = useState('')

  async function save(event: FormEvent) {
    event.preventDefault()
    try {
      await api.request('PATCH', '/v1/me', { body: { pin, current_password: password } })
      toast.success('PIN saved')
      setPin('')
      setPassword('')
    } catch (error) {
      showError(error, 'Could not save the PIN')
    }
  }

  return (
    <form className="card grid gap-3 p-4" onSubmit={(e) => void save(e)} aria-label="Store PIN">
      <h2 className="text-lg font-semibold">Store PIN</h2>
      <p className="text-sm text-ink-muted">4 to 6 digits, used on shared store computers to record entries in your name.</p>
      <label>
        <span className="text-sm text-ink-muted">New PIN</span>
        <input className="field" type="password" inputMode="numeric" autoComplete="off" required maxLength={6} value={pin} onChange={(e) => setPin(e.target.value)} />
      </label>
      <label>
        <span className="text-sm text-ink-muted">Your password</span>
        <input className="field" type="password" autoComplete="current-password" required value={password} onChange={(e) => setPassword(e.target.value)} />
      </label>
      <div className="flex justify-end">
        <IconButton type="submit" showText variant="primary" icon="save" label="Save PIN" />
      </div>
    </form>
  )
}
