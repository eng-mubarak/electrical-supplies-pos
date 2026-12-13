import { useEffect, useState } from 'react'
import api from '../api/axios'

const reportTabs = [
  { key: 'sales', label: 'المبيعات' },
  { key: 'purchases', label: 'المشتريات' },
  { key: 'profit', label: 'الأرباح' },
  { key: 'top', label: 'الأكثر مبيعًا' },
  { key: 'low', label: 'الأقل مبيعًا' },
  { key: 'customers-debt', label: 'مديونية العملاء' },
  { key: 'suppliers-debt', label: 'مستحقات الموردين' },
  { key: 'returns', label: 'المرتجعات' },
  { key: 'by-user', label: 'حسب المستخدم' },
]

export default function Reports() {
  const [tab, setTab] = useState('sales')
  const [from, setFrom] = useState(new Date(new Date().setDate(1)).toISOString().slice(0, 10))
  const [to, setTo] = useState(new Date().toISOString().slice(0, 10))
  // النتيجة محفوظة مع التبويب الذي طلبها: عند تغيير التبويب لا تُعرض بيانات التبويب السابق
  const [result, setResult] = useState({ tab: null, data: null })
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    setLoading(true)
    let url = ''
    let params = { from, to }

    if (tab === 'sales') url = '/reports/sales'
    else if (tab === 'purchases') url = '/reports/purchases'
    else if (tab === 'profit') url = '/reports/profit'
    else if (tab === 'top') { url = '/reports/product-performance'; params.order = 'desc' }
    else if (tab === 'low') { url = '/reports/product-performance'; params.order = 'asc' }
    else if (tab === 'customers-debt') { url = '/reports/customers-debt'; params = {} }
    else if (tab === 'suppliers-debt') { url = '/reports/suppliers-debt'; params = {} }
    else if (tab === 'returns') url = '/reports/returns'
    else if (tab === 'by-user') url = '/reports/sales-by-user'

    const requestedTab = tab
    api.get(url, { params }).then((res) => setResult({ tab: requestedTab, data: res.data })).finally(() => setLoading(false))
  }, [tab, from, to])

  const data = result.tab === tab ? result.data : null

  const needsDateRange = !['customers-debt', 'suppliers-debt'].includes(tab)

  return (
    <div>
      <h1 className="mb-1 text-2xl font-bold text-gray-800">التقارير</h1>
      <p className="mb-6 text-sm text-gray-500">تقارير تفصيلية عن أداء المحل</p>

      <div className="mb-4 flex flex-wrap gap-2">
        {reportTabs.map((t) => (
          <button
            key={t.key}
            onClick={() => setTab(t.key)}
            className={`rounded-lg px-3 py-1.5 text-sm ${tab === t.key ? 'bg-primary-500 text-white' : 'bg-white border border-gray-200 text-gray-600'}`}
          >
            {t.label}
          </button>
        ))}
      </div>

      {needsDateRange && (
        <div className="mb-4 flex items-center gap-3">
          <div>
            <label className="mb-1 block text-xs text-gray-500">من تاريخ</label>
            <input type="date" value={from} onChange={(e) => setFrom(e.target.value)} className="rounded-lg border border-gray-300 px-3 py-1.5 text-sm" />
          </div>
          <div>
            <label className="mb-1 block text-xs text-gray-500">إلى تاريخ</label>
            <input type="date" value={to} onChange={(e) => setTo(e.target.value)} className="rounded-lg border border-gray-300 px-3 py-1.5 text-sm" />
          </div>
        </div>
      )}

      {loading && <p className="text-gray-400">جاري التحميل...</p>}
      {!loading && data && <ReportBody tab={tab} data={data} />}
    </div>
  )
}

