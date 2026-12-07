import { describe, expect, it } from 'vitest'
import { bomPayload } from './BomEditor'
import { toCells, toLines } from './Breakdown'

describe('order breakdown', () => {
  it('sends only filled cells of the shown colours and sizes', () => {
    const cells = { ...toCells([{ colour_id: 1, size_id: 2, quantity: 30 }]), '1:3': '0', '1:4': ' ', '9:2': '5' }
    expect(toLines(cells, [1], [2, 3, 4])).toEqual([{ colour_id: 1, size_id: 2, quantity: 30 }])
  })

  it('passes text that is not a whole number through, so the API refuses it', () => {
    expect(toLines({ '1:2': '1.5' }, [1], [2])[0]?.quantity).toBe('1.5')
  })

  it('keeps quantities as text and blank colour or size as every one', () => {
    expect(bomPayload([{ material_id: '7', colour_id: '', size_id: null, consumption: '1.2345', wastage_percent: '' }])).toEqual([
      { material_id: '7', colour_id: null, size_id: null, consumption: '1.2345', wastage_percent: '0' },
    ])
  })
})
