import { useState } from 'react'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'
import { showError, useOptions } from './data'

export interface OrderLine {
  colour_id: number
  size_id: number
  quantity: number
}

/** "colourId:sizeId" => the text in that cell. */
export const toCells = (lines: OrderLine[]) => Object.fromEntries(lines.map((l) => [`${l.colour_id}:${l.size_id}`, String(l.quantity)]))

/** Filled cells of the shown colours and sizes. Anything that is not a whole number is sent as typed, so the API refuses it. */
export function toLines(cells: Record<string, string>, colours: number[], sizes: number[]) {
  return colours.flatMap((colour_id) =>
    sizes.flatMap((size_id) => {
      const text = (cells[`${colour_id}:${size_id}`] ?? '').trim()

      return text === '' || text === '0' ? [] : [{ colour_id, size_id, quantity: /^\d+$/.test(text) ? Number(text) : text }]
    }),
  )
}

const sum = (values: string[]) => values.reduce((total, v) => total + (/^\d+$/.test(v.trim()) ? Number(v) : 0), 0)

/** The colour x size grid. Tab moves across sizes, then down. */
export function Breakdown({ lines, canEdit, onSave }: { lines: OrderLine[]; canEdit: boolean; onSave: (lines: ReturnType<typeof toLines>) => Promise<unknown> }) {
  const [cells, setCells] = useState(() => toCells(lines))
  const [colourIds, setColourIds] = useState(() => [...new Set(lines.map((l) => l.colour_id))])
  const [sizeIds, setSizeIds] = useState(() => [...new Set(lines.map((l) => l.size_id))])
  const [busy, setBusy] = useState(false)
  const colours = useOptions('colours', canEdit || lines.length > 0)
  const sizes = useOptions('sizes', canEdit || lines.length > 0)
  // Sizes keep their own order (S, M, L), however they were added.
  const shownSizes = sizes.filter((s) => sizeIds.includes(s.id))
  const name = (id: number) => colours.find((c) => c.id === id)?.label ?? '...'

  async function save() {
    setBusy(true)
    try {
      await onSave(toLines(cells, colourIds, sizeIds))
      toast.success('Breakdown saved')
    } catch (error) {
      showError(error, 'Could not save the breakdown')
    } finally {
      setBusy(false)
    }
  }

  const adder = (label: string, all: { id: number; label: string }[], chosen: number[], set: (ids: number[]) => void) => (
    <select className="field !w-auto" aria-label={label} value="" onChange={(e) => e.target.value && set([...chosen, Number(e.target.value)])}>
      <option value="">{label}...</option>
      {all
        .filter((o) => !chosen.includes(o.id))
        .map((o) => (
          <option key={o.id} value={o.id}>
            {o.label}
          </option>
        ))}
    </select>
  )

  return (
    <div className="space-y-2">
      <div className="card w-fit max-w-full overflow-x-auto">
        <table className="text-left">
          <thead className="border-b border-line bg-surface-muted text-sm text-ink-muted">
            <tr>
              <th scope="col" className="px-3 py-2">
                Colour
              </th>
              {shownSizes.map((s) => (
                <th key={s.id} scope="col" className="px-2 py-2 text-right">
                  {s.label}
                </th>
              ))}
              <th scope="col" className="px-3 py-2 text-right">
                Total
              </th>
            </tr>
          </thead>
          <tbody>
            {colourIds.length === 0 && (
              <tr>
                <td colSpan={shownSizes.length + 2} className="px-3 py-3 text-ink-muted">
                  No quantities yet.
                </td>
              </tr>
            )}
            {colourIds.map((colour) => (
              <tr key={colour} className="border-b border-line last:border-0">
                <th scope="row" className="px-3 py-1 font-medium">
                  {name(colour)}
                </th>
                {shownSizes.map((s) => (
                  <td key={s.id} className="px-1 py-1">
                    <input
                      className="field !w-24 text-right"
                      inputMode="numeric"
                      disabled={!canEdit}
                      aria-label={`${name(colour)} ${s.label}`}
                      value={cells[`${colour}:${s.id}`] ?? ''}
                      onChange={(e) => setCells({ ...cells, [`${colour}:${s.id}`]: e.target.value })}
                    />
                  </td>
                ))}
                <td className="px-3 py-1 text-right tabular-nums">{sum(shownSizes.map((s) => cells[`${colour}:${s.id}`] ?? '')).toLocaleString()}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <p className="font-medium">Total: {sum(colourIds.flatMap((c) => shownSizes.map((s) => cells[`${c}:${s.id}`] ?? ''))).toLocaleString()} pieces</p>
      {canEdit && (
        <div className="flex flex-wrap justify-end gap-2">
          {adder('Add colour', colours, colourIds, setColourIds)}
          {adder('Add size', sizes, sizeIds, setSizeIds)}
          <IconButton showText variant="primary" icon="save" label="Save breakdown" disabled={busy} onClick={() => void save()} />
        </div>
      )}
    </div>
  )
}
