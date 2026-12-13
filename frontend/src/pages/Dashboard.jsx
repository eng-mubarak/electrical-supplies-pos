import { useEffect, useState } from 'react'
import api from '../api/axios'
import { useAuth } from '../context/AuthContext'

export default function Dashboard() {
  const { user } = useAuth()
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    api.get('/dashboard').then((res) => setData(res.data)).finally(() => setLoading(false))
  }, [])

  if (loading) return <p className="text-gray-400">جاري التحميل...</p>
  if (!data) return null

  const statCards = [
    { label: 'مبيعات اليوم', value: data.today_sales_total.toFixed(2), color: 'bg-blue-50 text-blue-700' },
    { label: 'عدد الفواتير اليوم', value: data.today_invoices_count, color: 'bg-green-50 text-green-700' },
    { label: 'أرباح اليوم', value: data.today_profit.toFixed(2), color: 'bg-purple-50 text-purple-700' },
    { label: 'قيمة المخزون', value: data.stock_value.toFixed(2), color: 'bg-orange-50 text-orange-700' },
  ]

  const maxChartValue = Math.max(...data.sales_chart.map((d) => d.total), 1)

  return (
    <div>
      <h1 className="mb-1 text-2xl font-bold text-gray-800">مرحبًا، {user?.name} 👋</h1>
      <p className="mb-6 text-gray-500">نظرة عامة على أداء المحل</p>

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {statCards.map((card) => (
          <div key={card.label} className={`rounded-xl p-5 ${card.color}`}>
            <p className="text-sm font-medium opacity-80">{card.label}</p>
            <p className="mt-2 text-2xl font-bold">{card.value}</p>
          </div>
        ))}
      </div>

      <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div className="rounded-xl bg-white p-4 text-gray-700 border border-gray-200">
          <p className="text-sm text-gray-500">مبيعات هذا الأسبوع</p>
          <p className="text-xl font-bold">{data.week_sales_total.toFixed(2)}</p>
        </div>
        <div className="rounded-xl bg-white p-4 text-gray-700 border border-gray-200">
          <p className="text-sm text-gray-500">مبيعات هذا الشهر</p>
          <p className="text-xl font-bold">{data.month_sales_total.toFixed(2)}</p>
        </div>
      </div>

      {/* رسم بياني بسيط لمبيعات آخر 7 أيام */}
      <div className="mt-6 rounded-xl border border-gray-200 bg-white p-5">
        <h2 className="mb-4 text-sm font-semibold text-gray-700">مبيعات آخر 7 أيام</h2>
        <div className="flex h-40 items-end justify-between gap-2">
          {data.sales_chart.map((d) => (
            <div key={d.date} className="flex h-full flex-1 flex-col items-center justify-end gap-1">
              <div
                className="w-full rounded-t-md bg-primary-500"
                style={{ height: `${Math.max((d.total / maxChartValue) * 88, 3)}%` }}
                title={d.total}
              ></div>
              <span className="text-[10px] text-gray-400">{d.date.slice(5)}</span>
            </div>
          ))}
        </div>
      </div>

      <div className="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
        {/* المنتجات منخفضة المخزون */}
        <div className="rounded-xl border border-gray-200 bg-white p-5">
          <h2 className="mb-3 text-sm font-semibold text-gray-700">المنتجات منخفضة المخزون</h2>
          {data.low_stock_products.length === 0 && <p className="text-sm text-gray-400">لا توجد منتجات منخفضة المخزون 🎉</p>}
          <ul className="space-y-2">
            {data.low_stock_products.map((p) => (
              <li key={p.id} className="flex justify-between text-sm">
                <span className="text-gray-700">{p.name}</span>
                <span className="font-semibold text-red-600">{p.quantity}</span>
              </li>
            ))}
          </ul>
        </div>

        {/* أكثر المنتجات مبيعًا */}
        <div className="rounded-xl border border-gray-200 bg-white p-5">
          <h2 className="mb-3 text-sm font-semibold text-gray-700">أكثر المنتجات مبيعًا</h2>
          {data.top_products.length === 0 && <p className="text-sm text-gray-400">لا توجد بيانات بعد</p>}
          <ul className="space-y-2">
            {data.top_products.map((p) => (
              <li key={p.id} className="flex justify-between text-sm">
                <span className="text-gray-700">{p.name}</span>
                <span className="font-semibold text-primary-600">{p.total_quantity}</span>
              </li>
            ))}
          </ul>
        </div>
      </div>

      {/* آخر الفواتير */}
      <div className="mt-6 rounded-xl border border-gray-200 bg-white p-5">
        <h2 className="mb-3 text-sm font-semibold text-gray-700">آخر الفواتير</h2>
        <table className="w-full text-sm">
          <thead className="text-right text-gray-500">
            <tr><th className="pb-2">رقم الفاتورة</th><th className="pb-2">العميل</th><th className="pb-2">الإجمالي</th><th className="pb-2">الكاشير</th></tr>
          </thead>
          <tbody className="divide-y divide-gray-100">
            {data.recent_sales.map((s) => (
              <tr key={s.id}>
                <td className="py-2 font-medium text-gray-800">{s.invoice_number}</td>
                <td className="py-2 text-gray-500">{s.customer?.name || 'عميل نقدي'}</td>
                <td className="py-2 text-gray-700">{s.total}</td>
                <td className="py-2 text-gray-500">{s.user?.name}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  )
}
