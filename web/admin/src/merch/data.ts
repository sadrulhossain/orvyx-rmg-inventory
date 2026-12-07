import { useQuery } from '@tanstack/react-query'
import { ApiError } from '@orvyx/api-client'
import { api } from '../api'
import { toast } from '../components/Toast'

export interface Option {
  id: number
  label: string
}

/** Every choice from `GET <resource>/options`. */
export function useOptions(resource: string, enabled = true): Option[] {
  const query = useQuery({
    queryKey: ['options', `/v1/${resource}/options`, 'raw'],
    enabled,
    staleTime: 60_000,
    queryFn: async () => ((await api.request('GET', `/v1/${resource}/options`)) as { data: Option[] }).data,
  })

  return query.data ?? []
}

/** The first message of a refused save, or a general one. */
export function showError(error: unknown, fallback: string): void {
  const first = error instanceof ApiError ? Object.values(error.details ?? {})[0]?.[0] : undefined
  toast.error(first ?? fallback)
}

/** Today in the factory's timezone, as YYYY-MM-DD. */
export const today = () => new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dhaka' }).format(new Date())

export const ORDER_STATUSES = [
  { value: 'draft', label: 'Draft' },
  { value: 'confirmed', label: 'Confirmed' },
  { value: 'closed', label: 'Closed' },
  { value: 'cancelled', label: 'Cancelled' },
]

/** Keys of `packing_methods` in the API's config/inventory.php. */
export const PACKING_METHODS = [
  { value: 'solid_solid', label: 'Solid colour, solid size' },
  { value: 'solid_assorted', label: 'Solid colour, assorted sizes' },
  { value: 'assorted', label: 'Assorted colours and sizes' },
]

export const statusLabel = (status: unknown) => ORDER_STATUSES.find((s) => s.value === status)?.label ?? String(status)
