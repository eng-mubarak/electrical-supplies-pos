import { useEffect, useState, useCallback } from 'react'
import api from '../api/axios'
import ProductFormModal from '../components/ProductFormModal'
import { useAuth } from '../context/AuthContext'

export default function Products() {
  const [products, setProducts] = useState([])
  const [meta, setMeta] = useState({ current_page: 1, last_page: 1 })
  const [search, setSearch] = useState('')
  const [lowStockOnly, setLowStockOnly] = useState(false)
  const [loading, setLoading] = useState(true)
  const [showModal, setShowModal] = useState(false)
  const [editingProduct, setEditingProduct] = useState(null)
  const { hasPermission } = useAuth()

  const loadProducts = useCallback((page = 1) => {
    setLoading(true)
    api
      .get('/products', {
        params: { search, low_stock: lowStockOnly ? 1 : undefined, page },
      })
      .then((res) => {
        setProducts(res.data.data)
        setMeta(res.data)
      })
      .finally(() => setLoading(false))
  }, [search, lowStockOnly])

  useEffect(() => {
    const timeout = setTimeout(() => loadProducts(1), 300)
    return () => clearTimeout(timeout)
  }, [loadProducts])

  function openCreate() {
    setEditingProduct(null)
    setShowModal(true)
  }

  function openEdit(product) {
    setEditingProduct(product)
    setShowModal(true)
  }

  async function handleDelete(product) {
    if (!confirm(`هل أنت متأكد من حذف "${product.name}"؟`)) return
    await api.delete(`/products/${product.id}`)
    loadProducts(meta.current_page)
  }

  return (
    <div>
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">المنتجات</h1>
          <p className="text-sm text-gray-500">إدارة منتجات المحل، الأسعار، والمخزون</p>
        </div>
        {hasPermission('products.create') && (
          <button
            onClick={openCreate}
            className="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-600"
          >
            + إضافة منتج
          </button>
        )}
      </div>

      <div className="mb-4 flex flex-wrap items-center gap-3">
        <input
          type="text"
          placeholder="ابحث بالاسم أو الكود أو الباركود..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          className="w-72 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-primary-500 focus:outline-none"
        />
        <label className="flex items-center gap-2 text-sm text-gray-600">
          <input type="checkbox" checked={lowStockOnly} onChange={(e) => setLowStockOnly(e.target.checked)} />
          منخفض المخزون فقط
        </label>
      </div>

      <div className="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <table className="w-full text-sm">
          <thead className="bg-gray-50 text-right text-gray-500">
            <tr>
              <th className="px-4 py-3 font-medium">المنتج</th>
              <th className="px-4 py-3 font-medium">الكود</th>
              <th className="px-4 py-3 font-medium">التصنيف</th>
              <th className="px-4 py-3 font-medium">سعر البيع</th>
              <th className="px-4 py-3 font-medium">الكمية</th>
              <th className="px-4 py-3 font-medium">الوحدة</th>
              <th className="px-4 py-3 font-medium"></th>
            </tr>
          </thead>
          <tbody className="divide-y divide-gray-100">
            {loading && (
              <tr><td colSpan={7} className="px-4 py-6 text-center text-gray-400">جاري التحميل...</td></tr>
            )}
            {!loading && products.length === 0 && (
              <tr><td colSpan={7} className="px-4 py-6 text-center text-gray-400">لا توجد منتجات</td></tr>
            )}
            {products.map((p) => (
              <tr key={p.id} className="hover:bg-gray-50">
                <td className="px-4 py-3 font-medium text-gray-800">{p.name}</td>
                <td className="px-4 py-3 text-gray-500">{p.sku}</td>
                <td className="px-4 py-3 text-gray-500">{p.category?.name || '—'}</td>
                <td className="px-4 py-3 text-gray-700">{p.sale_price}</td>
                <td className={`px-4 py-3 font-semibold ${p.quantity <= p.min_quantity ? 'text-red-600' : 'text-gray-700'}`}>
                  {p.quantity}
                </td>
                <td className="px-4 py-3 text-gray-500">{p.unit?.name_ar}</td>
                <td className="px-4 py-3 text-left">
                  {hasPermission('products.edit') && (
                    <button onClick={() => openEdit(p)} className="ml-3 text-primary-600 hover:underline">تعديل</button>
                  )}
                  {hasPermission('products.delete') && (
                    <button onClick={() => handleDelete(p)} className="text-red-500 hover:underline">حذف</button>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {meta.last_page > 1 && (
        <div className="mt-4 flex items-center justify-center gap-2">
          {Array.from({ length: meta.last_page }, (_, i) => i + 1).map((page) => (
            <button
              key={page}
              onClick={() => loadProducts(page)}
              className={`h-8 w-8 rounded-lg text-sm ${
                page === meta.current_page ? 'bg-primary-500 text-white' : 'bg-white text-gray-600 border border-gray-200'
              }`}
            >
              {page}
            </button>
          ))}
        </div>
      )}

      {showModal && (
        <ProductFormModal
          product={editingProduct}
          onClose={() => setShowModal(false)}
          onSaved={() => {
            setShowModal(false)
            loadProducts(meta.current_page)
          }}
        />
      )}
    </div>
  )
}
