import { useEffect, useState, useCallback } from 'react'
import api from '../api/axios'
import InvoicePrint from '../components/InvoicePrint'
import { useAuth } from '../context/AuthContext'

export default function Sales() {
  const [sales, setSales] = useState([])
  const [search, setSearch] = useState('')
  const [loading, setLoading] = useState(true)
  const [viewSale, setViewSale] = useState(null)
  const { hasPermission } = useAuth()

  const load = useCallback(() => {
    setLoading(true)
    api.get('/sales', { params: { search } }).then((res) => setSales(res.data.data)).finally(() => setLoading(false))
  }, [search])

  useEffect(() => {
    const t = setTimeout(load, 300)
    return () => clearTimeout(t)
  }, [load])

  async function openInvoice(saleId) {
    const res = await api.get(`/sales/${saleId}`)
    setViewSale(res.data)
  }

  async function handleCancel(sale) {
    if (!confirm(`هل أنت متأكد من إلغاء الفاتورة ${sale.invoice_number}؟ سيتم إرجاع الكميات للمخزون.`)) return
    await api.post(`/sales/${sale.id}/cancel`)
    load()
  }

  return (
    <div>
      <h1 className="mb-1 text-2xl font-bold text-gray-800">الفواتير</h1>
      <p className="mb-6 text-sm text-gray-500">سجل جميع فواتير البيع</p>

      <input
        type="text"
        placeholder="ابحث برقم الفاتورة..."
        value={search}
        onChange={(e) => setSearch(e.target.value)}
        className="mb-4 w-72 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary-500 focus:outline-none"
      />

      <div className="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <table className="w-full text-sm">
          <thead className="bg-gray-50 text-right text-gray-500">
            <tr>
              <th className="px-4 py-3">رقم الفاتورة</th>
              <th className="px-4 py-3">التاريخ</th>
              <th className="px-4 py-3">العميل</th>
              <th className="px-4 py-3">الإجمالي</th>
              <th className="px-4 py-3">الحالة</th>
              <th className="px-4 py-3">الكاشير</th>
              <th className="px-4 py-3"></th>
            </tr>
          </thead>
          <tbody className="divide-y divide-gray-100">
            {loading && <tr><td colSpan={7} className="px-4 py-6 text-center text-gray-400">جاري التحميل...</td></tr>}
            {!loading && sales.map((s) => (
              <tr key={s.id} className={s.status === 'cancelled' ? 'opacity-50' : ''}>
                <td className="px-4 py-3 font-medium text-gray-800">{s.invoice_number}</td>
                <td className="px-4 py-3 text-gray-500">{new Date(s.created_at).toLocaleString('ar-EG')}</td>
                <td className="px-4 py-3 text-gray-500">{s.customer?.name || 'عميل نقدي'}</td>
                <td className="px-4 py-3 font-semibold text-gray-700">{s.total}</td>
                <td className="px-4 py-3">
                  <span className={`rounded-full px-2 py-1 text-xs ${s.status === 'completed' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600'}`}>
                    {s.status === 'completed' ? 'مكتملة' : 'ملغاة'}
                  </span>
                </td>
                <td className="px-4 py-3 text-gray-500">{s.user?.name}</td>
                <td className="px-4 py-3 text-left">
                  <button onClick={() => openInvoice(s.id)} className="ml-3 text-primary-600 hover:underline">عرض</button>
                  {hasPermission('sales.delete') && s.status === 'completed' && (
                    <button onClick={() => handleCancel(s)} className="text-red-500 hover:underline">إلغاء</button>
                  )}
                </td>
              </tr>
            ))}
            {!loading && sales.length === 0 && <tr><td colSpan={7} className="px-4 py-6 text-center text-gray-400">لا توجد فواتير</td></tr>}
          </tbody>
        </table>
      </div>

      {viewSale && <InvoicePrint sale={viewSale} onClose={() => setViewSale(null)} />}
    </div>
  )
}
