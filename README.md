# Electrical Supplies POS — Sales & Inventory System

A complete point-of-sale and inventory management system for an electrical supplies store: products, stock, purchases, sales, returns, customer debts, supplier payments, printable invoices and nine reports.

It was built to run a real shop, not as an exercise. Every stock and money movement goes through one central service layer inside database transactions, so the numbers cannot drift.

## Try it without installing anything

**Live demo:** https://eng-mubarak.github.io/portfolio/pos-demo/ — opens straight into a demo account with sample data (one tap, no signup). It is the same front end with a mock API, so nothing is saved between visits.

To run the real thing on a machine, follow **Quick start** below.

## Stack

| Layer | What it uses |
|---|---|
| Backend | Laravel 12 (PHP 8.2), Sanctum token auth, REST API |
| Frontend | React 18 + Vite 5 + Tailwind CSS, full Arabic RTL interface |
| Database | MySQL or SQLite, 23 migrations, 17 Eloquent models, seeded demo data |

## What it does

- **Roles and permissions** — admin, manager and cashier out of the box, with per-permission control managed from the UI
- **POS screen** — instant product search, cart, line discounts, cash and credit sales, printable invoice
- **Stock integrity** — inventory is updated automatically on every sale, purchase, return and manual adjustment, inside `app/Services/` transactions
- **Customer debts and supplier payables** — balances tracked per party, payments recorded and reconciled
- **Nine reports** — sales, purchases, profit, product performance, stock movement, customer debt, supplier payables, returns, and sales by user
- **Arabic RTL UI** — responsive for desktop and tablet

## Screenshots

Inventory movement view:

![Inventory](docs/screenshots/pos-inventory.jpg)

Sale invoice and printing:

![Invoice](docs/screenshots/pos-sale-invoice.jpg)

## Project structure

```
pos-system/
├── backend/                    Laravel API
│   ├── app/Models/             17 models: User, Role, Permission, Product, Category, Brand,
│   │                           Unit, Customer, Supplier, Payment, Sale, SaleItem, Purchase,
│   │                           PurchaseItem, ProductReturn, ReturnItem, InventoryTransaction
│   ├── app/Services/           InventoryService, PaymentService, SaleService,
│   │                           PurchaseService, ReturnService — the central business logic
│   ├── app/Http/Controllers/Api/  15 API controllers
│   ├── app/Http/Middleware/    CheckPermission
│   ├── database/migrations/    20 migrations
│   └── routes/api.php          All API routes with permission middleware
└── frontend/                   React + Vite + Tailwind (RTL)
    └── src/
        ├── pages/              Dashboard, POS, Sales, Products, Inventory, Customers,
        │                       Suppliers, Purchases, Returns, Reports, Users, Login
        ├── components/         Sidebar, Topbar, ProductFormModal, InvoicePrint
        ├── context/            AuthContext, ToastContext
        └── layouts/            DashboardLayout
```

## Running it locally

**Requirements:** PHP 8.2+, Composer, Node.js 18+, MySQL.

```bash
# 1. Backend
cd backend
composer install
cp .env.example .env
php artisan key: generate
# set DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env, then:
php artisan migrate --seed
php artisan serve            # http://localhost:8000

# 2. Frontend (in a second terminal)
cd frontend
npm install
cp .env.example .env
npm run dev                  # http://localhost:5173
```

## One click start

`start-pos-system.bat` (Windows) and `start-pos-system.sh` (macOS / Linux) set the whole project up and run it. You only need **PHP 8.2+, Composer and Node.js 18+** installed once. No MySQL server, no `.env` editing, no manual commands.

What one double-click does, in order:

| Step | What it runs | When |
|---|---|---|
| 1 | `composer install` | first run only (skipped once `vendor/` exists) |
| 2 | copies `backend/.env.example` to `backend/.env` | first run only |
| 3 | `php artisan key:generate` | first run only (when `APP_KEY` is empty) |
| 4 | creates `backend/database/database.sqlite` | first run only |
| 5 | `php artisan migrate --force --seed` | every run, safe to repeat |
| 6 | `npm install` in `frontend/` | first run only |
| 7 | `php artisan serve` on :8000 and `npm run dev` on :5173 | every run |

The database is SQLite by default, so the demo needs no database server. To switch to MySQL, edit `DB_CONNECTION` and the `DB_*` lines in `backend/.env`; the script leaves an existing `.env` alone.

If Composer is not installed, the script downloads it once into `backend/composer.phar` and uses that, so the only things that must already be on the machine are PHP 8.2+ and Node.js 18+. If `php` is not on PATH it also looks in `C:\xampp\php` and `C:\laragon\bin\php`, and every missing prerequisite gets one clear sentence saying what to install instead of a silent failure.

## Running the tests

