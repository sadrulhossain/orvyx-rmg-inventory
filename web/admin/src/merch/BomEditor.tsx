import { useState } from 'react'
import { ApiError } from '@orvyx/api-client'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'
import { showError, useOptions, type Option } from './data'

export interface BomLine {
  material_id: number | string
  colour_id: number | string | null
  size_id: number | string | null
  consumption: string
  wastage_percent: string
}

const blankLine: BomLine = { material_id: '', colour_id: '', size_id: '', consumption: '', wastage_percent: '0' }

/** What is sent: empty colour or size means every colour or size. */
export const bomPayload = (lines: BomLine[]) =>
  lines.map((l) => ({
    material_id: l.material_id || null,
    colour_id: l.colour_id || null,
    size_id: l.size_id || null,
    consumption: l.consumption || null,
    wastage_percent: l.wastage_percent || '0',
  }))

/** A bill of materials as an editable grid; saving replaces the whole list. */
export function BomEditor({ initial, canEdit, onSave }: { initial: BomLine[]; canEdit: boolean; onSave: (lines: ReturnType<typeof bomPayload>) => Promise<unknown> }) {
  const [lines, setLines] = useState<BomLine[]>(initial)
  const [errors, setErrors] = useState<Record<string, string[]>>({})
  const [busy, setBusy] = useState(false)
  const materials = useOptions('materials')
  const colours = useOptions('colours')
  const sizes = useOptions('sizes')
  const set = (index: number, patch: Partial<BomLine>) => setLines((all) => all.map((l, i) => (i === index ? { ...l, ...patch } : l)))

  async function save() {
    setBusy(true)
    setErrors({})
    try {
      await onSave(bomPayload(lines))
      toast.success('Materials saved')
    } catch (error) {
      if (error instanceof ApiError) setErrors(error.details ?? {})
      showError(error, 'Could not save the materials')
    } finally {
      setBusy(false)
    }
  }

  const select = (index: number, field: 'material_id' | 'colour_id' | 'size_id', label: string, options: Option[], blank: string) => (
    <select className="field" disabled={!canEdit} aria-label={`${label}, line ${index + 1}`} value={String(lines[index]![field] ?? '')} onChange={(e) => set(index, { [field]: e.target.value })}>
      <option value="">{blank}</option>
      {options.map((o) => (
        <option key={o.id} value={o.id}>
          {o.label}
        </option>
      ))}
    </select>
  )
  const decimal = (index: number, field: 'consumption' | 'wastage_percent', label: string) => (
    <input className="field !w-28 text-right" inputMode="decimal" disabled={!canEdit} aria-label={`${label}, line ${index + 1}`} value={lines[index]![field]} onChange={(e) => set(index, { [field]: e.target.value })} />
  )

  return (
    <div className="space-y-2">
      <div className="card overflow-x-auto">
        <table className="w-full text-left">
          <thead className="border-b border-line bg-surface-muted text-sm text-ink-muted">
            <tr>
              {['Material', 'Garment colour', 'Garment size', 'Per piece', 'Wastage %', ''].map((h) => (
                <th key={h} scope="col" className="px-2 py-2">
                  {h}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {lines.length === 0 && (
              <tr>
                <td colSpan={6} className="px-3 py-3 text-ink-muted">
                  No materials yet.
                </td>
              </tr>
            )}
            {lines.map((_, i) => {
              const problem = Object.entries(errors).find(([key]) => key.startsWith(`lines.${i}.`))?.[1][0]

              return (
                <tr key={i} className="border-b border-line align-top last:border-0">
                  <td className="min-w-52 px-2 py-1">
                    {select(i, 'material_id', 'Material', materials, 'Choose...')}
                    {problem && <p className="text-sm text-danger">{problem}</p>}
                  </td>
                  <td className="px-2 py-1">{select(i, 'colour_id', 'Garment colour', colours, 'All colours')}</td>
                  <td className="px-2 py-1">{select(i, 'size_id', 'Garment size', sizes, 'All sizes')}</td>
                  <td className="px-2 py-1">{decimal(i, 'consumption', 'Per piece')}</td>
                  <td className="px-2 py-1">{decimal(i, 'wastage_percent', 'Wastage')}</td>
                  <td className="px-2 py-1">{canEdit && <IconButton variant="row-danger" icon="trash" label={`Remove line ${i + 1}`} onClick={() => setLines(lines.filter((__, n) => n !== i))} />}</td>
                </tr>
              )
            })}
          </tbody>
        </table>
      </div>
      <p className="text-sm text-ink-muted">Consumption is in the material's stock unit.</p>
      {canEdit && (
        <div className="flex justify-end gap-2">
          <IconButton showText variant="secondary" icon="plus" label="Add line" onClick={() => setLines([...lines, { ...blankLine }])} />
          <IconButton showText variant="primary" icon="save" label="Save materials" disabled={busy} onClick={() => void save()} />
        </div>
      )}
    </div>
  )
}
