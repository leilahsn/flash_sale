# Flash Sale Engine

A Laravel REST API for temporary product reservations and order creation with limited inventory.

این پروژه یک موتور فروش محدود (Flash Sale) است که امکان مشاهده محصولات، رزرو موقت موجودی و تبدیل رزرو معتبر به سفارش را فراهم می‌کند. تمرکز اصلی پروژه جلوگیری از فروش بیش از موجودی واقعی (Overselling)، مدیریت انقضای رزروها و حفظ سازگاری اطلاعات در درخواست‌های همزمان است.

## تکنولوژی‌ها

- PHP 8.3
- Laravel 13
- MariaDB
- Laravel Sanctum
- Database Transactions
- Pessimistic Locking (`lockForUpdate`)
- Laravel Cache
- Laravel Queue
- Laravel Scheduler
- PHPUnit / Laravel Feature Tests

## قابلیت‌ها

- نمایش محصولات فعال و موجودی قابل رزرو
- رزرو یک واحد از محصول به مدت ۵ دقیقه
- جلوگیری از رزرو بیشتر از موجودی واقعی
- جلوگیری از تبدیل رزرو منقضی‌شده به سفارش
- جلوگیری از ثبت چند سفارش با یک رزرو
- محدودکردن دسترسی کاربران به رزروهای متعلق به خودشان
- منقضی‌کردن رزروهای گذشته با Command زمان‌بندی‌شده
- استفاده از Cache برای فهرست محصولات
- پاک‌سازی Cache پس از تغییر موجودی قابل رزرو
- اجرای پردازش‌های پس از ثبت سفارش با Queue
- احراز هویت با Laravel Sanctum

## پیش‌نیازها

برای اجرای پروژه به موارد زیر نیاز دارید:

- PHP 8.3 یا بالاتر
- Composer
- MariaDB یا MySQL
- PHP Extensions موردنیاز Laravel، از جمله PDO MySQL

## نصب و راه‌اندازی

### 1. دریافت پروژه

```bash
git clone <repository-url>
cd flash-sale-engine
```

### 2. نصب وابستگی‌ها

```bash
composer install
```

### 3. تنظیم فایل محیطی

```bash
cp .env.example .env
```

مقادیر دیتابیس را در فایل `.env` تنظیم کنید:

```env
APP_NAME="Flash Sale Engine"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=flash_sale
DB_USERNAME=root
DB_PASSWORD=

CACHE_STORE=database
QUEUE_CONNECTION=database
```

مقادیر دیتابیس را متناسب با محیط خود تغییر دهید.

> اگر MariaDB روی پورت دیگری اجرا می‌شود، مقدار `DB_PORT` را اصلاح کنید.

### 4. تولید کلید برنامه

```bash
php artisan key:generate
```

### 5. اجرای Migrationها

```bash
php artisan migrate
```

### 6. ایجاد اطلاعات اولیه

```bash
php artisan db:seed
```

Seeder پروژه تعدادی کاربر و محصول آزمایشی ایجاد می‌کند.

### 7. اجرای سرور

```bash
php artisan serve
```

آدرس پیش‌فرض API:

```text
http://127.0.0.1:8000
```

## ساختار اصلی پروژه

```text
app/
├── Console/
│   └── Commands/
│       └── ExpireReservations.php
│
├── Events/
│   └── OrderCreated.php
│
├── Http/
│   └── Controllers/
│       └── Api/
│           ├── AuthController.php
│           ├── ProductController.php
│           ├── ReservationController.php
│           └── OrderController.php
│
├── Jobs/
│   └── ProcessOrderCreated.php
│
├── Listeners/
│   └── ProcessOrderCreatedListener.php
│
├── Models/
│   ├── User.php
│   ├── Product.php
│   ├── Reservation.php
│   └── Order.php
│
└── Services/
    ├── ProductCacheService.php
    ├── ReservationService.php
    └── OrderService.php

routes/
├── api.php
└── console.php

tests/
└── Feature/
```

## API Endpoints

تمام درخواست‌ها و پاسخ‌های API با فرمت JSON هستند.

### 1. ورود کاربر

`POST /api/login`

ورودی:

```json
{
    "mobile": "09120000001",
    "password": "Password123"
}
```

