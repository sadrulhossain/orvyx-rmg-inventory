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
