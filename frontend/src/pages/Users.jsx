import { useEffect, useState, useCallback } from 'react'
import api from '../api/axios'

const groupLabels = {
  products: 'المنتجات',
  sales: 'المبيعات',
  purchases: 'المشتريات',
  customers: 'العملاء',
  suppliers: 'الموردين',
  reports: 'التقارير',
  users: 'المستخدمين',
  general: 'عام',
}

export default function Users() {
  const [tab, setTab] = useState('users') // users | roles
  const [users, setUsers] = useState([])
  const [roles, setRoles] = useState([])
  const [permissions, setPermissions] = useState([])
  const [loading, setLoading] = useState(true)
  const [showUserForm, setShowUserForm] = useState(false)
  const [editingUser, setEditingUser] = useState(null)
  const [editingRole, setEditingRole] = useState(null)

  const load = useCallback(() => {
    setLoading(true)
    Promise.all([
      api.get('/users'),
      api.get('/roles'),
      api.get('/permissions'),
    ]).then(([u, r, p]) => {
      setUsers(u.data)
      setRoles(r.data)
      setPermissions(p.data)
    }).finally(() => setLoading(false))
  }, [])

  useEffect(() => { load() }, [load])

  async function handleDeleteUser(user) {
    if (!confirm(`هل تريد حذف المستخدم "${user.name}"؟`)) return
    await api.delete(`/users/${user.id}`)
    load()
  }

  async function handleToggleActive(user) {
    await api.put(`/users/${user.id}`, { ...user, role_id: user.role.id, is_active: !user.is_active })
    load()
  }

  const permissionsByGroup = permissions.reduce((acc, p) => {
    acc[p.group] = acc[p.group] || []
    acc[p.group].push(p)
    return acc
  }, {})

  return (
    <div>
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">المستخدمين والصلاحيات</h1>
          <p className="text-sm text-gray-500">إدارة حسابات النظام وصلاحيات كل دور</p>
        </div>
        {tab === 'users' && (
          <button onClick={() => { setEditingUser(null); setShowUserForm(true) }} className="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-600">
            + إضافة مستخدم
          </button>
        )}
      </div>

      <div className="mb-4 flex gap-2 border-b border-gray-200">
        <button onClick={() => setTab('users')} className={`px-4 py-2 text-sm font-medium ${tab === 'users' ? 'border-b-2 border-primary-500 text-primary-600' : 'text-gray-500'}`}>المستخدمين</button>
        <button onClick={() => setTab('roles')} className={`px-4 py-2 text-sm font-medium ${tab === 'roles' ? 'border-b-2 border-primary-500 text-primary-600' : 'text-gray-500'}`}>الأدوار والصلاحيات</button>
      </div>

      {loading && <p className="text-gray-400">جاري التحميل...</p>}

      {!loading && tab === 'users' && (
        <div className="overflow-hidden rounded-xl border border-gray-200 bg-white">
          <table className="w-full text-sm">
            <thead className="bg-gray-50 text-right text-gray-500">
              <tr>
                <th className="px-4 py-3">الاسم</th>
                <th className="px-4 py-3">اسم المستخدم</th>
                <th className="px-4 py-3">الدور</th>
                <th className="px-4 py-3">الحالة</th>
                <th className="px-4 py-3"></th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {users.map((u) => (
                <tr key={u.id}>
                  <td className="px-4 py-3 font-medium text-gray-800">{u.name}</td>
                  <td className="px-4 py-3 text-gray-500">{u.username}</td>
                  <td className="px-4 py-3 text-gray-500">{u.role?.name_ar}</td>
                  <td className="px-4 py-3">
                    <button onClick={() => handleToggleActive(u)} className={`rounded-full px-2 py-1 text-xs ${u.is_active ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-500'}`}>
                      {u.is_active ? 'مفعّل' : 'موقوف'}
                    </button>
                  </td>
                  <td className="px-4 py-3 text-left">
                    <button onClick={() => { setEditingUser(u); setShowUserForm(true) }} className="ml-3 text-primary-600 hover:underline">تعديل</button>
                    <button onClick={() => handleDeleteUser(u)} className="text-red-500 hover:underline">حذف</button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {!loading && tab === 'roles' && (
        <div className="space-y-3">
          {roles.map((role) => (
            <div key={role.id} className="rounded-xl border border-gray-200 bg-white p-4">
              <div className="flex items-center justify-between">
                <div>
                  <p className="font-semibold text-gray-800">{role.name_ar}</p>
                  <p className="text-xs text-gray-400">
                    {role.name === 'admin' ? 'كل الصلاحيات تلقائيًا (غير قابل للتعديل)' : `${role.permissions.length} صلاحية مفعّلة`}
                  </p>
                </div>
                {role.name !== 'admin' && (
                  <button onClick={() => setEditingRole(role)} className="rounded-lg border border-gray-200 px-3 py-1.5 text-sm text-primary-600">تعديل الصلاحيات</button>
                )}
              </div>
            </div>
          ))}
        </div>
      )}

      {showUserForm && (
        <UserFormModal user={editingUser} roles={roles} onClose={() => setShowUserForm(false)} onSaved={() => { setShowUserForm(false); load() }} />
      )}

      {editingRole && (
        <RolePermissionsModal
          role={editingRole}
          permissionsByGroup={permissionsByGroup}
          onClose={() => setEditingRole(null)}
          onSaved={() => { setEditingRole(null); load() }}
        />
      )}
    </div>
  )
}

function UserFormModal({ user, roles, onClose, onSaved }) {
  const isEdit = Boolean(user)
  const [form, setForm] = useState({
    name: user?.name || '',
    username: user?.username || '',
    phone: user?.phone || '',
    password: '',
    role_id: user?.role?.id || '',
  })
  const [error, setError] = useState('')
  const [saving, setSaving] = useState(false)

  async function handleSubmit(e) {
    e.preventDefault()
    setSaving(true)
    setError('')
    try {
      if (isEdit) {
        await api.put(`/users/${user.id}`, { ...form, is_active: user.is_active })
      } else {
        await api.post('/users', form)
      }
      onSaved()
    } catch (err) {
      setError(err.response?.data?.message || 'حدث خطأ')
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
      <form onSubmit={handleSubmit} className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <h2 className="mb-4 text-lg font-bold text-gray-800">{isEdit ? 'تعديل مستخدم' : 'إضافة مستخدم جديد'}</h2>
        <div className="space-y-3">
          <input className="input" placeholder="الاسم الكامل" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required />
          <input className="input" placeholder="اسم المستخدم" value={form.username} onChange={(e) => setForm({ ...form, username: e.target.value })} required />
          <input className="input" placeholder="رقم الهاتف" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} />
          <input className="input" type="password" placeholder={isEdit ? 'كلمة مرور جديدة (اختياري)' : 'كلمة المرور'} value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} required={!isEdit} />
          <select className="input" value={form.role_id} onChange={(e) => setForm({ ...form, role_id: e.target.value })} required>
            <option value="">اختر الدور</option>
            {roles.map((r) => <option key={r.id} value={r.id}>{r.name_ar}</option>)}
          </select>
        </div>
        {error && <div className="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600">{error}</div>}
        <div className="mt-4 flex justify-end gap-3">
          <button type="button" onClick={onClose} className="rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-600">إلغاء</button>
          <button type="submit" disabled={saving} className="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">
            {saving ? 'جاري الحفظ...' : 'حفظ'}
          </button>
        </div>
      </form>
    </div>
  )
}

function RolePermissionsModal({ role, permissionsByGroup, onClose, onSaved }) {
  const [selected, setSelected] = useState(role.permissions.map((p) => p.id))
  const [saving, setSaving] = useState(false)

  function toggle(id) {
    setSelected((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]))
  }

  async function handleSave() {
    setSaving(true)
    try {
      await api.put(`/roles/${role.id}/permissions`, { permission_ids: selected })
      onSaved()
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
      <div className="max-h-[85vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
        <h2 className="mb-4 text-lg font-bold text-gray-800">صلاحيات: {role.name_ar}</h2>
        {Object.entries(permissionsByGroup).map(([group, perms]) => (
          <div key={group} className="mb-4">
            <p className="mb-2 text-sm font-semibold text-gray-600">{groupLabels[group] || group}</p>
            <div className="space-y-1">
              {perms.map((p) => (
                <label key={p.id} className="flex items-center gap-2 text-sm text-gray-700">
                  <input type="checkbox" checked={selected.includes(p.id)} onChange={() => toggle(p.id)} />
                  {p.name_ar}
                </label>
              ))}
            </div>
          </div>
        ))}
        <div className="mt-4 flex justify-end gap-3">
          <button onClick={onClose} className="rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-600">إلغاء</button>
          <button onClick={handleSave} disabled={saving} className="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">
            {saving ? 'جاري الحفظ...' : 'حفظ الصلاحيات'}
          </button>
        </div>
      </div>
    </div>
  )
}
