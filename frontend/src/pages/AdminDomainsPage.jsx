import React from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../api/http'

export default function AdminDomainsPage() {
  const qc = useQueryClient()
  const domainsQuery = useQuery({
    queryKey: ['domains'],
    queryFn: async () => (await http.get('/firm/domains')).data,
  })

  const [hostname, setHostname] = React.useState('')
  const [msg, setMsg] = React.useState('')

  const refresh = () => qc.invalidateQueries({ queryKey: ['domains'] })

  const create = async (e) => {
    e.preventDefault()
    setMsg('')
    const { data } = await http.post('/firm/domains', { hostname })
    setHostname('')
    setMsg(`TXT verification token: ${data.verification_token}`)
    refresh()
  }

  const verify = async (h) => {
    setMsg('Verifying...')
    const { data } = await http.post('/firm/domains/verify', { hostname: h })
    setMsg(data.ok ? 'Verified ✅' : 'Not verified yet')
    refresh()
  }

  const makePrimary = async (h) => {
    await http.post('/firm/domains/primary', { hostname: h })
    refresh()
  }

  const del = async (h) => {
    await http.delete('/firm/domains', { data: { hostname: h } })
    refresh()
  }

  const rows = domainsQuery.data || []

  return (
    <div className="space-y-4">
      <div className="card p-5">
        <div className="text-sm font-semibold text-gray-900">Add a custom domain</div>
        <div className="mt-1 text-xs text-gray-500">Create, verify via DNS TXT record, then set primary.</div>
        <form onSubmit={create} className="mt-4 flex flex-col gap-3 sm:flex-row">
          <input className="input" value={hostname} onChange={(e) => setHostname(e.target.value)} placeholder="example.com" />
          <button className="btn-primary" type="submit">Create</button>
        </form>
        {msg && <div className="mt-3 text-xs text-gray-700">{msg}</div>}
      </div>

      <div className="card p-5">
        <div className="text-sm font-semibold text-gray-900">Domains</div>
        <div className="mt-4 overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="text-left text-xs text-gray-500">
                <th className="py-2">Hostname</th>
                <th>Verified</th>
                <th>Primary</th>
                <th className="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((d) => (
                <tr key={d.hostname} className="border-t border-gray-200">
                  <td className="py-2 font-medium text-gray-900">{d.hostname}</td>
                  <td className="text-gray-700">{d.verified_at ? 'yes' : 'no'}</td>
                  <td className="text-gray-700">{d.is_primary ? 'yes' : 'no'}</td>
                  <td className="py-2 text-right">
                    <div className="inline-flex gap-2">
                      <button className="btn-ghost" onClick={() => verify(d.hostname)}>Verify</button>
                      <button className="btn-ghost" onClick={() => makePrimary(d.hostname)} disabled={!d.verified_at}>Primary</button>
                      <button className="btn-ghost" onClick={() => del(d.hostname)}>Delete</button>
                    </div>
                  </td>
                </tr>
              ))}
              {rows.length === 0 && (
                <tr><td colSpan={4} className="py-6 text-center text-gray-500">No domains yet.</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  )
}
