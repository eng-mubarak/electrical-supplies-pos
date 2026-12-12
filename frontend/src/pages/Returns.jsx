import { useEffect, useState } from 'react'
import api from '../api/axios'

export default function Returns() {
  const [returns, setReturns] = useState([])
  const [loading, setLoading] = useState(true)
  const [filter, setFilter] = useState('')

  useEffect(() => {
    setLoading(true)
    api.get('/returns', { params: { type: filter || undefined } }).then((res) => setReturns(res.data.data)).finally(() => setLoading(false))
  }, [filter])

  return (
    <div>
      <h1 className="mb-1 text-2xl font-bold text-gray-800">المرتجعات</h1>
      <p className="mb-6 text-sm text-gray-500">سجل مرتجعات المبيعات والمشتريات</p>

      <div className="mb-4 flex gap-2">
        {[{ v: '', l: 'الكل' }, { v: 'sale', l: 'مرتجع بيع' }, { v: 'purchase', l: 'مرتجع شراء' }].map((f) => (
          <button
            key={f.v}
            onClick={() => setFilter(f.v)}
            className={`rounded-lg px-3 py-1.5 text-sm ${filter === f.v ? 'bg-primary-500 text-white' : 'bg-white border border-gray-200 text-gray-600'}`}
          >
            {f.l}
          </button>
        ))}
      </div>

      <div className="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <table className="w-full text-sm">
          <thead className="bg-gray-50 text-right text-gray-500">
            <tr>
              <th className="px-4 py-3">التاريخ</th>
              <th className="px-4 py-3">النوع</th>
              <th className="px-4 py-3">عدد الأصناف</th>
              <th className="px-4 py-3">الإجمالي</th>
              <th className="px-4 py-3">السبب</th>
              <th className="px-4 py-3">بواسطة</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-gray-100">
            {loading && <tr><td colSpan={6} className="px-4 py-6 text-center text-gray-400">جاري التحميل...</td></tr>}
            {!loading && returns.map((r) => (
              <tr key={r.id}>
                <td className="px-4 py-3 text-gray-500">{new Date(r.created_at).toLocaleString('ar-EG')}</td>
                <td className="px-4 py-3">
                  <span className={`rounded-full px-2 py-1 text-xs ${r.type === 'sale' ? 'bg-blue-50 text-blue-700' : 'bg-purple-50 text-purple-700'}`}>
                    {r.type === 'sale' ? 'مرتجع بيع' : 'مرتجع شراء'}
                  </span>
                </td>
                <td className="px-4 py-3 text-gray-500">{r.items?.length}</td>
                <td className="px-4 py-3 font-semibold text-gray-700">{r.total}</td>
                <td className="px-4 py-3 text-gray-500">{r.reason || '—'}</td>
                <td className="px-4 py-3 text-gray-500">{r.user?.name}</td>
              </tr>
            ))}
            {!loading && returns.length === 0 && <tr><td colSpan={6} className="px-4 py-6 text-center text-gray-400">لا توجد مرتجعات</td></tr>}
          </tbody>
        </table>
      </div>

      <p className="mt-4 text-xs text-gray-400">
        ملاحظة: يتم إنشاء المرتجع من داخل صفحة الفاتورة الأصلية (سجل المبيعات / سجل المشتريات).
      </p>
    </div>
  )
}
