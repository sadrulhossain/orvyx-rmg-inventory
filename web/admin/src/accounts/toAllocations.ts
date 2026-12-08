import { toPaisa } from '../purchasing/data'

/** Filled boxes only, in paisa. */
export const toAllocations = (values: Record<number, string>) =>
  Object.entries(values)
    .filter(([, amount]) => amount.trim() !== '')
    .map(([id, amount]) => ({ invoice_id: Number(id), amount: toPaisa(amount) }))
