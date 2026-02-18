import React from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../api/http'

export default function AdminBrandingPage() {
  const qc = useQueryClient()
  const brandingQuery = useQuery({
    queryKey: ['branding'],
    queryFn: async () => {
      const { data } = await http.get('/firm/branding')
      return data
    },
  })

  const [form, setForm] = React.useState(null)
  React.useEffect(() => { if (brandingQuery.data) setForm(brandingQuery.data) }, [brandingQuery.data])

  const save = async () => {
    await http.patch('/firm/branding', {
      brand_color: form.brand_color,
      support_email: form.support_email,
      website: form.website,
      address_line: form.address_line,
      invoice_prefix: form.invoice_prefix,
      invoice_pad: Number(form.invoice_pad || 5),
      invoice_yearly_reset: !!form.invoice_yearly_reset,
    })
    await qc.invalidateQueries({ queryKey: ['branding'] })
    alert('Saved')
  }

  const upload = async (file) => {
    const fd = new FormData()
    fd.append('file', file)
    await http.post('/firm/branding/logo', fd)
    await qc.invalidateQueries({ queryKey: ['branding'] })
    alert('Logo uploaded')
  }

  if (brandingQuery.isLoading || !form) {
    return (
      <div className="card p-6">
        <div className="h-6 w-52 rounded bg-gray-100 animate-pulse" />
        <div className="mt-4 h-4 w-80 rounded bg-gray-100 animate-pulse" />
      </div>
    )
  }

  return (
    <div className="grid gap-4">
      <div className="card p-6">
        <div className="text-lg font-semibold">Branding</div>
        <div className="mt-1 text-sm text-gray-500">Make the portal and CRM feel like your firm.</div>

        <div className="mt-5 grid gap-4 sm:grid-cols-2">
          <div>
            <label className="text-xs font-semibold text-gray-600">Brand color</label>
            <div className="mt-2 flex items-center gap-3">
              <input
                className="input"
                value={form.brand_color || ''}
                onChange={(e) => setForm({ ...form, brand_color: e.target.value })}
                placeholder="#111111"
              />
              <div className="h-9 w-9 rounded-xl border" style={{ background: form.brand_color || '#111' }} />
            </div>
          </div>

          <div>
            <label className="text-xs font-semibold text-gray-600">Support email</label>
            <input className="input mt-2" value={form.support_email || ''} onChange={(e) => setForm({ ...form, support_email: e.target.value })} />
          </div>

          <div>
            <label className="text-xs font-semibold text-gray-600">Website</label>
            <input className="input mt-2" value={form.website || ''} onChange={(e) => setForm({ ...form, website: e.target.value })} />
          </div>

          <div>
            <label className="text-xs font-semibold text-gray-600">Address line</label>
            <input className="input mt-2" value={form.address_line || ''} onChange={(e) => setForm({ ...form, address_line: e.target.value })} />
          </div>

          <div className="sm:col-span-2">
            <div className="mt-2 rounded-2xl border border-gray-200 bg-white/50 p-4">
              <div className="text-sm font-semibold text-gray-900">Invoice numbering</div>
              <div className="mt-1 text-xs text-gray-500">Controls PDF/CSV invoice numbers (per firm).</div>

              <div className="mt-4 grid gap-3 md:grid-cols-3">
                <div>
                  <label className="text-xs font-semibold text-gray-600">Prefix</label>
                  <input className="input mt-2" value={form.invoice_prefix || ''} onChange={(e) => setForm({ ...form, invoice_prefix: e.target.value })} placeholder="INV" />
                </div>
                <div>
                  <label className="text-xs font-semibold text-gray-600">Zero pad</label>
                  <input className="input mt-2" type="number" min="2" max="12" value={form.invoice_pad ?? 5} onChange={(e) => setForm({ ...form, invoice_pad: e.target.value })} />
                </div>
                <div className="flex items-end">
                  <label className="mt-2 inline-flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" checked={!!form.invoice_yearly_reset} onChange={(e) => setForm({ ...form, invoice_yearly_reset: e.target.checked })} />
                    Reset yearly
                  </label>
                </div>
              </div>

              <div className="mt-3 text-xs text-gray-500">
                Preview: <span className="font-mono">{(form.invoice_prefix || 'INV')}-{new Date().getFullYear()}-{String(1).padStart(Number(form.invoice_pad || 5), '0')}</span>
              </div>
            </div>
          </div>
        </div>

        <div className="mt-6 flex items-center gap-2">
          <button className="btn-primary" onClick={save}>Save</button>
          <label className="btn-ghost cursor-pointer">
            Upload logo
            <input type="file" accept="image/*" className="hidden" onChange={(e) => e.target.files?.[0] && upload(e.target.files[0])} />
          </label>
        </div>
      </div>

      <div className="card p-6">
        <div className="text-lg font-semibold">Preview</div>
        <div className="mt-4 rounded-2xl border border-gray-200 p-4">
          <div className="flex items-center gap-3">
            <div className="h-10 w-10 rounded-2xl" style={{ background: form.brand_color || '#111' }} />
            <div>
              <div className="font-semibold">{form.name || 'Your Firm'}</div>
              <div className="text-xs text-gray-500">Portal / notifications / exports</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
