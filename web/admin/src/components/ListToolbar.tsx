import { useQuery } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { api } from '../api'
import { IconButton } from './IconButton'

export interface ListFilter {
  /** Query key the API accepts. */
  name: string
  label: string
  options?: { value: string; label: string }[]
  /** Choices from the API instead: a `<resource>/options` endpoint. */
  optionsEndpoint?: string
}

/** Search box (sent after a short pause), one select per filter, and the CSV buttons. */
export function ListToolbar({
  search,
  filters = [],
  values,
  onChange,
  onExport,
  onImport,
  onLabels,
}: {
  search: boolean
  filters?: ListFilter[]
  values: Record<string, string>
  onChange: (name: string, value: string) => void
  onExport?: () => void
  onImport?: () => void
  onLabels?: () => void
}) {
  const [term, setTerm] = useState(values.search ?? '')

  useEffect(() => {
    if (term === (values.search ?? '')) return
    const timer = setTimeout(() => onChange('search', term), 300)

    return () => clearTimeout(timer)
  }, [term, values.search, onChange])

  if (!search && filters.length === 0 && !onExport && !onImport && !onLabels) return null

  return (
    <div className="flex flex-wrap items-center gap-2">
      {search && <input type="search" className="field !w-64" placeholder="Search..." aria-label="Search" value={term} onChange={(e) => setTerm(e.target.value)} />}
      {filters.map((f) => (
        <FilterSelect key={f.name} filter={f} value={values[f.name] ?? ''} onChange={(value) => onChange(f.name, value)} />
      ))}
      <span className="ml-auto flex gap-2">
        {onLabels && <IconButton showText variant="secondary" icon="printer" label="Print labels" onClick={onLabels} />}
        {onImport && <IconButton showText variant="secondary" icon="upload" label="Import CSV" onClick={onImport} />}
        {onExport && <IconButton showText variant="secondary" icon="download" label="Export CSV" onClick={onExport} />}
      </span>
    </div>
  )
}

function FilterSelect({ filter, value, onChange }: { filter: ListFilter; value: string; onChange: (value: string) => void }) {
  const remote = useQuery({
    queryKey: ['options', filter.optionsEndpoint],
    enabled: filter.optionsEndpoint !== undefined,
    staleTime: 60_000,
    queryFn: async () => ((await api.request('GET', filter.optionsEndpoint!)) as { data: { id: number; label: string }[] }).data.map((o) => ({ value: String(o.id), label: o.label })),
  })
  const options = filter.options ?? remote.data ?? []

  return (
    <select className="field !w-auto" aria-label={filter.label} value={value} onChange={(e) => onChange(e.target.value)}>
      <option value="">{filter.label}: all</option>
      {options.map((o) => (
        <option key={o.value} value={o.value}>
          {o.label}
        </option>
      ))}
    </select>
  )
}
