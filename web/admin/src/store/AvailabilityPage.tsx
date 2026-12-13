import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api'
import { qty } from '../purchasing/data'
import { Table } from '../purchasing/ui'

interface Row {
  material_id: number
  code: string
  name: string
  unit: string
  on_hand: string
  reserved: string
  available: string
  locations: { location: string; on_hand: string }[]
}

/** On hand, reserved for orders and available, per material with its locations. */
export function AvailabilityPage() {
  const [search, setSearch] = useState('')
  const list = useQuery({
    queryKey: ['crud', 'availability', search],
    queryFn: async () => ((await api.request('GET', '/v1/stock/availability', { query: { search, per_page: 100 } })) as { data: Row[] }).data,
  })

  return (
    <section className="space-y-4">
      <h1 className="text-2xl font-semibold">Stock availability</h1>
      <p className="text-ink-muted">Reserved stock is held for an order and is not available to other orders. Reservations belong to a material, so the reserved and available figures are the material&apos;s.</p>
      <input className="field max-w-sm" type="search" aria-label="Search materials" placeholder="Search materials" value={search} onChange={(e) => setSearch(e.target.value)} />
      <Table
        headers={['Material', 'On hand', 'Reserved', 'Available', 'Where']}
        rows={(list.data ?? []).map((r) => [
          `${r.code} - ${r.name}`,
          `${qty(r.on_hand)} ${r.unit}`,
          `${qty(r.reserved)} ${r.unit}`,
          <strong key={r.material_id}>{`${qty(r.available)} ${r.unit}`}</strong>,
          r.locations.map((l) => `${l.location}: ${qty(l.on_hand)}`).join(', '),
        ])}
      />
    </section>
  )
}
