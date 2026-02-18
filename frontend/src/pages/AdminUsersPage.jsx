import React from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../api/http'

export default function AdminUsersPage() {
  const qc = useQueryClient()
  const usersQuery = useQuery({
    queryKey: ['users'],
    queryFn: async () => (await http.get('/firm/users')).data,
  })
  const invitesQuery = useQuery({
    queryKey: ['invites'],
    queryFn: async () => (await http.get('/firm/invites')).data,
  })
  const rbacQuery = useQuery({
    queryKey: ['rbac'],
    queryFn: async () => (await http.get('/firm/rbac')).data,
  })

  const roles = rbacQuery.data?.roles || []
  const [inviteEmail, setInviteEmail] = React.useState('')
  const [inviteRole, setInviteRole] = React.useState('')
  const [msg, setMsg] = React.useState('')

  const refresh = () => {
    qc.invalidateQueries({ queryKey: ['users'] })
    qc.invalidateQueries({ queryKey: ['invites'] })
  }

  const sendInvite = async (e) => {
    e.preventDefault()
    setMsg('')
    const { data } = await http.post('/firm/invites', { email: inviteEmail, role_id: inviteRole })
    setMsg(`Invite created. Accept URL: ${data.accept_url}`)
    setInviteEmail('')
    refresh()
  }

  const changeRole = async (userId, roleId) => {
    await http.patch(`/firm/users/${userId}/role`, { role_id: roleId })
    refresh()
  }

  const revokeSessions = async (userId) => {
    await http.post(`/firm/users/${userId}/sessions/revoke`)
    refresh()
  }

  const deactivate = async (userId) => {
    await http.post(`/firm/users/${userId}/deactivate`)
    refresh()
  }

  const reactivate = async (userId) => {
    await http.post(`/firm/users/${userId}/reactivate`)
    refresh()
  }

  const revokeInvite = async (id) => {
    await http.post(`/firm/invites/${id}/revoke`)
    refresh()
  }

  const users = usersQuery.data || []
  const invites = invitesQuery.data || []

  return (
    <div className="space-y-4">
      <div className="card p-5">
        <div className="text-sm font-semibold text-gray-900">Invite user</div>
        <form onSubmit={sendInvite} className="mt-4 grid gap-3 sm:grid-cols-3">
          <input className="input" value={inviteEmail} onChange={(e) => setInviteEmail(e.target.value)} placeholder="user@email.com" />
          <select className="input" value={inviteRole} onChange={(e) => setInviteRole(e.target.value)}>
            <option value="">Select role…</option>
            {roles.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}
          </select>
          <button className="btn-primary" type="submit" disabled={!inviteEmail || !inviteRole}>Send</button>
        </form>
        {msg && <div className="mt-3 text-xs text-gray-700 break-all">{msg}</div>}
      </div>

      <div className="card p-5">
        <div className="text-sm font-semibold text-gray-900">Users</div>
        <div className="mt-4 overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="text-left text-xs text-gray-500">
                <th className="py-2">User</th>
                <th>Email</th>
                <th>Role</th>
                <th>Active</th>
                <th className="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              {users.map((u) => (
                <tr key={u.id} className="border-t border-gray-200">
                  <td className="py-2 font-medium text-gray-900">{u.name}</td>
                  <td className="text-gray-700">{u.email}</td>
                  <td className="text-gray-700">
                    <select className="input" value={u.role_id || ''} onChange={(e) => changeRole(u.id, e.target.value)}>
                      {roles.map((r) => <option key={r.id} value={r.id}>{r.name}</option>)}
                    </select>
                  </td>
                  <td className="text-gray-700">{u.active ? 'yes' : 'no'}</td>
                  <td className="py-2 text-right">
                    <div className="inline-flex gap-2">
                      <button className="btn-ghost" onClick={() => revokeSessions(u.id)}>Revoke sessions</button>
                      {u.active
                        ? <button className="btn-ghost" onClick={() => deactivate(u.id)}>Deactivate</button>
                        : <button className="btn-ghost" onClick={() => reactivate(u.id)}>Reactivate</button>
                      }
                    </div>
                  </td>
                </tr>
              ))}
              {users.length === 0 && <tr><td colSpan={5} className="py-6 text-center text-gray-500">No users.</td></tr>}
            </tbody>
          </table>
        </div>
      </div>

      <div className="card p-5">
        <div className="text-sm font-semibold text-gray-900">Invites</div>
        <div className="mt-4 overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="text-left text-xs text-gray-500">
                <th className="py-2">Email</th>
                <th>Role</th>
                <th>Expires</th>
                <th>Status</th>
                <th className="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              {invites.map((i) => (
                <tr key={i.id} className="border-t border-gray-200">
                  <td className="py-2 font-medium text-gray-900">{i.email}</td>
                  <td className="text-gray-700">{i.role_name}</td>
                  <td className="text-gray-700">{i.expires_at ? new Date(i.expires_at).toLocaleString() : '-'}</td>
                  <td className="text-gray-700">{i.status}</td>
                  <td className="py-2 text-right">
                    <button className="btn-ghost" onClick={() => revokeInvite(i.id)} disabled={i.status !== 'pending'}>Revoke</button>
                  </td>
                </tr>
              ))}
              {invites.length === 0 && <tr><td colSpan={5} className="py-6 text-center text-gray-500">No invites.</td></tr>}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  )
}
