import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { AttachmentPanel } from '../components/AttachmentPanel'
import { BomEditor, type BomLine } from './BomEditor'

interface Style {
  id: number
  code: string
  name: string
  buyer: string | null
  description: string | null
  bom_lines: BomLine[]
}

export function StylePage() {
  const { id } = useParams()
  const canEdit = useAuth((s) => s.can('styles.update'))
  const queryClient = useQueryClient()
  const style = useQuery({ queryKey: ['style', id], queryFn: async () => ((await api.request('GET', `/v1/styles/${id}`)) as { data: Style }).data })

  if (style.isError) return <p role="alert" className="text-danger">Could not load the style.</p>
  if (!style.data) return <p className="text-ink-muted">Loading...</p>

  const s = style.data

  return (
    <section className="space-y-4">
      <header>
        <Link to="/styles" className="text-sm text-link underline">
          All styles
        </Link>
        <h1 className="text-2xl font-semibold">
          {s.code} - {s.name}
        </h1>
        <p className="text-ink-muted">{[s.buyer, s.description].filter(Boolean).join(' · ')}</p>
      </header>
      <h2 className="text-lg font-semibold">Bill of materials</h2>
      <BomEditor
        key={JSON.stringify(s.bom_lines)}
        initial={s.bom_lines}
        canEdit={canEdit}
        onSave={async (lines) => {
          await api.request('PUT', `/v1/styles/${s.id}/bom`, { body: { lines } })
          await queryClient.invalidateQueries({ queryKey: ['style', id] })
          await queryClient.invalidateQueries({ queryKey: ['crud', '/v1/styles'] })
        }}
      />
      <div className="card p-4">
        <AttachmentPanel type="style" id={s.id} canEdit={canEdit} />
      </div>
    </section>
  )
}
