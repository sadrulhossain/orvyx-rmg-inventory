const options = (labels: Record<string, string>) => Object.entries(labels).map(([value, label]) => ({ value, label }))

export const REQUISITION_STATUSES = options({ draft: 'Draft', submitted: 'Waiting for approval', approved: 'Approved', rejected: 'Rejected', ordered: 'Ordered', cancelled: 'Cancelled' })
export const PO_STATUSES = options({ draft: 'Draft', submitted: 'Waiting for approval', approved: 'Approved', partly_received: 'Partly received', received: 'Received', closed: 'Closed', cancelled: 'Cancelled' })
export const DELIVERY_STATUSES = options({ pending: 'Waiting for approval', approved: 'In stock', rejected: 'Rejected' })

/** Keys of `inspection_results`, `ownership` and `store_divisions` in the API's config/inventory.php. */
export const INSPECTION_RESULTS = options({ passed: 'Passed', failed: 'Failed', hold: 'On hold' })
export const OWNERSHIP = options({ own: 'Own', buyer_nominated: 'Buyer-nominated', free_issue: 'Free issue' })
export const DIVISIONS = options({ fabric: 'Fabric', trims: 'Trims and accessories', packing: 'Packing materials', finished_goods: 'Finished goods', scrap: 'Scrap and leftovers' })

/** Keys of `currencies` in the API's config/inventory.php. */
export const CURRENCIES = ['BDT', 'USD', 'EUR', 'CNY', 'INR'].map((value) => ({ value, label: value }))

export const labelOf = (list: { value: string; label: string }[], value: unknown) => list.find((o) => o.value === value)?.label ?? String(value ?? '')

/** "1250.5" taka -> 125050 paisa, without floating point. Anything else is returned as typed, so the API refuses it. */
export function toPaisa(taka: unknown): number | string {
  const text = String(taka ?? '').trim().replaceAll(',', '')
  const match = /^(\d+)(?:\.(\d{1,2}))?$/.exec(text)

  return match ? Number(match[1]) * 100 + Number((match[2] ?? '').padEnd(2, '0')) : text
}

/** 125050 paisa -> "1250.50". */
export function fromPaisa(paisa: unknown): string {
  const n = Number(paisa ?? 0)

  return `${n < 0 ? '-' : ''}${Math.trunc(Math.abs(n) / 100)}.${String(Math.abs(n % 100)).padStart(2, '0')}`
}

const SYMBOLS: Record<string, string> = { BDT: '৳', USD: '$', EUR: '€', CNY: 'CN¥', INR: '₹' }

/** For reading: "৳1,250.50"; pass the document's currency for "$1,250.50". */
export const money = (paisa: unknown, currency = 'BDT') => {
  const taka = fromPaisa(paisa).replace(/\B(?=(\d{3})+(?=\.))/g, ',')
  const symbol = SYMBOLS[currency] ?? `${currency} `

  // The minus goes first: after the symbol it is nearly invisible.
  return taka.startsWith('-') ? `-${symbol}${taka.slice(1)}` : `${symbol}${taka}`
}

/** "100.0000" -> "100", "0.5000" -> "0.5": the API's exact decimals without trailing zeros. */
export const qty = (value: unknown) => String(value ?? '').replace(/(\.\d*?)0+$/, '$1').replace(/\.$/, '')
