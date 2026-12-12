import { useState, useEffect, useRef } from 'react'
import api from '../api/axios'
import InvoicePrint from '../components/InvoicePrint'
import { useAuth } from '../context/AuthContext'
import { useToast } from '../context/ToastContext'

export default function POS() {
  const [search, setSearch] = useState('')
  const [results, setResults] = useState([])
  const [cart, setCart] = useState([]) // {product, quantity, unit_price, discount}
  const [customers, setCustomers] = useState([])
  const [customerId, setCustomerId] = useState('')
  const [paymentType, setPaymentType] = useState('cash')
  const [globalDiscount, setGlobalDiscount] = useState(0)
  const [paid, setPaid] = useState('')
  const [completedSale, setCompletedSale] = useState(null)
  const [error, setError] = useState('')
  const [submitting, setSubmitting] = useState(false)
  const searchRef = useRef(null)
  const { hasPermission } = useAuth()
  const { showToast } = useToast()

  useEffect(() => {
    api.get('/customers', { params: { per_page: 200 } }).then((res) => setCustomers(res.data.data))
  }, [])

  useEffect(() => {
    if (search.length < 1) {
      setResults([])
      return
    }
    const t = setTimeout(() => {
      api.get('/products/quick-search', { params: { q: search } }).then((res) => setResults(res.data))
    }, 250)
    return () => clearTimeout(t)
  }, [search])

  function addToCart(product) {
    setCart((prev) => {
      const existing = prev.find((i) => i.product.id === product.id)
      if (existing) {
        return prev.map((i) => (i.product.id === product.id ? { ...i, quantity: i.quantity + 1 } : i))
      }
      return [...prev, { product, quantity: 1, unit_price: product.sale_price, discount: 0 }]
    })
    setSearch('')
    setResults([])
    searchRef.current?.focus()
  }

  function updateCartItem(productId, field, value) {
    setCart((prev) => prev.map((i) => (i.product.id === productId ? { ...i, [field]: value } : i)))
  }

  function removeFromCart(productId) {
    setCart((prev) => prev.filter((i) => i.product.id !== productId))
  }

  const subtotal = cart.reduce((sum, i) => sum + i.quantity * i.unit_price - (Number(i.discount) || 0), 0)
  const total = Math.max(subtotal - (Number(globalDiscount) || 0), 0)
  const paidAmount = paymentType === 'cash' ? total : Number(paid) || 0
  const remaining = paymentType === 'credit' ? Math.max(total - paidAmount, 0) : 0

  async function handleCheckout() {
    setError('')
    if (cart.length === 0) {
      setError('السلة فارغة، أضف منتجات أولاً')
      return
    }
    setSubmitting(true)
    try {
      const res = await api.post('/sales', {
        customer_id: customerId || null,
        payment_type: paymentType,
        discount: Number(globalDiscount) || 0,
        paid: paymentType === 'credit' ? paidAmount : total,
        items: cart.map((i) => ({
          product_id: i.product.id,
          quantity: i.quantity,
          unit_price: i.unit_price,
          discount: Number(i.discount) || 0,
        })),
      })
      setCompletedSale(res.data.sale)
      showToast('تم إتمام عملية البيع بنجاح ✅')
      setCart([])
      setCustomerId('')
      setGlobalDiscount(0)
      setPaid('')
      setPaymentType('cash')
    } catch (err) {
      setError(err.response?.data?.message || 'حدث خطأ أثناء إتمام البيع')
    } finally {
      setSubmitting(false)
    }
  }

  if (!hasPermission('sales.create')) {
    return <p className="text-red-500">ليس لديك صلاحية للوصول لشاشة البيع</p>
  }

  return (
    <div className="grid h-[calc(100vh-7rem)] grid-cols-1 gap-4 lg:h-[calc(100vh-8rem)] lg:grid-cols-3">
      {/* عمود البحث والمنتجات */}
      <div className="flex flex-col rounded-xl border border-gray-200 bg-white p-4 lg:col-span-2">
        <div className="relative mb-4">
          <input
            ref={searchRef}
            autoFocus
            type="text"
            placeholder="ابحث بالاسم / الكود / امسح الباركود..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            className="w-full rounded-lg border border-gray-300 px-4 py-3 text-base focus:border-primary-500 focus:outline-none"
          />
          {results.length > 0 && (
            <div className="absolute z-10 mt-1 max-h-72 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
              {results.map((p) => (
                <button
                  key={p.id}
                  onClick={() => addToCart(p)}
                  className="flex w-full items-center justify-between px-4 py-2.5 text-right text-sm hover:bg-gray-50"
                >
                  <div>
                    <p className="font-medium text-gray-800">{p.name}</p>
                    <p className="text-xs text-gray-400">{p.sku} · متاح: {p.quantity} {p.unit?.name_ar}</p>
                  </div>
                  <span className="font-semibold text-primary-600">{p.sale_price}</span>
                </button>
              ))}
            </div>
          )}
        </div>

        <div className="flex-1 overflow-y-auto">
          <table className="w-full text-sm">
            <thead className="sticky top-0 bg-gray-50 text-right text-gray-500">
              <tr>
                <th className="px-3 py-2">المنتج</th>
                <th className="px-3 py-2 w-24">الكمية</th>
                <th className="px-3 py-2 w-28">السعر</th>
                <th className="px-3 py-2 w-24">خصم</th>
                <th className="px-3 py-2 w-28">الإجمالي</th>
                <th className="px-3 py-2 w-10"></th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {cart.map((item) => (
                <tr key={item.product.id}>
                  <td className="px-3 py-2 font-medium text-gray-800">{item.product.name}</td>
                  <td className="px-3 py-2">
                    <input
                      type="number"
                      min="0.01"
                      step="0.01"
                      value={item.quantity}
                      onChange={(e) => updateCartItem(item.product.id, 'quantity', Number(e.target.value))}
                      className="w-full rounded border border-gray-200 px-2 py-1"
                    />
                  </td>
                  <td className="px-3 py-2">
                    <input
                      type="number"
                      step="0.01"
                      value={item.unit_price}
                      disabled={!hasPermission('sales.edit_price')}
                      onChange={(e) => updateCartItem(item.product.id, 'unit_price', Number(e.target.value))}
                      className="w-full rounded border border-gray-200 px-2 py-1 disabled:bg-gray-100"
                    />
                  </td>
                  <td className="px-3 py-2">
                    <input
                      type="number"
                      step="0.01"
                      value={item.discount}
                      onChange={(e) => updateCartItem(item.product.id, 'discount', e.target.value)}
                      className="w-full rounded border border-gray-200 px-2 py-1"
                    />
                  </td>
                  <td className="px-3 py-2 font-semibold text-gray-700">
                    {(item.quantity * item.unit_price - (Number(item.discount) || 0)).toFixed(2)}
                  </td>
                  <td className="px-3 py-2 text-left">
                    <button onClick={() => removeFromCart(item.product.id)} className="text-red-500">✕</button>
                  </td>
                </tr>
              ))}
              {cart.length === 0 && (
                <tr><td colSpan={6} className="px-3 py-10 text-center text-gray-400">السلة فارغة — ابحث عن منتج لإضافته</td></tr>
              )}
            </tbody>
          </table>
        </div>
      </div>

      {/* عمود إتمام البيع */}
      <div className="flex flex-col rounded-xl border border-gray-200 bg-white p-4">
        <h2 className="mb-3 text-lg font-bold text-gray-800">إتمام البيع</h2>

        <label className="mb-1 text-xs font-medium text-gray-600">العميل (اختياري)</label>
        <select value={customerId} onChange={(e) => setCustomerId(e.target.value)} className="input mb-3">
          <option value="">— عميل نقدي —</option>
          {customers.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
        </select>

        <label className="mb-1 text-xs font-medium text-gray-600">طريقة الدفع</label>
        <div className="mb-3 flex gap-2">
          <button onClick={() => setPaymentType('cash')} className={`flex-1 rounded-lg border py-2 text-sm font-medium ${paymentType === 'cash' ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-gray-200 text-gray-500'}`}>نقدي</button>
          <button onClick={() => setPaymentType('credit')} className={`flex-1 rounded-lg border py-2 text-sm font-medium ${paymentType === 'credit' ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-gray-200 text-gray-500'}`}>آجل</button>
        </div>

        <label className="mb-1 text-xs font-medium text-gray-600">خصم على الفاتورة</label>
        <input type="number" step="0.01" value={globalDiscount} onChange={(e) => setGlobalDiscount(e.target.value)} className="input mb-3" />

        {paymentType === 'credit' && (
          <>
            <label className="mb-1 text-xs font-medium text-gray-600">المبلغ المدفوع الآن</label>
            <input type="number" step="0.01" value={paid} onChange={(e) => setPaid(e.target.value)} className="input mb-3" placeholder="0" />
          </>
        )}

        <div className="mt-auto space-y-1 border-t border-gray-100 pt-3 text-sm">
          <div className="flex justify-between text-gray-500"><span>الإجمالي الفرعي</span><span>{subtotal.toFixed(2)}</span></div>
          <div className="flex justify-between text-gray-500"><span>الخصم</span><span>{Number(globalDiscount || 0).toFixed(2)}</span></div>
          <div className="flex justify-between text-lg font-bold text-gray-800"><span>الإجمالي</span><span>{total.toFixed(2)}</span></div>
          {paymentType === 'credit' && (
            <>
              <div className="flex justify-between text-gray-500"><span>المدفوع</span><span>{paidAmount.toFixed(2)}</span></div>
              <div className="flex justify-between font-semibold text-red-600"><span>المتبقي</span><span>{remaining.toFixed(2)}</span></div>
            </>
          )}
        </div>

        {error && <div className="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600">{error}</div>}

        <button
          onClick={handleCheckout}
          disabled={submitting || cart.length === 0}
          className="mt-3 w-full rounded-lg bg-primary-500 py-3 text-base font-bold text-white hover:bg-primary-600 disabled:opacity-50"
        >
          {submitting ? 'جاري إتمام البيع...' : 'إتمام البيع'}
        </button>
      </div>

      {completedSale && <InvoicePrint sale={completedSale} onClose={() => setCompletedSale(null)} />}
    </div>
  )
}
