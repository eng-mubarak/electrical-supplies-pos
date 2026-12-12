import { useRef } from 'react'

export default function InvoicePrint({ sale, onClose }) {
  const printRef = useRef(null)

  function handlePrint() {
    const printContents = printRef.current.innerHTML
    const win = window.open('', '_blank', 'width=380,height=700')
    win.document.write(`
      <html dir="rtl" lang="ar">
        <head>
          <title>فاتورة ${sale.invoice_number}</title>
          <style>
            body { font-family: 'Cairo', Arial, sans-serif; padding: 16px; font-size: 13px; }
            table { width: 100%; border-collapse: collapse; margin-top: 8px; }
            th, td { text-align: right; padding: 4px 2px; border-bottom: 1px solid #eee; }
            .center { text-align: center; }
            .total-row { font-weight: bold; font-size: 15px; border-top: 2px solid #333; }
            h2 { margin-bottom: 2px; }
          </style>
        </head>
        <body>${printContents}</body>
      </html>
    `)
    win.document.close()
    win.focus()
    win.print()
  }

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
      <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div ref={printRef}>
          <div className="center">
            <h2>محل الأدوات الكهربائية</h2>
            <p className="text-sm text-gray-500">فاتورة مبيعات</p>
          </div>

          <div className="mt-4 text-sm">
            <p><strong>رقم الفاتورة:</strong> {sale.invoice_number}</p>
            <p><strong>التاريخ:</strong> {new Date(sale.created_at).toLocaleString('ar-EG')}</p>
            <p><strong>العميل:</strong> {sale.customer?.name || 'عميل نقدي'}</p>
            <p><strong>الكاشير:</strong> {sale.user?.name}</p>
          </div>

          <table>
            <thead>
              <tr>
                <th>المنتج</th>
                <th>كمية</th>
                <th>سعر</th>
                <th>إجمالي</th>
              </tr>
            </thead>
            <tbody>
              {sale.items?.map((item) => (
                <tr key={item.id}>
                  <td>{item.product?.name}</td>
                  <td>{item.quantity}</td>
                  <td>{item.unit_price}</td>
                  <td>{item.total}</td>
                </tr>
              ))}
            </tbody>
          </table>

          <table>
            <tbody>
              <tr><td>الإجمالي الفرعي</td><td>{sale.subtotal}</td></tr>
              <tr><td>الخصم</td><td>{sale.discount}</td></tr>
              <tr className="total-row"><td>الإجمالي</td><td>{sale.total}</td></tr>
              <tr><td>المدفوع</td><td>{sale.paid}</td></tr>
              <tr><td>المتبقي</td><td>{sale.remaining}</td></tr>
              <tr><td>طريقة الدفع</td><td>{sale.payment_type === 'cash' ? 'نقدي' : 'آجل'}</td></tr>
            </tbody>
          </table>

          <p className="mt-4 center text-xs text-gray-400">شكرًا لتعاملكم معنا 🙏</p>
        </div>

        <div className="mt-6 flex gap-3">
          <button onClick={onClose} className="flex-1 rounded-lg border border-gray-200 py-2 text-sm text-gray-600">إغلاق</button>
          <button onClick={handlePrint} className="flex-1 rounded-lg bg-primary-500 py-2 text-sm font-semibold text-white">طباعة الفاتورة</button>
        </div>
      </div>
    </div>
  )
}