The backend has a PHPUnit feature-test suite that drives the real HTTP API: authentication and permissions, products, sales, purchases, returns, inventory, customers and suppliers, the nine reports and the dashboard. It runs on an in-memory SQLite database, so it never touches real data.

```bash
cd backend
php artisan test          # or: vendor/bin/phpunit
```

First run only, if `vendor/` does not exist yet:

```bash
composer install
```

Expected result: 74 tests, 356 assertions, all green. Add `--filter=SaleApiTest` to run one file, or `--testdox` for a readable list.

The seeder creates two accounts: `admin` / `admin123` (full access) and `cashier` / `cashier123` (limited).

On Windows there is also `start-pos-system.bat`, which launches both servers and opens the app in one double-click.

## Notes

- Change the seeded passwords and set `APP_ENV=production` and `APP_DEBUG=false` before using this in a real shop.
- Arabic strings are currently written inline to move fast. Moving them to translation files (i18next) later would not touch the business logic.
- `InvoicePrint.jsx` is the place to adapt if you want ESC/POS output for a thermal printer instead of browser printing.

---

# نظام إدارة محل الأدوات الكهربائية — المشروع الكامل (Phase 1-8)

نظام POS احترافي كامل مبني بـ Laravel (Backend/API) + React (Frontend) + MySQL.

## ✅ كل المراحل المُنجزة

| المرحلة | المحتوى |
|---|---|
| Phase 1 | Authentication + Roles/Permissions + Users |
| Phase 2 | المنتجات + التصنيفات + الماركات + الوحدات + المخزون |
| Phase 3 | العملاء + الموردين + المدفوعات |
| Phase 4 | شاشة POS + المبيعات + الفواتير القابلة للطباعة |
| Phase 5 | المشتريات + المرتجعات (بيع وشراء) |
| Phase 6 | Dashboard حقيقي + 9 تقارير تفصيلية |
| Phase 7 | إدارة المستخدمين والصلاحيات من الواجهة + Rate Limiting + CORS |
| Phase 8 | تحسينات الأداء (Indexes) + استجابة كاملة للتابلت + إشعارات Toast |

## 🧩 المزايا الرئيسية الجاهزة
- تسجيل دخول آمن (Sanctum) + 3 أدوار (admin/manager/cashier) قابلة للتخصيص بالكامل من الواجهة
- شاشة بيع (POS) سريعة: بحث فوري، سلة، خصومات، بيع نقدي/آجل، طباعة فاتورة
- تحديث المخزون تلقائيًا في كل عملية (بيع، شراء، مرتجع، تعديل جرد يدوي) داخل Database Transactions آمنة
- إدارة ديون العملاء ومستحقات الموردين وتسجيل الدفعات
- 9 تقارير: مبيعات، مشتريات، أرباح، أداء المنتجات، حركة منتج، مديونية عملاء، مستحقات موردين، مرتجعات، مبيعات حسب المستخدم
- واجهة عربية RTL بالكامل، متجاوبة مع الديسكتوب والتابلت

## 📁 هيكل المشروع الكامل
```
pos-system/
├── backend/   (Laravel API)
│   ├── app/Models/            كل الجداول: User, Role, Permission, Product, Category,
│   │                          Brand, Unit, Customer, Supplier, Payment, Sale, SaleItem,
│   │                          Purchase, PurchaseItem, ProductReturn, ReturnItem, InventoryTransaction
│   ├── app/Services/          InventoryService, PaymentService, SaleService,
│   │                          PurchaseService, ReturnService  (المنطق المركزي الآمن)
│   ├── app/Http/Controllers/Api/   كل الـ Controllers (13 controller)
│   ├── app/Http/Middleware/CheckPermission.php
│   ├── database/migrations/   19 migration مرتبة بالتسلسل
│   ├── database/seeders/      بيانات ابتدائية جاهزة
│   └── routes/api.php         كل الـ API Routes مع الصلاحيات
└── frontend/  (React + Vite + Tailwind RTL)
    └── src/
        ├── pages/              Dashboard, POS, Sales, Products, Inventory,
        │                       Customers, Suppliers, Purchases, Returns, Reports, Users, Login
        ├── components/         Sidebar, Topbar, ProductFormModal, InvoicePrint
        ├── context/            AuthContext, ToastContext
        └── layouts/DashboardLayout.jsx
```

---

## 🚀 خطوات التشغيل الكاملة (نفّذها مرة واحدة بالترتيب)

### المتطلبات
1. **PHP 8.2+** و**Composer** → https://getcomposer.org
2. **Node.js 18+** → https://nodejs.org
3. **MySQL** (عبر XAMPP أو Laragon على Windows، أو مثبت مباشرة)

