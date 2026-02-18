import React from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../api/http'
import { Plus, Download, CheckCircle2, Trash2, FileText } from 'lucide-react'

function money(n, c='EUR') {
  const v = Number(n || 0)
  try { return new Intl.NumberFormat(undefined, { style:'currency', currency: c }).format(v) } catch { return v.toFixed(2) }
}

function InvoiceForm({ onDone }) {
  const [clientName, setClientName] = React.useState('')
  const [clientEmail, setClientEmail] = React.useState('')
  const [number, setNumber] = React.useState('')
  const [vatRate, setVatRate] = React.useState(0.21)
  const [issuedOn, setIssuedOn] = React.useState(new Date().toISOString().slice(0,10))
  const [dueOn, setDueOn] = React.useState('')
  const [items, setItems] = React.useState([
    { description: 'POA preparation + certification', qty: 1, unit_price: 180 },
  ])

  const addLine = () => setItems((a) => [...a, { description: '', qty: 1, unit_price: 0 }])
  const setLine = (i, key, val) => setItems((a) => a.map((x, idx) => idx === i ? { ...x, [key]: val } : x))
  const removeLine = (i) => setItems((a) => a.filter((_, idx) => idx !== i))

  const submit = async (e) => {
    e.preventDefault()
    await http.post('/invoices', {
      client_name: clientName || null,
      client_email: clientEmail || null,
      number: number || null,
      vat_rate: Number(vatRate) || 0,
      issued_on: issuedOn || null,
      due_on: dueOn || null,
      items: items.filter((x) => x.description.trim()).map((x) => ({
        description: x.description,
        qty: Number(x.qty || 1),
        unit_price: Number(x.unit_price || 0),
      })),
    })
    onDone()
  }

  return (
    <form onSubmit={submit} className="space-y-3">
      <div className="grid grid-cols-1 gap-3 md:grid-cols-4">
        <input className="input" placeholder="Client name" value={clientName} onChange={(e) => setClientName(e.target.value)} />
        <input className="input" placeholder="Client email" value={clientEmail} onChange={(e) => setClientEmail(e.target.value)} />
        <input className="input" placeholder="Invoice #" value={number} onChange={(e) => setNumber(e.target.value)} />
        <input className="input" type="number" step="0.001" min="0" max="1" value={vatRate} onChange={(e) => setVatRate(e.target.value)} />
      </div>
      <div className="grid grid-cols-1 gap-3 md:grid-cols-3">
        <input className="input" type="date" value={issuedOn} onChange={(e) => setIssuedOn(e.target.value)} />
        <input className="input" type="date" value={dueOn} onChange={(e) => setDueOn(e.target.value)} />
        <button className="btn btn-primary">
          <Plus size={18} /> Create invoice
        </button>
      </div>

      <div className="rounded-2xl border border-gray-200">
        <div className="grid grid-cols-12 gap-2 border-b border-gray-100 bg-white/40 px-3 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500">
          <div className="col-span-6">Description</div>
          <div className="col-span-2">Qty</div>
          <div className="col-span-3">Unit price</div>
          <div className="col-span-1"></div>
        </div>
        {items.map((it, i) => (
          <div key={i} className="grid grid-cols-12 gap-2 border-b border-gray-50 px-3 py-2">
            <input className="input col-span-6" value={it.description} onChange={(e) => setLine(i, 'description', e.target.value)} />
            <input className="input col-span-2" type="number" step="0.01" value={it.qty} onChange={(e) => setLine(i, 'qty', e.target.value)} />
            <input className="input col-span-3" type="number" step="0.01" value={it.unit_price} onChange={(e) => setLine(i, 'unit_price', e.target.value)} />
            <button type="button" className="btn-ghost col-span-1" onClick={() => removeLine(i)} title="Remove">✕</button>
          </div>
        ))}
        <div className="p-3">
          <button type="button" className="btn-ghost" onClick={addLine}>+ Add line</button>
        </div>
      </div>
    </form>
  )
}

