import React from 'react'
import { useParams } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { http } from '../api/http'

export default function ClientPortalPage() {
  const { token } = useParams()
  const portalQuery = useQuery({
    queryKey: ['portal', token],
    queryFn: async () => (await http.get(`/public/portal/${token}`)).data,
  })

  const [tag, setTag] = React.useState('passport')
  const [file, setFile] = React.useState(null)
  const [msg, setMsg] = React.useState('')

  const upload = async (e) => {
    e.preventDefault()
    setMsg('')
    if (!file) return
    const fd = new FormData()
    fd.append('file', file)
    fd.append('tag', tag)
    await http.post(`/public/portal/${token}/upload`, fd)
    setMsg('Uploaded ✅')
    setFile(null)
    portalQuery.refetch()
  }

  if (portalQuery.isLoading) return <div className="p-6 text-sm text-gray-600">Loading…</div>
  if (portalQuery.isError) return <div className="p-6 text-sm text-gray-600">Invalid or expired link.</div>

  const { branding, poa, requirements, documents } = portalQuery.data

  return (
    <div className="min-h-screen gradient-mesh">
      <div className="mx-auto max-w-4xl px-4 py-10">
        <div className="flex items-center justify-between">
          <div>
            <div className="text-xs font-semibold uppercase tracking-wide text-gray-500">Client Portal</div>
            <div className="mt-1 text-2xl font-bold text-gray-900">{branding.name}</div>
            <div className="mt-1 text-sm text-gray-600">POA #{poa.id} — {poa.client_name}</div>
          </div>
          <div className="h-10 w-10 rounded-2xl" style={{ background: branding.brand_color || '#111' }} />
        </div>

        <div className="mt-6 grid gap-4 md:grid-cols-2">
          <div className="card p-5">
            <div className="text-sm font-semibold text-gray-900">Checklist</div>
            <div className="mt-4 space-y-3">
              {requirements.map((r) => {
                const ok = documents.some((d) => (d.tag || d.pivot_tag) === r.doc_tag)
                return (
                  <div key={r.doc_tag} className="flex items-start gap-3">
                    <div className={`mt-0.5 h-5 w-5 rounded-lg border ${ok ? 'bg-gray-900 border-gray-900' : 'bg-white border-gray-300'}`} />
                    <div className="text-sm text-gray-800">
                      {r.label}
                      {r.required ? <span className="ml-2 text-xs font-semibold text-gray-500">required</span> : null}
                      <div className="text-xs text-gray-500">tag: {r.doc_tag}</div>
                    </div>
                  </div>
                )
              })}
            </div>
          </div>

          <div className="card p-5">
            <div className="text-sm font-semibold text-gray-900">Upload</div>
            <form onSubmit={upload} className="mt-4 space-y-3">
              <div>
                <label className="text-xs font-semibold text-gray-600">Document tag</label>
                <select className="input mt-1" value={tag} onChange={(e) => setTag(e.target.value)}>
                  {requirements.map((r) => (
                    <option key={r.doc_tag} value={r.doc_tag}>{r.doc_tag}</option>
                  ))}
                </select>
              </div>
              <input type="file" className="input" onChange={(e) => setFile(e.target.files?.[0] || null)} />
              <button className="btn-primary w-full" type="submit">Upload</button>
              {msg && <div className="text-xs text-gray-700">{msg}</div>}
            </form>

            <div className="mt-6">
              <div className="text-xs font-semibold text-gray-600">Uploaded documents</div>
              <div className="mt-2 space-y-2">
                {documents.map((d) => (
                  <div key={d.id} className="rounded-xl border border-gray-200 px-3 py-2 text-sm">
                    <div className="font-semibold text-gray-900">{d.name}</div>
                    <div className="text-xs text-gray-500">tag: {d.tag || '—'} · {Math.round(d.size_bytes/1024)} KB</div>
                  </div>
                ))}
                {documents.length === 0 && <div className="text-sm text-gray-500">No uploads yet.</div>}
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
