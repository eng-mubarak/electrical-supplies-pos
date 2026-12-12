import { useEffect, useState, useCallback } from 'react'
import api from '../api/axios'
import { useAuth } from '../context/AuthContext'

export default function Purchases() {
  const [purchases, setPurchases] = useState([])
  const [loading, setLoading] = useState(true)
  const [showForm, setShowForm] = useState(false)
  const { hasPermission } = useAuth()

  const load = useCallback(() => {
    setLoading(true)
    api.get('/purchases').then((res) => setPurchases(res.data.data)).finally(() => setLoading(false))
  }, [])

  useEffect(() => { load() }, [load])

  async function handleCancel(purchase) {
    if (!confirm(`إلغاء فاتورة الشراء ${purchase.invoice_number}؟ سيتم خصم الكميات من المخزون.`)) return
    await api.post(`/purchases/${purchase.id}/cancel`)
    load()
  }

  return (
    <div>
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">المشتريات</h1>
          <p className="text-sm text-gray-500">فواتير الشراء من الموردين — يتم تحديث المخزون تلقائيًا</p>
        </div>
        {hasPermission('purchases.create') && (
          <button onClick={() => setShowForm(true)} className="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-600">
            + فاتورة شراء جديدة
          </button>
        )}
      </div>

      <div className="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <table className="w-full text-sm">
          <thead className="bg-gray-50 text-right text-gray-500">
            <tr>
              <th className="px-4 py-3">رقم الفاتورة</th>
              <th className="px-4 py-3">التاريخ</th>
              <th className="px-4 py-3">المورد</th>
              <th className="px-4 py-3">الإجمالي</th>
              <th className="px-4 py-3">المتبقي</th>
              <th className="px-4 py-3">الحالة</th>
              <th className="px-4 py-3"></th>
            </tr>
          </thead>
          <tbody className="divide-y divide-gray-100">
            {loading && <tr><td colSpan={7} className="px-4 py-6 text-center text-gray-400">جاري التحميل...</td></tr>}
            {!loading && purchases.map((p) => (
              <tr key={p.id} className={p.status === 'cancelled' ? 'opacity-50' : ''}>
                <td className="px-4 py-3 font-medium text-gray-800">{p.invoice_number}</td>
                <td className="px-4 py-3 text-gray-500">{new Date(p.created_at).toLocaleDateString('ar-EG')}</td>
                <td className="px-4 py-3 text-gray-500">{p.supplier?.name}</td>
                <td className="px-4 py-3 font-semibold text-gray-700">{p.total}</td>
                <td className="px-4 py-3 text-orange-600">{p.remaining}</td>
                <td className="px-4 py-3">
                  <span className={`rounded-full px-2 py-1 text-xs ${p.status === 'completed' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600'}`}>
                    {p.status === 'completed' ? 'مكتملة' : 'ملغاة'}
                  </span>
                </td>
                <td className="px-4 py-3 text-left">
                  {hasPermission('purchases.delete') && p.status === 'completed' && (
                    <button onClick={() => handleCancel(p)} className="text-red-500 hover:underline">إلغاء</button>
                  )}
                </td>
              </tr>
            ))}
            {!loading && purchases.length === 0 && <tr><td colSpan={7} className="px-4 py-6 text-center text-gray-400">لا توجد فواتير شراء</td></tr>}
          </tbody>
        </table>
      </div>

      {showForm && <PurchaseFormModal onClose={() => setShowForm(false)} onSaved={() => { setShowForm(false); load() }} />}
    </div>
  )
}

