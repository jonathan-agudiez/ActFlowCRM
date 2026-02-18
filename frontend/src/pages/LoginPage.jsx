import React from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../lib/auth'

export default function LoginPage() {
  const { login } = useAuth()
  const nav = useNavigate()
  const [email, setEmail] = React.useState('admin@demo.test')
  const [password, setPassword] = React.useState('password1234')
  const [error, setError] = React.useState('')
  const [loading, setLoading] = React.useState(false)

  const onSubmit = async (e) => {
    e.preventDefault()
    setLoading(true)
    setError('')
    try {
      await login(email, password)
      nav('/dashboard')
    } catch (err) {
      setError(err?.response?.data?.message || 'Login failed')
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="min-h-screen gradient-mesh flex items-center justify-center p-6">
      <div className="w-full max-w-md card p-6">
        <div className="mb-6">
          <div className="text-xs font-semibold tracking-wide text-gray-500">ACTFLOW</div>
          <h1 className="text-2xl font-black text-gray-900">Sign in</h1>
          <p className="mt-1 text-sm text-gray-600">A modern CRM for cross-border legal acts.</p>
        </div>

        <form onSubmit={onSubmit} className="space-y-4">
          <div>
            <label className="text-xs font-semibold text-gray-700">Email</label>
            <input className="input mt-1" value={email} onChange={(e)=>setEmail(e.target.value)} />
          </div>
          <div>
            <label className="text-xs font-semibold text-gray-700">Password</label>
            <input type="password" className="input mt-1" value={password} onChange={(e)=>setPassword(e.target.value)} />
          </div>

          {error && (
            <div className="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
              {error}
            </div>
          )}

          <button className="btn-primary w-full" disabled={loading}>
            {loading ? 'Signing in…' : 'Sign in'}
          </button>
        </form>

        <div className="mt-6 text-xs text-gray-500">
          Demo credentials are prefilled.
        </div>
      </div>
    </div>
  )
}