export default function InvoicesPage() {
  const [showForm, setShowForm] = React.useState(false)
  const qc = useQueryClient()

  const q = useQuery({
    queryKey: ['invoices'],
    queryFn: async () => {
      const { data } = await http.get('/invoices')
      return data
    },
  })

  const markPaid = async (id) => {
    await http.post(`/invoices/${id}/paid`)
    await qc.invalidateQueries({ queryKey: ['invoices'] })
  }

  const del = async (id) => {
    if (!confirm('Delete invoice?')) return
    await http.delete(`/invoices/${id}`)
    await qc.invalidateQueries({ queryKey: ['invoices'] })
  }

  const exportCsv = async () => {
    const res = await http.get('/invoices-export.csv', { responseType: 'blob' })
    const blob = new Blob([res.data], { type: 'text/csv;charset=utf-8' })
    const url = window.URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = 'invoices.csv'
    document.body.appendChild(a)
    a.click()
    a.remove()
    window.URL.revokeObjectURL(url)
  }

  const downloadPdf = async (inv) => {
    const res = await http.get(`/invoices/${inv.id}/pdf`, { responseType: 'blob' })
    const blob = new Blob([res.data], { type: 'application/pdf' })
    const url = window.URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    const safe = (inv.number || `invoice-${inv.id}`).replaceAll(' ', '_')
    a.download = `${safe}.pdf`
    document.body.appendChild(a)
    a.click()
    a.remove()
    window.URL.revokeObjectURL(url)
  }

  return (
    <div className="space-y-6">
      <div className="card p-5">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <div className="text-sm text-gray-500">Billing</div>
            <div className="mt-1 text-xl font-semibold text-gray-900">Invoices & analytics</div>
          </div>
          <div className="flex items-center gap-2">
            <button className="btn-ghost" onClick={exportCsv}>
              <Download size={18} /> Export CSV
            </button>
            <button className="btn btn-primary" onClick={() => setShowForm((v) => !v)}>
              <Plus size={18} /> New invoice
            </button>
          </div>
        </div>

        {showForm && (
          <div className="mt-4">
            <InvoiceForm onDone={async () => {
              setShowForm(false)
              await qc.invalidateQueries({ queryKey: ['invoices'] })
            }} />
          </div>
        )}
      </div>

      <div className="card overflow-hidden">
        <div className="grid grid-cols-12 gap-0 border-b border-gray-100 bg-white/50 px-4 py-3 text-xs font-semibold uppercase tracking-wide text-gray-500">
          <div className="col-span-3">Invoice</div>
          <div className="col-span-3">Client</div>
          <div className="col-span-2">Issued</div>
          <div className="col-span-2">Total</div>
          <div className="col-span-1">Status</div>
          <div className="col-span-1 text-right">Actions</div>
        </div>

        {q.isLoading && <div className="p-4 text-sm text-gray-500">Loading…</div>}
        {q.isError && <div className="p-4 text-sm text-red-600">Could not load invoices.</div>}

        {q.data?.map((inv) => (
          <div key={inv.id} className="grid grid-cols-12 items-center gap-0 border-b border-gray-50 px-4 py-3">
            <div className="col-span-3 min-w-0">
              <div className="truncate text-sm font-bold text-gray-900">{inv.number || `Invoice #${inv.id}`}</div>
              <div className="text-xs text-gray-500">Due: {inv.due_on || '—'}</div>
            </div>
            <div className="col-span-3 min-w-0">
              <div className="truncate text-xs font-semibold text-gray-800">{inv.client_name || '—'}</div>
              <div className="truncate text-xs text-gray-500">{inv.client_email || ''}</div>
            </div>
            <div className="col-span-2 text-xs text-gray-600">{inv.issued_on || '—'}</div>
            <div className="col-span-2 text-sm font-extrabold text-gray-900">{money(inv.total_amount, inv.currency)}</div>
            <div className="col-span-1"><span className={`badge ${inv.status === 'paid' ? 'badge-ok' : 'badge-warn'}`}>{inv.status}</span></div>
            <div className="col-span-1 flex justify-end gap-2">
              <button className="btn-ghost" onClick={() => downloadPdf(inv)} title="Download PDF">
                <FileText size={18} />
              </button>
              {inv.status !== 'paid' && (
                <button className="btn-ghost" onClick={() => markPaid(inv.id)} title="Mark paid">
                  <CheckCircle2 size={18} />
                </button>
              )}
              <button className="btn-ghost" onClick={() => del(inv.id)} title="Delete">
                <Trash2 size={18} />
              </button>
            </div>
          </div>
        ))}

        {q.data && q.data.length === 0 && <div className="p-4 text-sm text-gray-500">No invoices yet.</div>}
      </div>
    </div>
  )
}
