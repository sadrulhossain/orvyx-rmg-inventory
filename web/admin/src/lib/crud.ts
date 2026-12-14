import { ApiError } from '@orvyx/api-client'
import type { CrudField } from '../components/CrudPage'

/** Initial form values: each field's `initial`. */
export function blank(fields: CrudField[]): Record<string, unknown> {
  return Object.fromEntries(
    fields.map((f) => {
      if (f.type === 'checkgroup') return [f.name, f.initial ?? []]

      return [f.name, f.initial ?? (f.type === 'checkbox' ? false : '')]
    }),
  )
}

/** Field values sent to the API: only configured fields, `''` for optional text becomes null. */
export function payload(fields: CrudField[], values: Record<string, unknown>): Record<string, unknown> {
  const entries = fields.map((f) => ({ n: f.name, v: values[f.name] === '' ? null : values[f.name], type: f.type, clearable: f.clearable }))

  // A blank number is left out: the API takes absent, not null, for those.
  return Object.fromEntries(entries.filter((e) => !(e.type === 'number' && e.v === null && !e.clearable)).map((e) => [e.n, e.v]))
}

/** First message per field from a 422 response; empty for any other error. */
export function fieldErrors(error: unknown): Record<string, string> {
  if (!(error instanceof ApiError) || !error.details) return {}

  return Object.fromEntries(Object.entries(error.details).map(([name, messages]) => [name, messages[0] ?? '']))
}
