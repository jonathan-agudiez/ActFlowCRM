import React from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../api/http'
import { Link } from 'react-router-dom'

export default function PoaListPage() {
  const qc = useQueryClient()
  const [status, setStatus] = React.useState('')
  const poasQuery = useQuery({
    queryKey: ['poas', status],
    queryFn: async () => {
      const { data } = await http.get('/poas', { params: status ? { status } : {} })
      return data
    },
  })

  const [modal, setModal] = React.useState(false)
  const [clientName, setClientName] = React.useState('')
  const [clientEmail, setClientEmail] = React.useState('')
  const [poaType, setPoaType] = React.useState('general')
  const [matterTitle, setMatterTitle] = React.useState('')
  const [err, setErr] = React.useState('')

  const createPoa = async () => {
    setErr('')
    try {
      await http.post('/poas', { client_name: clientName, client_email: clientEmail, poa_type: poaType, matter_title: matterTitle })
      setModal(false)
      setClientName(''); setClientEmail(''); setMatterTitle('')
      qc.invalidateQueries({ queryKey: ['poas'] })
    } catch (e) {
      setErr(e?.response?.data?.message || 'Could not create')
    }
  }

  const rows = poasQuery.data?.data || []

  return (
    <div>
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-xl font-semibold">POAs</h1>
          <p className="text-sm text-gray-600">Track intake → signing → apostille → completion.</p>
        </div>
        <button className="btn-primary" onClick={() => setModal(true)}>New POA</button>
      </div>

      <div className="mt-4 flex items-center gap-3">
        <select className="input max-w-[220px]" value={status} onChange={(e) => setStatus(e.target.value)}>
          <option value="">All statuses</option>
          <option value="draft">draft</option>
          <option value="intake">intake</option>
          <option value="signing">signing</option>
          <option value="apostille">apostille</option>
          <option value="complete">complete</option>
        </select>
      </div>

      <div className="mt-4 card overflow-hidden">
        <table className="w-full text-sm">
          <thead className="bg-gray-50 text-gray-600">
            <tr>
              <th className="p-3 text-left font-semibold">Client</th>
              <th className="p-3 text-left font-semibold">Type</th>
              <th className="p-3 text-left font-semibold">Status</th>
              <th className="p-3 text-left font-semibold">Created</th>
              <th className="p-3"></th>
            </tr>
          </thead>
          <tbody>
            {rows.map((p) => (
              <tr key={p.id} className="border-t border-gray-100">
                <td className="p-3">
                  <div className="font-semibold text-gray-900">{p.client_name}</div>
                  <div className="text-xs text-gray-500">{p.client_email || '—'}</div>
                </td>
                <td className="p-3 text-gray-700">{p.poa_type}</td>
                <td className="p-3">
                  <span className="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">{p.status}</span>
                </td>
                <td className="p-3 text-gray-600">{new Date(p.created_at).toLocaleDateString()}</td>
                <td className="p-3 text-right">
                  <Link to={`/poas/${p.id}`} className="btn-ghost">Open</Link>
                </td>
              </tr>
            ))}
            {rows.length === 0 && !poasQuery.isLoading && (
              <tr><td className="p-6 text-center text-gray-500" colSpan={5}>No POAs yet.</td></tr>
            )}
          </tbody>
        </table>
      </div>

      {modal && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/30 p-4">
          <div className="card w-full max-w-lg p-5">
            <div className="flex items-center justify-between">
              <div>
                <div className="text-lg font-semibold">Create POA</div>
                <div className="text-sm text-gray-600">Intake a new client & start the workflow.</div>
              </div>
              <button className="btn-ghost" onClick={() => setModal(false)}>Close</button>
            </div>

            <div className="mt-4 grid grid-cols-1 gap-3">
              <div>
                <label className="text-xs font-semibold text-gray-600">Client name</label>
                <input className="input" value={clientName} onChange={(e)=>setClientName(e.target.value)} />
              </div>
              <div>
                <label className="text-xs font-semibold text-gray-600">Client email</label>
                <input className="input" value={clientEmail} onChange={(e)=>setClientEmail(e.target.value)} />
              </div>
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="text-xs font-semibold text-gray-600">POA type</label>
                  <select className="input" value={poaType} onChange={(e)=>setPoaType(e.target.value)}>
                    <option value="general">general</option>
                    <option value="property">property</option>
                    <option value="banking">banking</option>
                  </select>
                </div>
                <div>
                  <label className="text-xs font-semibold text-gray-600">Matter title (optional)</label>
                  <input className="input" value={matterTitle} onChange={(e)=>setMatterTitle(e.target.value)} placeholder="e.g., Property purchase" />
                </div>
              </div>

              {err && <div className="rounded-xl bg-red-50 p-3 text-sm text-red-700">{err}</div>}

              <div className="mt-2 flex justify-end gap-2">
                <button className="btn-ghost" onClick={() => setModal(false)}>Cancel</button>
                <button className="btn-primary" onClick={createPoa} disabled={!clientName}>Create</button>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
