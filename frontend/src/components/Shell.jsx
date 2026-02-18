import React from 'react'
import { Link, NavLink, useNavigate } from 'react-router-dom'
import { LayoutDashboard, FileText, Users, Globe2, Palette, LogOut, CheckSquare, CalendarDays, Receipt, Settings } from 'lucide-react'
import { useAuth } from '../lib/auth'
import NotificationMenu from './NotificationMenu'

function NavItem({ to, icon: Icon, label }) {
  return (
    <NavLink
      to={to}
      className={({ isActive }) =>
        `flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition ${
          isActive ? 'bg-gray-900 text-white' : 'text-gray-700 hover:bg-gray-100'
        }`
      }
    >
      <Icon size={18} />
      <span>{label}</span>
    </NavLink>
  )
}

export default function Shell({ children }) {
  const { me, logout } = useAuth()
  const navigate = useNavigate()
  const brand = me?.branding
  const canManageFirm = me?.permissions?.includes('firm.manage')
  const canManageUsers = me?.permissions?.includes('user.manage')
  const canTasks = me?.permissions?.includes('task.read')
  const canInvoices = me?.permissions?.includes('invoice.read')

  return (
    <div className="min-h-screen gradient-mesh">
      <div className="mx-auto flex max-w-7xl gap-6 p-4 md:p-6">
        <aside className="hidden w-64 shrink-0 md:block">
          <div className="card p-4">
            <Link to="/" className="flex items-center gap-3">
              <div
                className="h-10 w-10 rounded-2xl"
                style={{ background: brand?.brand_color || '#111111' }}
              />
              <div className="min-w-0">
                <div className="truncate text-sm font-extrabold text-gray-900">
                  {brand?.name || 'ActFlow'}
                </div>
                <div className="truncate text-xs text-gray-500">Solicitor CRM</div>
              </div>
            </Link>

            <div className="mt-4 space-y-1">
              <NavItem to="/" icon={LayoutDashboard} label="Dashboard" />
              <NavItem to="/poas" icon={FileText} label="POA cases" />
              {canTasks && <NavItem to="/tasks" icon={CheckSquare} label="Tasks" />}
              {canTasks && <NavItem to="/calendar" icon={CalendarDays} label="Calendar" />}
              {canInvoices && <NavItem to="/invoices" icon={Receipt} label="Billing" />}
              <NavItem to="/settings" icon={Settings} label="Settings" />
              {canManageUsers && <NavItem to="/admin/users" icon={Users} label="Users" />}
              {canManageFirm && <NavItem to="/admin/domains" icon={Globe2} label="Domains" />}
              {canManageFirm && <NavItem to="/admin/branding" icon={Palette} label="Branding" />}
            </div>

            <div className="mt-4 border-t border-gray-200 pt-4">
              <div className="text-xs text-gray-500">Signed in as</div>
              <div className="truncate text-sm font-bold text-gray-900">{me?.user?.name}</div>
              <div className="truncate text-xs text-gray-600">{me?.user?.email}</div>

              <button
                className="btn-ghost mt-3 w-full justify-start"
                onClick={async () => {
                  await logout()
                  navigate('/login')
                }}
              >
                <LogOut size={18} />
                Sign out
              </button>
            </div>
          </div>
        </aside>

        <main className="min-w-0 flex-1">
          <div className="mb-4 flex items-center justify-between">
            <div className="text-sm text-gray-500">{me?.firm?.name || 'ActFlow'}</div>
            <div className="flex items-center gap-2">
              <NotificationMenu unreadInitial={me?.unread_notifications || 0} />
            </div>
          </div>
          {children}
        </main>
      </div>
    </div>
  )
}
