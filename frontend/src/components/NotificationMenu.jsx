import React from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Bell, Check } from 'lucide-react'
import { http } from '../api/http'

export default function NotificationMenu({ unreadInitial = 0 }) {
  const [open, setOpen] = React.useState(false)
  const qc = useQueryClient()

  const q = useQuery({
    queryKey: ['notifications', { unread: false }],
    enabled: open,
    queryFn: async () => {
      const { data } = await http.get('/notifications')
      return data
    },
    retry: false,
  })

  const unreadQ = useQuery({
    queryKey: ['notifications', { unread: true }],
    queryFn: async () => {
      const { data } = await http.get('/notifications?unread=1')
      return data
    },
    retry: false,
    refetchInterval: 20000,
  })

  const unread = unreadQ.data ? unreadQ.data.length : unreadInitial

  const markAll = async () => {
    await http.post('/notifications/read-all')
    await Promise.all([
      qc.invalidateQueries({ queryKey: ['notifications'] }),
    ])
  }

  return (
    <div className="relative">
      <button
        className="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-gray-200 bg-white/70 backdrop-blur hover:bg-white"
        onClick={() => setOpen(v => !v)}
      >
        <Bell size={18} />
        {unread > 0 && (
          <span className="absolute -right-1 -top-1 inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-gray-900 px-1 text-xs font-bold text-white">
            {unread}
          </span>
        )}
      </button>

      {open && (
        <div className="absolute right-0 mt-2 w-96 max-w-[90vw] overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl">
          <div className="flex items-center justify-between border-b border-gray-100 px-4 py-3">
            <div className="text-sm font-extrabold text-gray-900">Notifications</div>
            <button className="btn-ghost" onClick={markAll}>
              <Check size={16} />
              Mark all read
            </button>
          </div>

          <div className="max-h-96 overflow-auto">
            {q.isLoading && <div className="p-4 text-sm text-gray-500">Loading…</div>}
            {q.isError && <div className="p-4 text-sm text-red-600">Could not load.</div>}
            {q.data && q.data.length === 0 && <div className="p-4 text-sm text-gray-500">All quiet.</div>}
            {q.data?.map(n => (
              <div key={n.id} className="border-b border-gray-50 px-4 py-3">
                <div className="flex items-start gap-3">
                  <div
                    className={`mt-1 h-2 w-2 rounded-full ${
                      n.read_at ? 'bg-gray-200' : n.severity === 'danger' ? 'bg-red-500' : n.severity === 'warning' ? 'bg-amber-500' : 'bg-gray-900'
                    }`}
                  />
                  <div className="min-w-0">
                    <div className="text-sm font-bold text-gray-900">{n.title}</div>
                    {n.body && <div className="mt-0.5 text-xs text-gray-600">{n.body}</div>}
                    <div className="mt-1 text-[11px] text-gray-400">{new Date(n.created_at).toLocaleString()}</div>
                  </div>
                </div>
              </div>
            ))}
          </div>

          <div className="px-4 py-3">
            <button className="btn btn-primary w-full" onClick={() => setOpen(false)}>Close</button>
          </div>
        </div>
      )}
    </div>
  )
}