function PurchaseFormModal({ onClose, onSaved }) {
  const [suppliers, setSuppliers] = useState([])
  const [products, setProducts] = useState([])
  const [supplierId, setSupplierId] = useState('')
  const [items, setItems] = useState([])
  const [productSearch, setProductSearch] = useState('')
  const [results, setResults] = useState([])
  const [discount, setDiscount] = useState(0)
  const [paid, setPaid] = useState('')
  const [error, setError] = useState('')
  const [saving, setSaving] = useState(false)

  useEffect(() => {
    api.get('/suppliers', { params: { per_page: 200 } }).then((res) => setSuppliers(res.data.data))
  }, [])

  useEffect(() => {
    if (productSearch.length < 1) { setResults([]); return }
    const t = setTimeout(() => {
      api.get('/products/quick-search', { params: { q: productSearch } }).then((res) => setResults(res.data))
    }, 250)
    return () => clearTimeout(t)
  }, [productSearch])

  function addItem(product) {
    setItems((prev) => [...prev, { product, quantity: 1, unit_price: product.purchase_price }])
    setProductSearch('')
    setResults([])
  }

  function updateItem(index, field, value) {
    setItems((prev) => prev.map((it, i) => (i === index ? { ...it, [field]: value } : it)))
  }

  function removeItem(index) {
    setItems((prev) => prev.filter((_, i) => i !== index))
  }

  const subtotal = items.reduce((sum, i) => sum + i.quantity * i.unit_price, 0)
  const total = Math.max(subtotal - (Number(discount) || 0), 0)

  async function handleSubmit(e) {
    e.preventDefault()
    setError('')
    if (!supplierId) { setError('يرجى اختيار المورد'); return }
    if (items.length === 0) { setError('أضف منتجًا واحدًا على الأقل'); return }
    setSaving(true)
    try {
      await api.post('/purchases', {
        supplier_id: supplierId,
        discount: Number(discount) || 0,
        paid: Number(paid) || 0,
        items: items.map((i) => ({ product_id: i.product.id, quantity: i.quantity, unit_price: i.unit_price })),
      })
      onSaved()
    } catch (err) {
      setError(err.response?.data?.message || 'حدث خطأ')
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
      <form onSubmit={handleSubmit} className="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
        <h2 className="mb-4 text-lg font-bold text-gray-800">فاتورة شراء جديدة</h2>

        <label className="mb-1 block text-xs font-medium text-gray-600">المورد</label>
        <select className="input mb-3" value={supplierId} onChange={(e) => setSupplierId(e.target.value)} required>
          <option value="">اختر المورد</option>
          {suppliers.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
        </select>

        <label className="mb-1 block text-xs font-medium text-gray-600">إضافة منتج</label>
        <div className="relative mb-3">
          <input className="input" placeholder="ابحث عن منتج..." value={productSearch} onChange={(e) => setProductSearch(e.target.value)} />
          {results.length > 0 && (
            <div className="absolute z-10 mt-1 max-h-48 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
              {results.map((p) => (
                <button type="button" key={p.id} onClick={() => addItem(p)} className="block w-full px-4 py-2 text-right text-sm hover:bg-gray-50">
                  {p.name} <span className="text-gray-400">({p.sku})</span>
                </button>
              ))}
            </div>
          )}
        </div>

        <table className="mb-3 w-full text-sm">
          <thead className="text-right text-gray-500"><tr><th>المنتج</th><th>الكمية</th><th>سعر الشراء</th><th>الإجمالي</th><th></th></tr></thead>
          <tbody className="divide-y divide-gray-100">
            {items.map((item, idx) => (
              <tr key={idx}>
                <td className="py-1">{item.product.name}</td>
                <td className="py-1"><input type="number" step="0.01" value={item.quantity} onChange={(e) => updateItem(idx, 'quantity', Number(e.target.value))} className="w-20 rounded border border-gray-200 px-2 py-1" /></td>
                <td className="py-1"><input type="number" step="0.01" value={item.unit_price} onChange={(e) => updateItem(idx, 'unit_price', Number(e.target.value))} className="w-24 rounded border border-gray-200 px-2 py-1" /></td>
                <td className="py-1 font-medium">{(item.quantity * item.unit_price).toFixed(2)}</td>
                <td className="py-1"><button type="button" onClick={() => removeItem(idx)} className="text-red-500">✕</button></td>
              </tr>
            ))}
          </tbody>
        </table>

        <div className="grid grid-cols-2 gap-3">
          <div>
            <label className="mb-1 block text-xs font-medium text-gray-600">الخصم</label>
            <input type="number" step="0.01" className="input" value={discount} onChange={(e) => setDiscount(e.target.value)} />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium text-gray-600">المدفوع الآن</label>
            <input type="number" step="0.01" className="input" value={paid} onChange={(e) => setPaid(e.target.value)} placeholder="0" />
          </div>
        </div>

        <div className="mt-3 text-left text-lg font-bold text-gray-800">الإجمالي: {total.toFixed(2)}</div>

        {error && <div className="mt-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600">{error}</div>}

        <div className="mt-4 flex justify-end gap-3">
          <button type="button" onClick={onClose} className="rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-600">إلغاء</button>
          <button type="submit" disabled={saving} className="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">
            {saving ? 'جاري الحفظ...' : 'حفظ الفاتورة'}
          </button>
        </div>
      </form>
    </div>
  )
}
