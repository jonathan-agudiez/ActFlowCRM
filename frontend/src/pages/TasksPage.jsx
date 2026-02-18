import React from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../api/http'
import { Plus, CheckCircle2, RotateCcw, Trash2 } from 'lucide-react'

function fmt(dt) {
  if (!dt) return '—'
  const d = new Date(dt)
  return d.toLocaleString()
}

export default function TasksPage() {
  const [filter, setFilter] = React.useState('open')
  const [title, setTitle] = React.useState('')
  const [dueAt, setDueAt] = React.useState('')
  const qc = useQueryClient()

  const q = useQuery({
    queryKey: ['tasks', filter],
    queryFn: async () => {
      const params = {}
      if (filter === 'open' || filter === 'done') params.status = filter
      if (filter === 'overdue') params.due = 'overdue'
      if (filter === 'soon') params.due = 'soon'
      const { data } = await http.get('/tasks', { params })
      return data
    },
  })

  const create = async (e) => {
    e.preventDefault()
    if (!title.trim()) return
    await http.post('/tasks', { title: title.trim(), due_at: dueAt || null })
    setTitle('')
    setDueAt('')
    await qc.invalidateQueries({ queryKey: ['tasks'] })
  }

  const complete = async (id) => {
    await http.post(`/tasks/${id}/complete`)
    await qc.invalidateQueries({ queryKey: ['tasks'] })
  }

  const reopen = async (id) => {
    await http.post(`/tasks/${id}/reopen`)
    await qc.invalidateQueries({ queryKey: ['tasks'] })
  }

  const del = async (id) => {
    if (!confirm('Delete this task?')) return
    await http.delete(`/tasks/${id}`)
    await qc.invalidateQueries({ queryKey: ['tasks'] })
  }

  return (
    <div className="space-y-6">
      <div className="card p-5">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <div className="text-sm text-gray-500">Work queue</div>
            <div className="mt-1 text-xl font-semibold text-gray-900">Tasks & deadlines</div>
          </div>
          <div className="flex items-center gap-2">
            <select
              className="input h-10"
              value={filter}
              onChange={(e) => setFilter(e.target.value)}
            >
              <option value="open">Open</option>
              <option value="soon">Due soon (7d)</option>
              <option value="overdue">Overdue</option>
              <option value="done">Done</option>
              <option value="all">All</option>
            </select>
          </div>
        </div>

        <form onSubmit={create} className="mt-4 grid grid-cols-1 gap-3 md:grid-cols-12">
          <input
            className="input md:col-span-7"
            placeholder="New task title…"
            value={title}
            onChange={(e) => setTitle(e.target.value)}
          />
          <input
            className="input md:col-span-3"
            type="datetime-local"
            value={dueAt}
            onChange={(e) => setDueAt(e.target.value)}
          />
          <button className="btn md:col-span-2">
            <Plus size={18} />
            Add task
          </button>
        </form>
      </div>

      <div className="card overflow-hidden">
        <div className="grid grid-cols-12 gap-0 border-b border-gray-100 bg-white/50 px-4 py-3 text-xs font-semibold uppercase tracking-wide text-gray-500">
          <div className="col-span-6">Task</div>
          <div className="col-span-3">Due</div>
          <div className="col-span-1">Status</div>
          <div className="col-span-2 text-right">Actions</div>
        </div>

        {q.isLoading && <div className="p-4 text-sm text-gray-500">Loading…</div>}
        {q.isError && <div className="p-4 text-sm text-red-600">Could not load tasks.</div>}

        {q.data?.map((t) => (
          <div key={t.id} className="grid grid-cols-12 items-center gap-0 border-b border-gray-50 px-4 py-3">
            <div className="col-span-6 min-w-0">
              <div className="truncate text-sm font-bold text-gray-900">{t.title}</div>
              {t.poa_id && <div className="text-xs text-gray-500">POA #{t.poa_id}</div>}
            </div>
            <div className="col-span-3 text-xs text-gray-600">{fmt(t.due_at)}</div>
            <div className="col-span-1">
              <span className={`badge ${t.status === 'done' ? 'badge-ok' : 'badge-warn'}`}>{t.status}</span>
            </div>
            <div className="col-span-2 flex justify-end gap-2">
              {t.status !== 'done' ? (
                <button className="btn-ghost" onClick={() => complete(t.id)} title="Complete">
                  <CheckCircle2 size={18} />
                </button>
              ) : (
                <button className="btn-ghost" onClick={() => reopen(t.id)} title="Reopen">
                  <RotateCcw size={18} />
                </button>
              )}
              <button className="btn-ghost" onClick={() => del(t.id)} title="Delete">
                <Trash2 size={18} />
              </button>
            </div>
          </div>
        ))}

        {q.data && q.data.length === 0 && <div className="p-4 text-sm text-gray-500">No tasks here.</div>}
      </div>
    </div>
  )
}
