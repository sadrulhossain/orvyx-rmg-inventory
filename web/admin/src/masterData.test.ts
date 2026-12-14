import { describe, expect, it } from 'vitest'
import { parseContacts } from './masterData'

describe('parseContacts', () => {
  it('reads one contact per line and skips blank lines', () => {
    expect(parseContacts('Rina | Sales | 017 | r@example.com\n\nKarim')).toEqual([
      { name: 'Rina', role: 'Sales', phone: '017', email: 'r@example.com' },
      { name: 'Karim', role: null, phone: null, email: null },
    ])
  })

  it('gives an empty list for nothing', () => {
    expect(parseContacts('')).toEqual([])
    expect(parseContacts(undefined)).toEqual([])
  })
})

describe('payload', () => {
  it('sends a cleared clearable number as null and leaves out another blank number', async () => {
    const { payload } = await import('./lib/crud')
    const fields = [
      { name: 'a', label: 'A', type: 'number' as const, clearable: true },
      { name: 'b', label: 'B', type: 'number' as const },
    ]

    expect(payload(fields, { a: '', b: '' })).toEqual({ a: null })
  })
})
