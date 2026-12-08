import { create } from 'zustand'

export interface Batch {
  token: string
  staff: string
  expires_at: string
}

/** The open PIN batch on a shared computer. Memory only, like the sign-in tokens. */
export const useBatch = create<{ batch: Batch | null; set: (batch: Batch | null) => void }>((set) => ({
  batch: null,
  set: (batch) => set({ batch }),
}))

/** Sent with every API call; empty unless a batch is open and not yet expired. */
export function batchHeaders(now = Date.now()): Record<string, string> {
  const batch = useBatch.getState().batch

  return batch && Date.parse(batch.expires_at) > now ? { 'X-Station-Batch': batch.token } : {}
}
