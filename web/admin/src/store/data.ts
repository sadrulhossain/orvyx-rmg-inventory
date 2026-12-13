const options = (labels: Record<string, string>) => Object.entries(labels).map(([value, label]) => ({ value, label }))

/** Keys of `issue_destinations` and `movements` in the API's config/inventory.php. */
export const DESTINATIONS = options({ section: 'Section', office: 'Office', external: 'Outside the factory' })
export const MOVEMENTS = options({ opening: 'Opening stock', receipt: 'Receipt', issue: 'Issue', return: 'Return to store', supplier_return: 'Return to supplier', transfer: 'Transfer', adjustment: 'Adjustment', damage: 'Damage' })

export const ISSUE_REQUEST_STATUSES = options({ draft: 'Draft', submitted: 'Waiting for approval', approved: 'Approved', rejected: 'Rejected', issued: 'Issued', cancelled: 'Cancelled' })
export const ADJUSTMENT_STATUSES = options({ submitted: 'Waiting for approval', approved: 'Approved', rejected: 'Rejected' })
export const ADJUSTMENT_TYPES = options({ adjustment: 'Count correction', damage: 'Damage' })
export const COUNT_STATUSES = options({ open: 'Counting', submitted: 'Waiting for approval', approved: 'Approved', rejected: 'Rejected', cancelled: 'Cancelled' })