در صورت ورود موفق، توکن Sanctum برگردانده می‌شود.

نمونه پاسخ:

```json
{
    "success": true,
    "data": {
        "user": {
            "id": 1,
            "mobile": "09120000001"
        },
        "token": "YOUR_ACCESS_TOKEN",
        "token_type": "Bearer"
    }
}
```

### 2. دریافت اطلاعات کاربر

`GET /api/me`

نیازمند احراز هویت.

### 3. خروج کاربر

`POST /api/logout`

نیازمند احراز هویت.

توکن دسترسی فعلی حذف می‌شود.

### 4. دریافت فهرست محصولات

`GET /api/products`

پارامتر اختیاری:

```text
?page=1
```

این Endpoint محصولات فعال را به همراه اطلاعات موجودی نمایش می‌دهد.

نمونه ساختار پاسخ:

```json
{
    "success": true,
    "data": {
        "current_page": 1,
        "data": [
            {
                "id": 1,
                "name": "Product Name",
                "price": "150000.00",
                "stock": 10,
                "active_reservations": 2,
                "confirmed_orders": 3,
                "available_stock": 5,
                "is_available": true
            }
        ],
        "total": 10
    }
}
```

موجودی قابل رزرو از فرمول زیر محاسبه می‌شود:

```text
Available Stock =
Total Stock
- Active Reservations
- Confirmed Orders
```

رزروهایی که زمان انقضای آن‌ها گذشته است، در محاسبه موجودی فعال در نظر گرفته نمی‌شوند.

### 5. رزرو محصول

`POST /api/products/{id}/reserve`

نیازمند احراز هویت.

این درخواست یک واحد از محصول را برای کاربر به مدت ۵ دقیقه رزرو می‌کند.

نمونه:

```http
POST /api/products/1/reserve
Authorization: Bearer YOUR_ACCESS_TOKEN
Accept: application/json
```

در صورت نبود موجودی قابل رزرو، پاسخ HTTP 409 برگردانده می‌شود.

### 6. ثبت سفارش

`POST /api/orders`

نیازمند احراز هویت.

ورودی:

```json
{
    "reservation_id": 1
}
```

در صورت معتبر بودن رزرو، سفارش ثبت می‌شود و وضعیت رزرو به `converted` تغییر می‌کند.

اگر رزرو منقضی شده باشد یا متعلق به کاربر دیگری باشد، سفارش ثبت نخواهد شد.

## منطق رزرو و جلوگیری از Overselling

یکی از مهم‌ترین بخش‌های پروژه، جلوگیری از رزرو بیش از موجودی واقعی محصول است.

برای این منظور، هنگام رزرو محصول از Database Transaction و قفل سطری استفاده شده است:

```php
DB::transaction(function () use ($productId) {
    $product = Product::query()
        ->lockForUpdate()
        ->findOrFail($productId);

    // Check available stock
    // Create reservation
});
```

`lockForUpdate()` باعث می‌شود درخواست‌های متعارض برای تغییر موجودی یک محصول، به‌صورت کنترل‌شده اجرا شوند.

برای مثال، اگر موجودی محصول فقط یک عدد باشد و دو کاربر همزمان برای رزرو آن درخواست ارسال کنند، درخواست دوم تا آزادشدن قفل منتظر می‌ماند. پس از بررسی مجدد موجودی، فقط در صورتی رزرو موفق می‌شود که موجودی کافی وجود داشته باشد.

این منطق در سطح دیتابیس پیاده‌سازی شده و به Cache وابسته نیست.

## وضعیت‌های رزرو

رزروها سه وضعیت دارند:

| وضعیت | توضیح |
|---|---|
| `active` | رزرو فعال و در مهلت اعتبار |
| `expired` | مهلت رزرو به پایان رسیده است |
| `converted` | رزرو به سفارش تبدیل شده است |

هر رزرو فقط یک بار می‌تواند به سفارش تبدیل شود.

همچنین برای ستون `orders.reservation_id` محدودیت Unique تعریف شده تا یک رزرو نتواند بیش از یک سفارش ایجاد کند.

## مدیریت انقضای رزروها

برای منقضی‌کردن رزروهای گذشته، یک Artisan Command ایجاد شده است:

```bash
php artisan reservations:expire
```

