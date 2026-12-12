import { useAuth } from '../context/AuthContext'
import { useNavigate } from 'react-router-dom'

export default function Topbar({ onMenuClick }) {
  const { user, logout } = useAuth()
  const navigate = useNavigate()

  async function handleLogout() {
    await logout()
    navigate('/login')
  }

  return (
    <header className="flex h-16 items-center justify-between border-b border-gray-200 bg-white px-4 sm:px-6">
      <div className="flex items-center gap-3">
        <button onClick={onMenuClick} className="text-xl text-gray-500 lg:hidden">☰</button>
        <input
          type="text"
          placeholder="بحث سريع..."
          className="hidden w-56 rounded-lg border border-gray-200 bg-gray-50 px-4 py-2 text-sm focus:border-primary-500 focus:outline-none sm:block sm:w-80"
        />
      </div>

      <div className="flex items-center gap-2 sm:gap-4">
        <button className="relative hidden text-gray-500 hover:text-gray-700 sm:block">
          🔔
          <span className="absolute -top-1 -left-1 h-2 w-2 rounded-full bg-red-500"></span>
        </button>

        <div className="flex items-center gap-2">
          <div className="flex h-9 w-9 items-center justify-center rounded-full bg-primary-100 text-sm font-bold text-primary-700">
            {user?.name?.charAt(0)}
          </div>
          <div className="hidden text-sm sm:block">
            <p className="font-semibold text-gray-800">{user?.name}</p>
            <p className="text-xs text-gray-400">{user?.role?.name_ar}</p>
          </div>
        </div>

        <button
          onClick={handleLogout}
          className="rounded-lg border border-gray-200 px-3 py-1.5 text-sm text-gray-600 hover:bg-gray-50"
        >
          خروج
        </button>
      </div>
    </header>
  )
}
