import React from 'react'
import { useQuery } from '@tanstack/react-query'
import { http } from '../api/http'
import { ResponsiveContainer, AreaChart, Area, XAxis, YAxis, Tooltip, BarChart, Bar } from 'recharts'

function money(n) {
  const v = Number(n || 0)
  try { return new Intl.NumberFormat(undefined, { style:'currency', currency:'EUR' }).format(v) } catch { return v.toFixed(2) }
}

export default function DashboardPage() {
  const q = useQuery({
    queryKey: ['dashboard'],
    queryFn: async () => {
      const { data } = await http.get('/dashboard')
      return data
    },
  })

  const k = q.data?.kpis
  const series = q.data?.series || []
  const upcoming = q.data?.upcoming_tasks || []

  return (
    <div className="space-y-6">
      <div className="card p-5">
        <div className="text-sm text-gray-500">Overview</div>
        <div className="mt-1 text-xl font-semibold text-gray-900">Operational pulse</div>
        <div className="mt-4 grid grid-cols-1 gap-4 md:grid-cols-5">
          <div className="rounded-2xl border border-gray-200 p-4">
            <div className="text-xs font-semibold uppercase tracking-wide text-gray-500">Open tasks</div>
            <div className="mt-2 text-3xl font-semibold text-gray-900">{k?.open_tasks ?? '—'}</div>
          </div>
          <div className="rounded-2xl border border-gray-200 p-4">
            <div className="text-xs font-semibold uppercase tracking-wide text-gray-500">Overdue</div>
            <div className="mt-2 text-3xl font-semibold text-gray-900">{k?.overdue_tasks ?? '—'}</div>
          </div>
          <div className="rounded-2xl border border-gray-200 p-4">
            <div className="text-xs font-semibold uppercase tracking-wide text-gray-500">Due soon</div>
            <div className="mt-2 text-3xl font-semibold text-gray-900">{k?.soon_tasks ?? '—'}</div>
          </div>
          <div className="rounded-2xl border border-gray-200 p-4">
            <div className="text-xs font-semibold uppercase tracking-wide text-gray-500">Paid revenue</div>
            <div className="mt-2 text-3xl font-semibold text-gray-900">{k ? money(k.revenue_paid) : '—'}</div>
          </div>
          <div className="rounded-2xl border border-gray-200 p-4">
            <div className="text-xs font-semibold uppercase tracking-wide text-gray-500">Outstanding</div>
            <div className="mt-2 text-3xl font-semibold text-gray-900">{k ? money(k.outstanding) : '—'}</div>
          </div>
        </div>
      </div>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div className="card p-5">
          <div className="text-sm font-semibold text-gray-900">Invoices (issued vs paid)</div>
          <div className="mt-4 h-64">
            <ResponsiveContainer width="100%" height="100%">
              <AreaChart data={series}>
                <XAxis dataKey="date" />
                <YAxis />
                <Tooltip />
                <Area type="monotone" dataKey="issued" />
                <Area type="monotone" dataKey="paid" />
              </AreaChart>
            </ResponsiveContainer>
          </div>
        </div>

        <div className="card p-5">
          <div className="text-sm font-semibold text-gray-900">Tasks created (14d)</div>
          <div className="mt-4 h-64">
            <ResponsiveContainer width="100%" height="100%">
              <BarChart data={series}>
                <XAxis dataKey="date" />
                <YAxis allowDecimals={false} />
                <Tooltip />
                <Bar dataKey="tasks_created" />
              </BarChart>
            </ResponsiveContainer>
          </div>
        </div>
      </div>

      <div className="card p-5">
        <div className="text-sm font-semibold text-gray-900">Next deadlines</div>
        <div className="mt-3 grid grid-cols-1 gap-3 md:grid-cols-3">
          {upcoming.map((t) => (
            <div key={t.id} className="rounded-2xl border border-gray-200 bg-white/60 p-4">
              <div className="truncate text-sm font-extrabold text-gray-900">{t.title}</div>
              <div className="mt-1 text-xs text-gray-500">Due: {new Date(t.due_at).toLocaleString()}</div>
            </div>
          ))}
          {upcoming.length === 0 && <div className="text-sm text-gray-500">No upcoming tasks.</div>}
        </div>
      </div>

      {q.isLoading && <div className="text-sm text-gray-500">Loading…</div>}
      {q.isError && <div className="text-sm text-red-600">Could not load dashboard.</div>}
    </div>
  )
}