این Command رزروهایی را که زمان انقضای آن‌ها گذشته است پیدا می‌کند و وضعیت آن‌ها را به `expired` تغییر می‌دهد.

برای اجرای خودکار Command، در Scheduler پروژه زمان‌بندی یک‌دقیقه‌ای تعریف شده است.

اجرای Scheduler در محیط توسعه:

```bash
php artisan schedule:work
```

در محیط Production باید Cron مربوط به Laravel Scheduler تنظیم شود:

```cron
* * * * * cd /path/to/flash-sale-engine && php artisan schedule:run >> /dev/null 2>&1
```

## Queue و پردازش پس از سفارش

پس از ثبت موفق سفارش، Event زیر Dispatch می‌شود:

```text
OrderCreated
```

این Event توسط Listener دریافت شده و Job مربوط به پردازش سفارش را به Queue ارسال می‌کند:

```text
OrderCreated
    |
    v
ProcessOrderCreatedListener
    |
    v
ProcessOrderCreated Job
```

برای اجرای Queue Worker:

```bash
php artisan queue:work
```

در حال حاضر Job اطلاعات سفارش را در Log ثبت می‌کند. این ساختار امکان اضافه‌کردن پردازش‌هایی مانند ارسال پیامک، اطلاع‌رسانی و سایر عملیات پس از ثبت سفارش را فراهم می‌کند.

## Cache

فهرست محصولات برای کاهش تعداد Queryهای دیتابیس Cache می‌شود.

برای جلوگیری از استفاده از داده‌های قدیمی پس از تغییر موجودی قابل رزرو، از Versioned Cache Keys استفاده شده است.

پس از عملیات زیر Cache نامعتبر می‌شود:

- ایجاد رزرو جدید
- ثبت سفارش
- منقضی‌شدن رزروها

زمان اعتبار Cache فهرست محصولات در پیاده‌سازی فعلی ۶۰ ثانیه است.

## تست‌ها

اجرای تمام تست‌ها:

```bash
php artisan test
```

اجرای تست‌های سفارش:

```bash
php artisan test --filter=OrderTest
```

تست‌های Feature پروژه سناریوهای مهم زیر را بررسی می‌کنند:

1. ثبت موفق سفارش از طریق رزرو معتبر
2. جلوگیری از ثبت سفارش با رزرو منقضی‌شده
3. جلوگیری از ثبت چند سفارش برای یک رزرو
4. جلوگیری از استفاده کاربر دیگر از رزرو
5. جلوگیری از رزرو بیش از موجودی محصول
6. جلوگیری از رزرو محصول غیرفعال
7. جلوگیری از رزرو محصول بدون موجودی قابل رزرو

> تست رقابت دو کاربر در نسخه فعلی، درخواست‌ها را به‌صورت متوالی اجرا می‌کند. برای اثبات رفتار واقعی در شرایط همزمانی، باید تست Integration جداگانه با دو اتصال مستقل به MariaDB و اجرای همزمان درخواست‌ها انجام شود. همچنین برای اعتبارسنجی واقعی `lockForUpdate` باید از دیتابیسی استفاده شود که قفل سطری را پشتیبانی کند؛ SQLite جایگزین مناسبی برای این تست نیست.

## نکات امنیتی

- رمز عبور کاربران به‌صورت Hash ذخیره می‌شود.
- مسیرهای خصوصی API با Laravel Sanctum محافظت می‌شوند.
- کاربران فقط به رزروهای متعلق به خود دسترسی دارند.
- Endpoint ورود دارای Rate Limiting است.
- اطلاعات محرمانه نباید در Git Commit شوند.
- فایل `.env` نباید در Repository قرار بگیرد.

## تصمیمات فنی

- استفاده از Transaction برای حفظ سازگاری اطلاعات
- استفاده از Row-Level Lock برای جلوگیری از Overselling
- ذخیره قیمت محصول در لحظه رزرو به‌عنوان `unit_price`
- استفاده از Unique Constraint برای جلوگیری از ثبت سفارش تکراری
- استفاده از Queue برای پردازش‌های غیرهمزمان
- استفاده از Scheduler برای مدیریت انقضای رزروها
- استفاده از Cache Versioning برای Invalidation

---

## License

This project was developed as a technical assignment.
