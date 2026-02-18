import React from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../api/http'

export default function SettingsPage() {
  const qc = useQueryClient()
  const q = useQuery({
    queryKey: ['prefs'],
    queryFn: async () => {
      const { data } = await http.get('/me/preferences')
      return data
    },
  })

  const [form, setForm] = React.useState(null)

  React.useEffect(() => {
    if (q.data && !form) setForm(q.data)
  }, [q.data])

  const save = async () => {
    await http.patch('/me/preferences', {
      email_task_due: !!form.email_task_due,
      email_task_overdue: !!form.email_task_overdue,
      email_invoice_paid: !!form.email_invoice_paid,
      timezone: form.timezone || 'UTC',
    })
    await qc.invalidateQueries({ queryKey: ['prefs'] })
    alert('Saved')
  }

  return (
    <div className="space-y-6">
      <div className="card p-5">
        <div className="text-sm text-gray-500">Personal</div>
        <div className="mt-1 text-xl font-semibold text-gray-900">Settings</div>
        <div className="mt-2 text-sm text-gray-600">Control email reminders and preferences.</div>
      </div>

      <div className="card p-5">
        {q.isLoading && <div className="text-sm text-gray-500">Loading…</div>}
        {q.isError && <div className="text-sm text-red-600">Could not load settings.</div>}

        {form && (
          <div className="space-y-4">
            <div className="text-sm font-extrabold text-gray-900">Email reminders</div>

            <label className="flex items-center gap-3 rounded-2xl border border-gray-200 p-4">
              <input type="checkbox" checked={!!form.email_task_due} onChange={(e) => setForm({ ...form, email_task_due: e.target.checked })} />
              <div>
                <div className="text-sm font-bold text-gray-900">Tasks due soon</div>
                <div className="text-xs text-gray-500">Send an email when a task is due within 24 hours.</div>
              </div>
            </label>

            <label className="flex items-center gap-3 rounded-2xl border border-gray-200 p-4">
              <input type="checkbox" checked={!!form.email_task_overdue} onChange={(e) => setForm({ ...form, email_task_overdue: e.target.checked })} />
              <div>
                <div className="text-sm font-bold text-gray-900">Overdue tasks</div>
                <div className="text-xs text-gray-500">Send an email when a task becomes overdue.</div>
              </div>
            </label>

            <label className="flex items-center gap-3 rounded-2xl border border-gray-200 p-4">
              <input type="checkbox" checked={!!form.email_invoice_paid} onChange={(e) => setForm({ ...form, email_invoice_paid: e.target.checked })} />
              <div>
                <div className="text-sm font-bold text-gray-900">Invoice paid alerts</div>
                <div className="text-xs text-gray-500">Optional notification when an invoice is marked paid.</div>
              </div>
            </label>

            <div className="grid grid-cols-1 gap-3 md:grid-cols-3">
              <div className="md:col-span-2">
                <div className="text-xs font-semibold uppercase tracking-wide text-gray-500">Timezone</div>
                <input className="input mt-1" value={form.timezone || ''} onChange={(e) => setForm({ ...form, timezone: e.target.value })} placeholder="UTC" />
              </div>
              <div className="flex items-end">
                <button className="btn btn-primary w-full" onClick={save}>Save settings</button>
              </div>
            </div>
          </div>
        )}
      </div>
    </div>
  )
}
