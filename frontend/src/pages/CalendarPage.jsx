import React from 'react'
import { useQuery } from '@tanstack/react-query'
import { http } from '../api/http'

function startOfWeek(d) {
  const date = new Date(d)
  const day = (date.getDay() + 6) % 7 // monday=0
  date.setHours(0,0,0,0)
  date.setDate(date.getDate() - day)
  return date
}

function addDays(d, n) {
  const x = new Date(d)
  x.setDate(x.getDate() + n)
  return x
}

export default function CalendarPage() {
  const now = new Date()
  const weekStart = startOfWeek(now)

  const q = useQuery({
    queryKey: ['tasks', 'week'],
    queryFn: async () => {
      const { data } = await http.get('/tasks', { params: { due: 'soon' } })
      const { data: overdue } = await http.get('/tasks', { params: { due: 'overdue' } })
      return [...overdue, ...data]
    },
  })

  const days = Array.from({ length: 7 }, (_, i) => addDays(weekStart, i))
  const byDay = {}
  for (const d of days) byDay[d.toDateString()] = []

  for (const t of q.data || []) {
    if (!t.due_at) continue
    const key = new Date(t.due_at).toDateString()
    if (!byDay[key]) continue
    byDay[key].push(t)
  }

  return (
    <div className="space-y-6">
      <div className="card p-5">
        <div className="text-sm text-gray-500">Deadlines</div>
        <div className="mt-1 text-xl font-semibold text-gray-900">Weekly calendar</div>
        <div className="mt-2 text-sm text-gray-600">
          {weekStart.toLocaleDateString()} – {addDays(weekStart, 6).toLocaleDateString()}
        </div>
      </div>

      <div className="grid grid-cols-1 gap-4 lg:grid-cols-7">
        {days.map((d) => (
          <div key={d.toISOString()} className="card p-4">
            <div className="flex items-baseline justify-between">
              <div className="text-sm font-extrabold text-gray-900">
                {d.toLocaleDateString(undefined, { weekday: 'short' })}
              </div>
              <div className="text-xs text-gray-500">{d.getDate()}</div>
            </div>

            <div className="mt-3 space-y-2">
              {(byDay[d.toDateString()] || []).slice(0, 6).map((t) => (
                <div key={t.id} className="rounded-xl border border-gray-200 bg-white/60 px-3 py-2">
                  <div className="truncate text-xs font-bold text-gray-900">{t.title}</div>
                  <div className="mt-0.5 text-[11px] text-gray-500">
                    {new Date(t.due_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                  </div>
                </div>
              ))}
              {(byDay[d.toDateString()] || []).length === 0 && (
                <div className="text-xs text-gray-400">No deadlines</div>
              )}
              {(byDay[d.toDateString()] || []).length > 6 && (
                <div className="text-xs text-gray-500">+{(byDay[d.toDateString()] || []).length - 6} more</div>
              )}
            </div>
          </div>
        ))}
      </div>

      {q.isLoading && <div className="text-sm text-gray-500">Loading…</div>}
      {q.isError && <div className="text-sm text-red-600">Could not load calendar.</div>}
    </div>
  )
}
