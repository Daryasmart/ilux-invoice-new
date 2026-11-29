# فاکتور iLUX

مخزن رسمی افزونهٔ وردپرس «فاکتور iLUX». ریشهٔ همین مخزن، خودِ پوشهٔ افزونه است
(`ilux-invoice.php` در ریشه).

## وضعیت این نسخه

نسخه: **1.4.1**

برای اینکه بستهٔ `ilux-invoice.zip` ساخته شود و وردپرس بتواند خودکار به‌روزرسانی
کند، دو فایل بزرگ باید یک بار در مخزن قرار بگیرند (چون از طریق API قابل آپلود
نبودند):

| فایل | مسیر در مخزن |
|---|---|
| `app.html` (صفحهٔ برنامه با فونت IRANSans جاسازی‌شده، حدود ۱٫۴ مگابایت) | `app/app.html` |
| `seed.php` (دادهٔ اولیهٔ لیست قیمت‌ها) | `data/seed.php` |

### افزودن این دو فایل با مرورگر (بدون git)

1. در GitHub به پوشهٔ `app` بروید → **Add file → Upload files** → فایل
   `app.html` را از پوشهٔ افزونهٔ نسخهٔ ۱.۳.۱ یا ۱.۴.۰ روی سیستم بکشید و رها
   کنید → **Commit changes**.
2. همین کار را برای پوشهٔ `data` با فایل `seed.php` تکرار کنید.

### فعال‌کردن ساخت خودکار بسته

GitHub اجازهٔ ساخت فایل workflow را از طریق API نداد؛ یک بار دستی:

1. فایل `tools/release-workflow.yml` را باز کنید → **Raw** → کل متن را کپی کنید.
2. در مخزن: **Add file → Create new file** → نام:
   `.github/workflows/release.yml` → متن را بچسبانید → **Commit changes**.

از این پس با هر push روی `main` (و هر تگ `v*`) اکشن اجرا می‌شود، نسخه را از
هدر افزونه می‌خواند، بستهٔ کامل `ilux-invoice.zip` را با پوشهٔ ریشهٔ
`ilux-invoice` می‌سازد و به Releases می‌چسباند.

## به‌روزرسانی در وردپرس

افزونه از آخرین Release همین مخزن به‌روزرسانی می‌شود:

```
https://api.github.com/repos/Daryasmart/ilux-invoice-new/releases/latest
```

نکتهٔ مهم: نسخهٔ نصب‌شده باید ۱.۴.۱ یا بالاتر باشد تا کد به‌روزرسان را داشته
باشد. نسخهٔ ۱.۴.۰ را یک بار به‌صورت دستی با بستهٔ Release به ۱.۴.۱ برسانید
(و مطمئن شوید فقط یک پوشهٔ افزونه روی سرور است).

منبع را می‌توان با `wp-config.php` عوض کرد:

```php
define( 'ILUX_INV_UPDATE_URL', 'https://example.com/ilux-invoice.json' );
```

## انتشار نسخهٔ جدید

1. `Version:` و `ILUX_INV_VERSION` را در `ilux-invoice.php` و `Stable tag` را در
   `readme.txt` بالا ببرید و تغییرات را بنویسید.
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
