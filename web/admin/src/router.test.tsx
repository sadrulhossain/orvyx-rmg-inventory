import type { ReactElement } from 'react'
import { expect, it } from 'vitest'
import { modules } from './modules'
import { router } from './router'

// Without a key React reuses one list page for the next, showing its rows with the new page's delete button.
it('gives every list screen its own page instance', () => {
  const screens = router.routes.flatMap((route) => route.children ?? [])

  for (const config of modules) {
    const route = screens.find((r) => r.path === config.path.slice(1)) as { element: ReactElement<{ children: ReactElement }> }

    expect(route.element.props.children.key).toBe(config.key)
  }
})