### الخطوة 1: إنشاء مشروع Laravel ونقل الملفات
```bash
composer create-project laravel/laravel backend-fresh
```
انسخ **كل محتويات مجلد `backend/`** المرسل لك فوق `backend-fresh/` (استبدال عند التعارض)، ثم أعد تسميته إلى `backend`.

### الخطوة 2: تثبيت الحزم المطلوبة
```bash
cd backend
composer require laravel/sanctum
```

### الخطوة 3: إعداد قاعدة البيانات
```bash
# أنشئ قاعدة بيانات باسم pos_electrical في MySQL أولًا
cp .env.example .env
php artisan key:generate
```
عدّل `DB_USERNAME` و`DB_PASSWORD` في `.env` حسب إعدادات MySQL عندك.

### الخطوة 4: تشغيل قاعدة البيانات
```bash
php artisan migrate
php artisan db:seed
```
هذا ينشئ تلقائيًا:
- مستخدم **admin** / `admin123` (كل الصلاحيات)
- مستخدم **cashier** / `cashier123` (صلاحيات محدودة)
- التصنيفات والوحدات الافتراضية (كابلات، لمبات، مفاتيح...، قطعة/متر/لفة...)

### الخطوة 5: تشغيل السيرفر
```bash
php artisan serve
```
Backend يعمل على: `http://localhost:8000`

### الخطوة 6: تشغيل الواجهة
في نافذة طرفية جديدة:
```bash
cd frontend
npm install
cp .env.example .env
npm run dev
```
Frontend يعمل على: `http://localhost:5173`

### الخطوة 7: الدخول والتجربة
افتح `http://localhost:5173` وسجّل دخول بـ `admin` / `admin123`.

---

## ⚡ تشغيل سريع بضغطة واحدة (بعد إتمام التسطيب مرة واحدة فقط)
مش محتاج تكرر كل الأوامر كل مرة. استخدم ملف `start-pos-system.bat` الموجود في جذر المشروع (بجانب مجلدي backend وfrontend):

1. اعمل **اختصار (Shortcut)** لملف `start-pos-system.bat` واسحبه لسطح المكتب.
2. اضغط عليه دبل كليك في أي وقت — هيشغّل السيرفرين تلقائيًا (Backend + Frontend) ويفتحلك النظام في المتصفح لوحده.
3. لإيقاف النظام: قفل النافذتين السوداوين (Backend / Frontend) اللي هتفتح.

💡 ملحوظة: النظام يفضل "موقع محلي" بيشتغل من جهازك، مش برنامج Desktop منفصل — يعني السيرفر لازم يكون شغال (ولو في الخلفية) عشان تقدر تستخدمه، وده اللي ملف الـ .bat بيسهّله عليك بضغطة واحدة بدل فتح Terminal يدويًا.

**تسلسل تجربة مقترح:**
1. من "المنتجات" أضف بعض المنتجات (كابل، لمبة، مفتاح...) مع كمية ابتدائية.
2. من "الموردين" أضف موردًا، ثم من "المشتريات" اعمل فاتورة شراء تزيد المخزون.
3. من "شاشة البيع" اعمل فاتورة بيع — لاحظ خصم المخزون تلقائيًا وإمكانية الطباعة.
4. من "العملاء" جرّب بيع آجل ثم سجّل تحصيل دفعة.
5. من "لوحة التحكم" و"التقارير" شاهد كل الأرقام تتحدث تلقائيًا.
6. من "المستخدمين" جرّب تعديل صلاحيات دور الكاشير، ثم سجّل دخول بحساب `cashier` وشاهد الفرق.

---

## 🔒 ملاحظات أمان مهمة قبل الاستخدام الفعلي في المحل
- غيّر كلمتي مرور `admin` و`cashier` الافتراضيتين فورًا من صفحة "المستخدمين".
- عند النشر الفعلي (وليس التجربة المحلية)، غيّر `APP_ENV=production` و`APP_DEBUG=false` في `.env`.
- استخدم HTTPS دائمًا عند النشر على سيرفر حقيقي.

## 🛠️ الصيانة والتطوير المستقبلي (اختياري)
- لدعم اللغة الإنجليزية لاحقًا: النصوص العربية حاليًا مكتوبة مباشرة بالكود (لتسريع التطوير)، ويمكن نقلها لملفات ترجمة (i18next) لاحقًا دون تغيير المنطق.
- لإضافة طابعة حرارية (Thermal Printer) بدل الطباعة العادية: `InvoicePrint.jsx` جاهز للتعديل ليصدر تنسيق ESC/POS.
- كل الحسابات المالية الحساسة (بيع، شراء، مخزون، دفعات) تمر عبر `app/Services/` داخل Database Transactions — أي تعديل مستقبلي يجب أن يمر من هناك للحفاظ على تناسق البيانات.
