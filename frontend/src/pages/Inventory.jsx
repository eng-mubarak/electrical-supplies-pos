import { useEffect, useState } from 'react'
import api from '../api/axios'

export default function Inventory() {
  const [tab, setTab] = useState('stock') // stock | transactions | low
  const [stockData, setStockData] = useState(null)
  const [transactions, setTransactions] = useState([])
  const [lowStock, setLowStock] = useState([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    setLoading(true)
    if (tab === 'stock') {
      api.get('/inventory/stock-report').then((res) => setStockData(res.data)).finally(() => setLoading(false))
    } else if (tab === 'transactions') {
      api.get('/inventory/transactions').then((res) => setTransactions(res.data.data)).finally(() => setLoading(false))
    } else if (tab === 'low') {
      api.get('/inventory/low-stock').then((res) => setLowStock(res.data)).finally(() => setLoading(false))
    }
  }, [tab])

  const typeLabel = { in: 'إدخال', out: 'إخراج', adjustment: 'تعديل جرد' }
  const typeColor = { in: 'text-green-600', out: 'text-red-600', adjustment: 'text-orange-600' }

  return (
    <div>
      <h1 className="mb-1 text-2xl font-bold text-gray-800">المخزون</h1>
      <p className="mb-6 text-sm text-gray-500">جرد المخزون، حركة الدخول والخروج، وتنبيهات الحد الأدنى</p>

      <div className="mb-4 flex gap-2 border-b border-gray-200">
        {[
          { key: 'stock', label: 'جرد المخزون' },
          { key: 'transactions', label: 'حركة المخزون' },
          { key: 'low', label: 'منخفض المخزون' },
        ].map((t) => (
          <button
            key={t.key}
            onClick={() => setTab(t.key)}
            className={`px-4 py-2 text-sm font-medium ${
              tab === t.key ? 'border-b-2 border-primary-500 text-primary-600' : 'text-gray-500'
            }`}
          >
            {t.label}
          </button>
        ))}
      </div>

      {loading && <p className="text-gray-400">جاري التحميل...</p>}

      {!loading && tab === 'stock' && stockData && (
        <>
          <div className="mb-4 grid grid-cols-2 gap-4 sm:grid-cols-3">
            <div className="rounded-xl bg-blue-50 p-4 text-blue-700">
              <p className="text-sm">إجمالي قيمة المخزون</p>
              <p className="text-xl font-bold">{stockData.total_stock_value}</p>
            </div>
            <div className="rounded-xl bg-red-50 p-4 text-red-700">
              <p className="text-sm">منتجات منخفضة المخزون</p>
              <p className="text-xl font-bold">{stockData.low_stock_count}</p>
            </div>
          </div>
          <div className="overflow-hidden rounded-xl border border-gray-200 bg-white">
            <table className="w-full text-sm">
              <thead className="bg-gray-50 text-right text-gray-500">
                <tr>
                  <th className="px-4 py-3">المنتج</th>
                  <th className="px-4 py-3">التصنيف</th>
                  <th className="px-4 py-3">الكمية</th>
                  <th className="px-4 py-3">الوحدة</th>
                  <th className="px-4 py-3">قيمة المخزون</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-100">
                {stockData.products.map((p) => (
                  <tr key={p.id} className={p.is_low_stock ? 'bg-red-50/50' : ''}>
                    <td className="px-4 py-3 font-medium text-gray-800">{p.name}</td>
                    <td className="px-4 py-3 text-gray-500">{p.category || '—'}</td>
                    <td className={`px-4 py-3 font-semibold ${p.is_low_stock ? 'text-red-600' : 'text-gray-700'}`}>{p.quantity}</td>
                    <td className="px-4 py-3 text-gray-500">{p.unit}</td>
                    <td className="px-4 py-3 text-gray-700">{p.stock_value}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {!loading && tab === 'transactions' && (
        <div className="overflow-hidden rounded-xl border border-gray-200 bg-white">
          <table className="w-full text-sm">
            <thead className="bg-gray-50 text-right text-gray-500">
              <tr>
                <th className="px-4 py-3">التاريخ</th>
                <th className="px-4 py-3">المنتج</th>
                <th className="px-4 py-3">النوع</th>
                <th className="px-4 py-3">الكمية</th>
                <th className="px-4 py-3">الرصيد بعدها</th>
                <th className="px-4 py-3">بواسطة</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {transactions.map((t) => (
                <tr key={t.id}>
                  <td className="px-4 py-3 text-gray-500">{new Date(t.created_at).toLocaleString('ar-EG')}</td>
                  <td className="px-4 py-3 font-medium text-gray-800">{t.product?.name}</td>
                  <td className={`px-4 py-3 font-medium ${typeColor[t.type]}`}>{typeLabel[t.type]}</td>
                  <td className="px-4 py-3 text-gray-700">{t.quantity}</td>
                  <td className="px-4 py-3 text-gray-700">{t.balance_after}</td>
                  <td className="px-4 py-3 text-gray-500">{t.user?.name || '—'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {!loading && tab === 'low' && (
        <div className="overflow-hidden rounded-xl border border-gray-200 bg-white">
          <table className="w-full text-sm">
            <thead className="bg-gray-50 text-right text-gray-500">
              <tr>
                <th className="px-4 py-3">المنتج</th>
                <th className="px-4 py-3">الكمية الحالية</th>
                <th className="px-4 py-3">الحد الأدنى</th>
                <th className="px-4 py-3">الوحدة</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {lowStock.map((p) => (
                <tr key={p.id} className="bg-red-50/50">
                  <td className="px-4 py-3 font-medium text-gray-800">{p.name}</td>
                  <td className="px-4 py-3 font-semibold text-red-600">{p.quantity}</td>
                  <td className="px-4 py-3 text-gray-500">{p.min_quantity}</td>
                  <td className="px-4 py-3 text-gray-500">{p.unit?.name_ar}</td>
                </tr>
              ))}
              {lowStock.length === 0 && (
                <tr><td colSpan={4} className="px-4 py-6 text-center text-gray-400">لا توجد منتجات منخفضة المخزون 🎉</td></tr>
              )}
            </tbody>
          </table>
        </div>
      )}
    </div>
  )
}
