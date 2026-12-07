import { useState } from 'react'
import { IconButton } from '../components/IconButton'
import type { Option } from '../merch/data'

export interface GridColumn {
  name: string
  label: string
  /** A dropdown when given; otherwise a decimal box. */
  options?: Option[]
  blank?: string
}

type Line = Record<string, string>

/** Document lines as an editable grid; saving replaces the whole list. */
export function LineGrid({ columns, initial, onSave }: { columns: GridColumn[]; initial: Line[]; onSave: (lines: Line[]) => Promise<unknown> }) {
  const [lines, setLines] = useState<Line[]>(initial)
  const set = (index: number, name: string, value: string) => setLines((all) => all.map((l, i) => (i === index ? { ...l, [name]: value } : l)))

  return (
    <div className="space-y-2">
      <div className="card overflow-x-auto">
        <table className="w-full text-left">
          <thead className="border-b border-line bg-surface-muted text-sm text-ink-muted">
            <tr>
              {[...columns.map((c) => c.label), ''].map((h) => (
                <th key={h} scope="col" className="px-2 py-2">
                  {h}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {lines.map((line, i) => (
              <tr key={i} className="border-b border-line last:border-0">
                {columns.map((c) => (
                  <td key={c.name} className={c.options ? 'min-w-48 px-2 py-1' : 'px-2 py-1'}>
                    {c.options ? (
                      <select className="field" aria-label={`${c.label}, line ${i + 1}`} value={line[c.name] ?? ''} onChange={(e) => set(i, c.name, e.target.value)}>
                        <option value="">{c.blank ?? 'Choose...'}</option>
                        {c.options.map((o) => (
                          <option key={o.id} value={o.id}>
                            {o.label}
                          </option>
                        ))}
                      </select>
                    ) : (
                      <input className="field !w-32 text-right" inputMode="decimal" aria-label={`${c.label}, line ${i + 1}`} value={line[c.name] ?? ''} onChange={(e) => set(i, c.name, e.target.value)} />
                    )}
                  </td>
                ))}
                <td className="px-2 py-1">
                  <IconButton variant="row-danger" icon="trash" label={`Remove line ${i + 1}`} onClick={() => setLines(lines.filter((_, n) => n !== i))} />
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <div className="flex justify-end gap-2">
        <IconButton showText variant="secondary" icon="plus" label="Add line" onClick={() => setLines([...lines, {}])} />
        <IconButton showText variant="primary" icon="save" label="Save lines" onClick={() => void onSave(lines)} />
      </div>
    </div>
  )
}
