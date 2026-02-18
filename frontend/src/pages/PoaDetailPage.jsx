import React from 'react'
import { useParams } from 'react-router-dom'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../api/http'

export default function PoaDetailPage() {
  const { id } = useParams()
  const qc = useQueryClient()
  const detailQuery = useQuery({
    queryKey: ['poa', id],
    queryFn: async () => {
      const { data } = await http.get(`/poas/${id}`)
      return data
    },
  })

  const [status, setStatus] = React.useState('')

  React.useEffect(() => {
    if (detailQuery.data?.poa?.status) setStatus(detailQuery.data.poa.status)
  }, [detailQuery.data])

  const updateStatus = async () => {
    await http.patch(`/poas/${id}`, { status })
    await qc.invalidateQueries({ queryKey: ['poa', id] })
    await qc.invalidateQueries({ queryKey: ['poas'] })
  }

  const createPortal = async () => {
    const { data } = await http.post(`/poas/${id}/portal-link`)
    window.navigator.clipboard?.writeText(data.portal_url)
    alert(`Portal link copied:\n${data.portal_url}`)
  }

  const downloadPack = () => {
    window.open(`${import.meta.env.VITE_API_URL || 'http://localhost:8080/api'}/poas/${id}/pack`, '_blank')
  }

  if (detailQuery.isLoading) return <div className="card p-6">Loading...</div>
  if (detailQuery.isError) return <div className="card p-6">Error loading POA</div>

  const { poa, requirements, documents, events } = detailQuery.data

  return (
    <div className="space-y-4">
      <div className="card p-6">
        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <div className="text-xs text-gray-500">POA #{poa.id}</div>
            <h1 className="text-xl font-bold tracking-tight text-gray-900">{poa.client_name}</h1>
            <div className="text-sm text-gray-600">{poa.client_email || '—'} · type: {poa.poa_type}</div>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            <select className="input w-48" value={status} onChange={(e) => setStatus(e.target.value)}>
              <option value="draft">draft</option>
              <option value="intake">intake</option>
              <option value="signing">signing</option>
              <option value="apostille">apostille</option>
              <option value="filed">filed</option>
              <option value="closed">closed</option>
            </select>
            <button className="btn-primary" onClick={updateStatus}>Save</button>
            <button className="btn-ghost" onClick={createPortal}>Portal link</button>
            <button className="btn-ghost" onClick={downloadPack}>Download pack</button>
          </div>
        </div>
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <div className="card p-6">
          <div className="mb-3 text-sm font-semibold text-gray-900">Checklist</div>
          <div className="space-y-2">
            {requirements?.length ? requirements.map((r) => {
              const uploaded = documents?.some(d => d.tag === r.doc_tag)
              return (
                <div key={r.doc_tag} className="flex items-center justify-between rounded-xl border border-gray-200 px-3 py-2">
                  <div>
                    <div className="text-sm font-semibold text-gray-900">{r.label}</div>
                    <div className="text-xs text-gray-500">tag: {r.doc_tag}{r.required ? ' · required' : ''}</div>
                  </div>
                  <div className={`text-xs font-semibold ${uploaded ? 'text-emerald-700' : 'text-gray-500'}`}>
                    {uploaded ? 'Uploaded' : 'Missing'}
                  </div>
                </div>
              )
            }) : <div className="text-sm text-gray-600">No requirements for this type.</div>}
          </div>
        </div>

        <div className="card p-6">
          <div className="mb-3 text-sm font-semibold text-gray-900">Documents</div>
          <div className="space-y-2">
            {documents?.length ? documents.map((d) => (
              <div key={d.id} className="flex items-center justify-between rounded-xl border border-gray-200 px-3 py-2">
                <div>
                  <div className="text-sm font-semibold text-gray-900">{d.name}</div>
                  <div className="text-xs text-gray-500">{d.mime || 'file'} · {d.tag || 'no tag'}</div>
                </div>
                <div className="text-xs text-gray-500">{d.uploaded_at ? new Date(d.uploaded_at).toLocaleString() : ''}</div>
              </div>
            )) : <div className="text-sm text-gray-600">No documents uploaded yet.</div>}
          </div>
        </div>
      </div>

      <div className="card p-6">
        <div className="mb-3 text-sm font-semibold text-gray-900">Timeline</div>
        <div className="space-y-2">
          {events?.length ? events.map((e) => (
            <div key={e.id} className="flex items-start justify-between gap-3 rounded-xl border border-gray-200 px-3 py-2">
              <div>
                <div className="text-sm font-semibold text-gray-900">{e.title}</div>
                <div className="text-xs text-gray-500">{e.type}{e.note ? ` · ${e.note}` : ''}</div>
              </div>
              <div className="text-xs text-gray-500">{e.happened_at ? new Date(e.happened_at).toLocaleString() : ''}</div>
            </div>
          )) : <div className="text-sm text-gray-600">No events.</div>}
        </div>
      </div>
    </div>
  )
}
