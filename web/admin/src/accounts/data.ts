const options = (labels: Record<string, string>) => Object.entries(labels).map(([value, label]) => ({ value, label }))

/** Keys of `payments.directions` and `payments.invoice_statuses` in the API's config/inventory.php. */
export const DIRECTIONS = options({ supplier_payment: 'Payment to supplier', buyer_receipt: 'Receipt from buyer' })
export const INVOICE_STATUSES = options({ unpaid: 'Unpaid', partly_paid: 'Partly paid', paid: 'Paid' })
export const PAYMENT_STATUSES = options({ submitted: 'Waiting for approval', approved: 'Approved', rejected: 'Rejected' })

export const isDirection = (value: string | undefined): value is 'supplier_payment' | 'buyer_receipt' => value === 'supplier_payment' || value === 'buyer_receipt'

/** The options list and the party field of a direction. */
export const party = (direction: string) => (direction === 'buyer_receipt' ? { resource: 'buyers', field: 'buyer_id', label: 'Buyer' } : { resource: 'suppliers', field: 'supplier_id', label: 'Supplier' })
