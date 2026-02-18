import React from 'react'
import { Navigate, Route, Routes } from 'react-router-dom'
import { AuthProvider, useAuth } from './lib/auth'
import Shell from './components/Shell'

import LoginPage from './pages/LoginPage'
import DashboardPage from './pages/DashboardPage'
import PoaListPage from './pages/PoaListPage'
import PoaDetailPage from './pages/PoaDetailPage'
import AdminUsersPage from './pages/AdminUsersPage'
import AdminDomainsPage from './pages/AdminDomainsPage'
import AdminBrandingPage from './pages/AdminBrandingPage'
import InviteAcceptPage from './pages/InviteAcceptPage'
import PortalPage from './pages/PortalPage'

import TasksPage from './pages/TasksPage'
import CalendarPage from './pages/CalendarPage'
import InvoicesPage from './pages/InvoicesPage'
import SettingsPage from './pages/SettingsPage'

function Protected({ children }) {
  const { token, meLoading } = useAuth()
  if (!token && !meLoading) return <Navigate to="/login" replace />
  return children
}

export default function App() {
  return (
    <AuthProvider>
      <div className="min-h-screen gradient-mesh">
        <Routes>
          <Route path="/login" element={<LoginPage />} />
          <Route path="/invite/:token" element={<InviteAcceptPage />} />
          <Route path="/portal/:token" element={<PortalPage />} />

          <Route
            path="/*"
            element={
              <Protected>
                <Shell>
                  <Routes>
                    <Route path="/" element={<DashboardPage />} />
                    <Route path="/poas" element={<PoaListPage />} />
                    <Route path="/poas/:id" element={<PoaDetailPage />} />
                    <Route path="/tasks" element={<TasksPage />} />
                    <Route path="/calendar" element={<CalendarPage />} />
                    <Route path="/invoices" element={<InvoicesPage />} />
                    <Route path="/settings" element={<SettingsPage />} />
                    <Route path="/admin/users" element={<AdminUsersPage />} />
                    <Route path="/admin/domains" element={<AdminDomainsPage />} />
                    <Route path="/admin/branding" element={<AdminBrandingPage />} />
                    <Route path="*" element={<Navigate to="/" replace />} />
                  </Routes>
                </Shell>
              </Protected>
            }
          />
        </Routes>
      </div>
    </AuthProvider>
  )
}
