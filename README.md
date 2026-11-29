# فاکتور iLUX

مخزن رسمی افزونهٔ وردپرس «فاکتور iLUX». ریشهٔ همین مخزن، خودِ پوشهٔ افزونه است
(`ilux-invoice.php` در ریشه).

## نصب

از صفحهٔ Releases فایل `ilux-invoice.zip` را بردارید و در
«افزونه‌ها ← افزودن ← بارگذاری افزونه» نصب کنید.

## به‌روزرسانی خودکار

افزونه از آخرین Release همین مخزن به‌روزرسانی می‌شود:

```
https://api.github.com/repos/Daryasmart/ilux-invoice-new/releases/latest
```

با فشار دادن هر تگ `v*` (مثلاً `v1.4.1`)، اکشن
`.github/workflows/release.yml` بستهٔ کامل `ilux-invoice.zip` را می‌سازد و به
Release می‌چسباند. وردپرس همان را به‌عنوان به‌روزرسانی نصب می‌کند.

برای عوض‌کردن منبع، در `wp-config.php`:

```php
define( 'ILUX_INV_UPDATE_URL', 'https://example.com/ilux-invoice.json' );
```

## انتشار نسخهٔ جدید

1. نسخه را در `ilux-invoice.php` (`Version:` و `ILUX_INV_VERSION`) و
   `readme.txt` (`Stable tag`) بالا ببرید و تغییرات را بنویسید.
2. تگ بزنید:

```bash
git tag v1.4.2
git push origin v1.4.2
```

اکشن، بسته را می‌سازد و Release را منتشر می‌کند.

## فایل‌های ضروری

`app/app.html` (صفحهٔ برنامه با فونت جاسازی‌شده) و `data/seed.php` (دادهٔ اولیهٔ
لیست قیمت‌ها) باید در مخزن باشند؛ اکشن بدون آن‌ها عمداً fail می‌شود تا بستهٔ
ناقص منتشر نشود.
