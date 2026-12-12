import { NavLink } from 'react-router-dom'

const menuItems = [
  { to: '/', label: 'لوحة التحكم', icon: '📊' },
  { to: '/pos', label: 'شاشة البيع', icon: '🧾' },
  { to: '/sales', label: 'الفواتير', icon: '📄' },
  { to: '/products', label: 'المنتجات', icon: '📦' },
  { to: '/inventory', label: 'المخزون', icon: '🏬' },
  { to: '/customers', label: 'العملاء', icon: '👥' },
  { to: '/suppliers', label: 'الموردين', icon: '🚚' },
  { to: '/purchases', label: 'المشتريات', icon: '🛒' },
  { to: '/returns', label: 'المرتجعات', icon: '↩️' },
  { to: '/reports', label: 'التقارير', icon: '📈' },
  { to: '/users', label: 'المستخدمين', icon: '⚙️' },
]

export default function Sidebar({ open, onClose }) {
  return (
    <>
      {/* خلفية شفافة عند فتح القائمة على الشاشات الصغيرة/التابلت */}
      {open && <div onClick={onClose} className="fixed inset-0 z-30 bg-black/30 lg:hidden" />}

      <aside
        className={`fixed z-40 flex h-screen w-64 flex-col border-l border-gray-200 bg-white transition-transform lg:static lg:translate-x-0 ${
          open ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'
        }`}
      >
        <div className="flex items-center gap-2 border-b border-gray-100 px-5 py-5">
          <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-500 text-white">⚡</div>
          <div>
            <p className="text-sm font-bold text-gray-800">محل الأدوات الكهربائية</p>
            <p className="text-xs text-gray-400">نظام إدارة المبيعات</p>
          </div>
        </div>

        <nav className="flex-1 space-y-1 overflow-y-auto px-3 py-4">
          {menuItems.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              end={item.to === '/'}
              onClick={onClose}
              className={({ isActive }) =>
                `flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition ${
                  isActive ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-50'
                }`
              }
            >
              <span>{item.icon}</span>
              <span>{item.label}</span>
            </NavLink>
          ))}
        </nav>
      </aside>
    </>
  )
}
