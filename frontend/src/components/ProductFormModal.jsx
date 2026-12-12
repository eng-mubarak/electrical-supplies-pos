import { useEffect, useState } from 'react'
import api from '../api/axios'
import { useAuth } from '../context/AuthContext'

const emptyForm = {
  name: '',
  sku: '',
  barcode: '',
  category_id: '',
  brand_id: '',
  unit_id: '',
  description: '',
  purchase_price: '',
  sale_price: '',
  wholesale_price: '',
  quantity: '',
  min_quantity: '',
}

export default function ProductFormModal({ product, onClose, onSaved }) {
  const [form, setForm] = useState(emptyForm)
  const [categories, setCategories] = useState([])
  const [brands, setBrands] = useState([])
  const [units, setUnits] = useState([])
  const [errors, setErrors] = useState({})
  const [saving, setSaving] = useState(false)
  const { hasPermission } = useAuth()
  const isEdit = Boolean(product)

  useEffect(() => {
    api.get('/categories').then((res) => setCategories(res.data))
    api.get('/brands').then((res) => setBrands(res.data))
    api.get('/units').then((res) => setUnits(res.data))
  }, [])

  useEffect(() => {
    if (product) {
      setForm({
        name: product.name || '',
        sku: product.sku || '',
        barcode: product.barcode || '',
        category_id: product.category_id || '',
        brand_id: product.brand_id || '',
        unit_id: product.unit_id || '',
        description: product.description || '',
        purchase_price: product.purchase_price || '',
        sale_price: product.sale_price || '',
        wholesale_price: product.wholesale_price || '',
        quantity: product.quantity || '',
        min_quantity: product.min_quantity || '',
      })
    }
  }, [product])

  function update(field, value) {
    setForm((f) => ({ ...f, [field]: value }))
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setSaving(true)
    setErrors({})
    try {
      if (isEdit) {
        await api.put(`/products/${product.id}`, form)
      } else {
        await api.post('/products', form)
      }
      onSaved()
    } catch (err) {
      if (err.response?.status === 422) {
        setErrors(err.response.data.errors || {})
      }
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
      <div className="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
        <div className="mb-4 flex items-center justify-between">
          <h2 className="text-lg font-bold text-gray-800">{isEdit ? 'تعديل منتج' : 'إضافة منتج جديد'}</h2>
          <button onClick={onClose} className="text-gray-400 hover:text-gray-600">✕</button>
        </div>

        <form onSubmit={handleSubmit} className="grid grid-cols-2 gap-4">
          <Field label="اسم المنتج" error={errors.name}>
            <input className="input" value={form.name} onChange={(e) => update('name', e.target.value)} required />
          </Field>
          <Field label="كود المنتج (SKU)" error={errors.sku}>
            <input className="input" value={form.sku} onChange={(e) => update('sku', e.target.value)} required />
          </Field>
          <Field label="الباركود" error={errors.barcode}>
            <input className="input" value={form.barcode} onChange={(e) => update('barcode', e.target.value)} />
          </Field>
          <Field label="التصنيف">
            <select className="input" value={form.category_id} onChange={(e) => update('category_id', e.target.value)}>
              <option value="">— بدون —</option>
              {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
            </select>
          </Field>
          <Field label="الماركة">
            <select className="input" value={form.brand_id} onChange={(e) => update('brand_id', e.target.value)}>
              <option value="">— بدون —</option>
              {brands.map((b) => <option key={b.id} value={b.id}>{b.name}</option>)}
            </select>
          </Field>
          <Field label="وحدة البيع" error={errors.unit_id}>
            <select className="input" value={form.unit_id} onChange={(e) => update('unit_id', e.target.value)} required>
              <option value="">اختر الوحدة</option>
              {units.map((u) => <option key={u.id} value={u.id}>{u.name_ar}</option>)}
            </select>
          </Field>

          <Field label="سعر الشراء" error={errors.purchase_price}>
            <input
              className="input"
              type="number"
              step="0.01"
              value={form.purchase_price}
              onChange={(e) => update('purchase_price', e.target.value)}
              disabled={isEdit && !hasPermission('products.edit_purchase_price')}
              required
            />
          </Field>
          <Field label="سعر البيع" error={errors.sale_price}>
            <input className="input" type="number" step="0.01" value={form.sale_price} onChange={(e) => update('sale_price', e.target.value)} required />
          </Field>
          <Field label="سعر الجملة">
            <input className="input" type="number" step="0.01" value={form.wholesale_price} onChange={(e) => update('wholesale_price', e.target.value)} />
          </Field>

          {!isEdit && (
            <Field label="الكمية الابتدائية">
              <input className="input" type="number" step="0.01" value={form.quantity} onChange={(e) => update('quantity', e.target.value)} />
            </Field>
          )}
          <Field label="الحد الأدنى للمخزون">
            <input className="input" type="number" step="0.01" value={form.min_quantity} onChange={(e) => update('min_quantity', e.target.value)} />
          </Field>

          <div className="col-span-2">
            <Field label="الوصف">
              <textarea className="input" rows={2} value={form.description} onChange={(e) => update('description', e.target.value)} />
            </Field>
          </div>

          <div className="col-span-2 mt-2 flex justify-end gap-3">
            <button type="button" onClick={onClose} className="rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-600">
              إلغاء
            </button>
            <button type="submit" disabled={saving} className="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-600 disabled:opacity-50">
              {saving ? 'جاري الحفظ...' : 'حفظ'}
            </button>
          </div>
        </form>
      </div>
    </div>
  )
}

function Field({ label, error, children }) {
  return (
    <div>
      <label className="mb-1 block text-xs font-medium text-gray-600">{label}</label>
      {children}
      {error && <p className="mt-1 text-xs text-red-500">{error[0]}</p>}
    </div>
  )
}
