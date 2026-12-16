import { describe, expect, it } from 'vitest'
import { linesFor } from './CheckInPage'
import { fromPaisa, money, qty, toPaisa } from './data'

describe('money and quantities', () => {
  it('converts taka to paisa without floating point', () => {
    expect(toPaisa('1,250.5')).toBe(125050)
    expect(toPaisa('0.29')).toBe(29)
    expect(toPaisa('1.234')).toBe('1.234')
    expect(fromPaisa(125005)).toBe('1250.05')
    expect(money(123456789)).toBe('৳1,234,567.89')
    expect(money(-100000)).toBe('-৳1,000.00')
    expect(money(125000, 'USD')).toBe('$1,250.00')
    expect(money(-100, 'EUR')).toBe('-€1.00')
    expect(money(-5)).toBe('-৳0.05')
  })

  it('drops trailing zeros only after the point', () => {
    expect(['100.0000', '0.5000', '0.0000', '100'].map(qty)).toEqual(['100', '0.5', '0', '100'])
  })
})

describe('check-in lines', () => {
  it('starts with what each order line still needs', () => {
    const order = { id: 1, number: 'PO-1', supplier: 'Mill', currency: 'BDT', lines: [{ id: 5, material: 'A', unit: 'm', ordered: '10.0000', outstanding: '4.5000' }, { id: 6, material: 'B', unit: 'm', ordered: '3.0000', outstanding: '0.0000' }] }

    expect(linesFor(order, '2')).toEqual([{ purchase_order_line_id: '5', location_id: '2', quantity: '4.5' }])
  })
})
