# فاکتور iLUX

مخزن رسمی افزونهٔ وردپرس «فاکتور iLUX». ریشهٔ همین مخزن، خودِ پوشهٔ افزونه است
(`ilux-invoice.php` در ریشه).

## وضعیت

نسخه: **1.4.1** — همهٔ فایل‌های PHP در مخزن هستند.

دو فایل بزرگ در مخزن نیستند (حجمشان از طریق API گیت‌هاب قابل انتقال نبود):

| فایل | مسیر | وضعیت |
|---|---|---|
| `app.html` (صفحهٔ برنامه، ~۱٫۴ مگابایت) | `app/app.html` | اکشن آن را از سایت زنده می‌گیرد |
| `seed.php` (دادهٔ اولیه) | `data/seed.php` | روی سایت با `.htaccess` بسته است؛ اکشن یک جایگزین خالی می‌گذارد |

اکشن `release.yml` هنگام ساخت بسته، هر یک از این دو فایل را که در مخزن نبود از
سایت زنده (`https://daryasmart.com/wp-content/plugins/ilux-invoice`) برمی‌دارد.
اگر خواستید بستهٔ مستقل از سایت باشد، همان دو فایل را یک بار با
«Add file → Upload files» در پوشه‌های `app` و `data` آپلود کنید.

## فعال‌کردن ساخت خودکار بسته (یک بار)

ساخت فایل workflow از طریق API گیت‌هاب مجاز نبود، پس یک بار دستی:

1. فایل `tools/release-workflow.yml` را باز کنید → دکمهٔ **Raw** → کل متن را کپی کنید.
2. آدرس `https://github.com/Daryasmart/ilux-invoice-new/new/main/.github/workflows`
   → نام فایل: `release.yml` → متن را بچسبانید → **Commit changes**.

از این پس با هر push روی `main` (و هر تگ `v*`) اکشن اجرا می‌شود، نسخه را از هدر
افزونه می‌خواند، `ilux-invoice.zip` را با پوشهٔ ریشهٔ `ilux-invoice` می‌سازد و به
Releases می‌چسباند.

## به‌روزرسانی در وردپرس

```
https://api.github.com/repos/Daryasmart/ilux-invoice-new/releases/latest
```

نسخهٔ نصب‌شده باید ۱٫۴٫۱ یا بالاتر باشد تا به‌روزرسان را داشته باشد؛ نسخهٔ
۱٫۴٫۰ را یک بار با بستهٔ Release به ۱٫۴٫۱ برسانید (و مطمئن شوید فقط یک پوشهٔ
`ilux-invoice` روی سرور است).

منبع جایگزین:

```php
define( 'ILUX_INV_UPDATE_URL', 'https://example.com/ilux-invoice.json' );
```

## انتشار نسخهٔ جدید

1. `Version:` و `ILUX_INV_VERSION` در `ilux-invoice.php` و `Stable tag` در
   `readme.txt` را بالا ببرید.
2. کامیت و push روی `main`؛ اکشن خودش Release می‌سازد.

## ساختار

```
ilux-invoice.php               هدر افزونه و راه‌اندازی
uninstall.php                  پاک‌سازی هنگام حذف
app/app.html                   صفحهٔ برنامه (فونت جاسازی‌شده)
app/index.php
includes/class-ilux-app.php    سرو صفحه، دانلود فایل، کد کوتاه
includes/class-ilux-store.php  ذخیره‌سازی + مهاجرت داده
includes/class-ilux-rest.php   REST API
includes/class-ilux-admin.php  منو و صفحهٔ دسترسی‌ها
includes/class-ilux-page.php   اعمال تغییرات نسخه روی app.html
includes/class-ilux-updater.php به‌روزرسانی از GitHub Releases
includes/patches/              patchهای صفحه (1.4.0-a..d)
data/seed.php                  دادهٔ اولیه
tools/release-workflow.yml     قالب workflow انتشار
```
