import React from 'react'
import { useParams } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { http, setToken } from '../api/http'

export default function InviteAcceptPage() {
  const { token } = useParams()
  const inviteQuery = useQuery({
    queryKey: ['invite', token],
    queryFn: async () => (await http.get(`/public/invites/${token}`)).data,
  })

  const [name, setName] = React.useState('')
  const [password, setPassword] = React.useState('')
  const [done, setDone] = React.useState(false)
  const [msg, setMsg] = React.useState('')

  const accept = async (e) => {
    e.preventDefault()
    setMsg('')
    const { data } = await http.post(`/public/invites/${token}/accept`, { name, password })
    setToken(data.token)
    setDone(true)
  }

  if (inviteQuery.isLoading) return <div className="p-6">Loading...</div>
  if (inviteQuery.isError) return <div className="p-6">Invalid/expired invite.</div>

  const inv = inviteQuery.data
  return (
    <div className="min-h-screen gradient-mesh flex items-center justify-center p-6">
      <div className="card w-full max-w-lg p-6">
        <div className="text-lg font-extrabold text-gray-900">Join {inv.firm_name}</div>
        <div className="mt-1 text-sm text-gray-600">Role: <span className="font-semibold">{inv.role}</span> · Email: <span className="font-semibold">{inv.email}</span></div>

        {done ? (
          <div className="mt-6">
            <div className="text-sm text-gray-700">Account activated. You can now sign in using your credentials.</div>
            <a className="btn-primary mt-4 inline-flex" href="/">Go to app</a>
          </div>
        ) : (
          <form onSubmit={accept} className="mt-6 space-y-3">
            <div>
              <div className="text-xs font-semibold text-gray-700">Your name</div>
              <input className="input mt-1" value={name} onChange={(e)=>setName(e.target.value)} required />
            </div>
            <div>
              <div className="text-xs font-semibold text-gray-700">Set password</div>
              <input className="input mt-1" value={password} onChange={(e)=>setPassword(e.target.value)} type="password" minLength={8} required />
            </div>
            {msg && <div className="text-xs text-red-600">{msg}</div>}
            <button className="btn-primary w-full" type="submit">Accept invite</button>
          </form>
        )}
      </div>
    </div>
  )
}