function ReportBody({ tab, data }) {
  if (tab === 'sales') {
    return (
      <>
        <SummaryCards items={[
          ['إجمالي المبيعات', data.total_sales],
          ['عدد الفواتير', data.total_invoices],
          ['نقدي', data.cash_total],
          ['آجل', data.credit_total],
        ]} />
        <SimpleTable
          columns={['رقم الفاتورة', 'التاريخ', 'العميل', 'الإجمالي', 'طريقة الدفع']}
          rows={data.sales.map((s) => [s.invoice_number, new Date(s.created_at).toLocaleDateString('ar-EG'), s.customer?.name || 'نقدي', s.total, s.payment_type === 'cash' ? 'نقدي' : 'آجل'])}
        />
      </>
    )
  }
  if (tab === 'purchases') {
    return (
      <>
        <SummaryCards items={[['إجمالي المشتريات', data.total_purchases], ['عدد الفواتير', data.total_invoices], ['المتبقي للموردين', data.total_remaining]]} />
        <SimpleTable
          columns={['رقم الفاتورة', 'التاريخ', 'المورد', 'الإجمالي', 'المتبقي']}
          rows={data.purchases.map((p) => [p.invoice_number, new Date(p.created_at).toLocaleDateString('ar-EG'), p.supplier?.name, p.total, p.remaining])}
        />
      </>
    )
  }
  if (tab === 'profit') {
    return (
      <>
        <SummaryCards items={[['إجمالي المبيعات', data.total_revenue], ['إجمالي التكلفة', data.total_cost], ['صافي الربح', data.total_profit]]} />
        <SimpleTable
          columns={['المنتج', 'الكمية المباعة', 'الإيراد', 'التكلفة', 'الربح']}
          rows={data.products.map((p) => [p.name, p.total_quantity, p.total_revenue, p.total_cost, p.profit])}
        />
      </>
    )
  }
  if (tab === 'top' || tab === 'low') {
    return <SimpleTable columns={['المنتج', 'الكود', 'الكمية المباعة', 'الإيراد']} rows={data.products.map((p) => [p.name, p.sku, p.total_quantity, p.total_revenue])} />
  }
  if (tab === 'customers-debt') {
    return (
      <>
        <SummaryCards items={[['إجمالي المديونيات', data.total_debt]]} />
        <SimpleTable columns={['العميل', 'الهاتف', 'المستحق']} rows={data.customers.map((c) => [c.name, c.phone || '—', c.balance])} />
      </>
    )
  }
  if (tab === 'suppliers-debt') {
    return (
      <>
        <SummaryCards items={[['إجمالي المستحقات', data.total_payable]]} />
        <SimpleTable columns={['المورد', 'الهاتف', 'المستحق']} rows={data.suppliers.map((s) => [s.name, s.phone || '—', s.balance])} />
      </>
    )
  }
  if (tab === 'returns') {
    return (
      <>
        <SummaryCards items={[['مرتجعات بيع', data.total_sale_returns], ['مرتجعات شراء', data.total_purchase_returns]]} />
        <SimpleTable
          columns={['التاريخ', 'النوع', 'الإجمالي', 'السبب']}
          rows={data.returns.map((r) => [new Date(r.created_at).toLocaleDateString('ar-EG'), r.type === 'sale' ? 'مرتجع بيع' : 'مرتجع شراء', r.total, r.reason || '—'])}
        />
      </>
    )
  }
  if (tab === 'by-user') {
    return <SimpleTable columns={['المستخدم', 'عدد الفواتير', 'إجمالي المبيعات']} rows={data.data.map((u) => [u.name, u.invoices_count, u.total_sales])} />
  }
  return null
}

function SummaryCards({ items }) {
  return (
    <div className="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
      {items.map(([label, value]) => (
        <div key={label} className="rounded-xl bg-white border border-gray-200 p-4">
          <p className="text-xs text-gray-500">{label}</p>
          <p className="mt-1 text-lg font-bold text-gray-800">{typeof value === 'number' ? value.toFixed(2) : value}</p>
        </div>
      ))}
    </div>
  )
}

function SimpleTable({ columns, rows }) {
  return (
    <div className="overflow-hidden rounded-xl border border-gray-200 bg-white">
      <table className="w-full text-sm">
        <thead className="bg-gray-50 text-right text-gray-500">
          <tr>{columns.map((c) => <th key={c} className="px-4 py-3">{c}</th>)}</tr>
        </thead>
        <tbody className="divide-y divide-gray-100">
          {rows.map((row, i) => (
            <tr key={i}>{row.map((cell, j) => <td key={j} className="px-4 py-3 text-gray-700">{cell}</td>)}</tr>
          ))}
          {rows.length === 0 && <tr><td colSpan={columns.length} className="px-4 py-6 text-center text-gray-400">لا توجد بيانات</td></tr>}
        </tbody>
      </table>
    </div>
  )
}
