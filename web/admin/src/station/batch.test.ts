import { afterEach, expect, it } from 'vitest'
import { batchHeaders, useBatch } from './batch'

afterEach(() => useBatch.getState().set(null))

it('sends the batch only while it is open', () => {
  expect(batchHeaders()).toEqual({})

  useBatch.getState().set({ token: 't', staff: 'Rina', expires_at: new Date(10_000).toISOString() })

  expect(batchHeaders(9_000)).toEqual({ 'X-Station-Batch': 't' })
  expect(batchHeaders(10_001)).toEqual({})
})
