import { useEffect, useState, useCallback } from 'react'
import api from '../api/axios'
import { useAuth } from '../context/AuthContext'

export default function Customers() {
  const [customers, setCustomers] = useState([])
  const [search, setSearch] = useState('')
  const [loading, setLoading] = useState(true)
  const [showForm, setShowForm] = useState(false)
  const [form, setForm] = useState({ name: '', phone: '', address: '' })
  const [payModal, setPayModal] = useState(null)
  const [payAmount, setPayAmount] = useState('')
  const { hasPermission } = useAuth()

  const load = useCallback(() => {
    setLoading(true)
    api.get('/customers', { params: { search } }).then((res) => setCustomers(res.data.data)).finally(() => setLoading(false))
  }, [search])

  useEffect(() => {
    const t = setTimeout(load, 300)
    return () => clearTimeout(t)
  }, [load])

  async function handleCreate(e) {
    e.preventDefault()
    await api.post('/customers', form)
    setShowForm(false)
    setForm({ name: '', phone: '', address: '' })
    load()
  }

  async function handleCollect(e) {
    e.preventDefault()
    await api.post(`/customers/${payModal.id}/collect-payment`, { amount: payAmount })
    setPayModal(null)
    setPayAmount('')
    load()
  }

  return (
    <div>
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">العملاء</h1>
          <p className="text-sm text-gray-500">إدارة العملاء والبيع الآجل والمديونيات</p>
        </div>
        <button onClick={() => setShowForm(true)} className="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-600">
          + إضافة عميل
        </button>
      </div>

      <input
        type="text"
        placeholder="ابحث بالاسم أو الهاتف..."
        value={search}
        onChange={(e) => setSearch(e.target.value)}
        className="mb-4 w-72 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary-500 focus:outline-none"
      />

      <div className="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <table className="w-full text-sm">
          <thead className="bg-gray-50 text-right text-gray-500">
            <tr>
              <th className="px-4 py-3">الاسم</th>
              <th className="px-4 py-3">الهاتف</th>
              <th className="px-4 py-3">العنوان</th>
              <th className="px-4 py-3">الرصيد المستحق</th>
              <th className="px-4 py-3"></th>
            </tr>
          </thead>
          <tbody className="divide-y divide-gray-100">
            {loading && <tr><td colSpan={5} className="px-4 py-6 text-center text-gray-400">جاري التحميل...</td></tr>}
            {!loading && customers.map((c) => (
              <tr key={c.id}>
                <td className="px-4 py-3 font-medium text-gray-800">{c.name}</td>
                <td className="px-4 py-3 text-gray-500">{c.phone || '—'}</td>
                <td className="px-4 py-3 text-gray-500">{c.address || '—'}</td>
                <td className={`px-4 py-3 font-semibold ${c.balance > 0 ? 'text-red-600' : 'text-gray-700'}`}>{c.balance}</td>
                <td className="px-4 py-3 text-left">
                  {hasPermission('customers.collect_payment') && c.balance > 0 && (
                    <button onClick={() => setPayModal(c)} className="text-primary-600 hover:underline">تسجيل تحصيل</button>
                  )}
                </td>
              </tr>
            ))}
            {!loading && customers.length === 0 && <tr><td colSpan={5} className="px-4 py-6 text-center text-gray-400">لا يوجد عملاء</td></tr>}
          </tbody>
        </table>
      </div>

      {showForm && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
          <form onSubmit={handleCreate} className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h2 className="mb-4 text-lg font-bold text-gray-800">إضافة عميل جديد</h2>
            <div className="space-y-3">
              <input className="input" placeholder="اسم العميل" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} required />
              <input className="input" placeholder="رقم الهاتف" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} />
              <input className="input" placeholder="العنوان" value={form.address} onChange={(e) => setForm({ ...form, address: e.target.value })} />
            </div>
            <div className="mt-4 flex justify-end gap-3">
              <button type="button" onClick={() => setShowForm(false)} className="rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-600">إلغاء</button>
              <button type="submit" className="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white">حفظ</button>
            </div>
          </form>
        </div>
      )}

      {payModal && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
          <form onSubmit={handleCollect} className="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
            <h2 className="mb-1 text-lg font-bold text-gray-800">تسجيل تحصيل</h2>
            <p className="mb-4 text-sm text-gray-500">العميل: {payModal.name} — المستحق: {payModal.balance}</p>
            <input className="input" type="number" step="0.01" placeholder="المبلغ" value={payAmount} onChange={(e) => setPayAmount(e.target.value)} required />
            <div className="mt-4 flex justify-end gap-3">
              <button type="button" onClick={() => setPayModal(null)} className="rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-600">إلغاء</button>
              <button type="submit" className="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white">تسجيل</button>
            </div>
          </form>
        </div>
      )}
    </div>
  )
}
