# GanoEcom

مشروع متجر أحذية مبني بـ Laravel وVue وInertia داخل تطبيق واحد. واجهة العميل مخطط تنفيذها وفق تصميم Figma، ولوحة الإدارة مخطط بناؤها باستخدام Filament بتصميمه الجاهز.

## حالة المشروع

المشروع في بداية التطوير. صفحة البداية وإعدادات Vue وInertia موجودة. أُنشئت لوحة Filament وربطت بحماية الأدمن؛ أفاد المستخدم بنجاح اختبارات اللوحة الخمسة، واختبار طلب Livewire بعد سحب الصلاحية ما زال ينتظر التشغيل. تسجيل العميل وOTP ووظائف المتجر لم تُنفذ بعد.

## التقنيات

- Laravel 13 وPHP، مع Composer لإدارة حزم الباك إند.
- Vue 3 وTypeScript وInertia 3 وTailwind CSS لواجهة العميل.
- Vite Plus لبناء ملفات الواجهة.
- Filament للوحة الأدمن؛ الحزمة مثبتة وإعداد اللوحة قيد التنفيذ.

## المتطلبات

- PHP وامتداداته المطلوبة من Laravel. يحدد `composer.json` الإصدار `^8.3`، لكن اعتماديات Composer المثبتة حاليًا تتطلب PHP **8.4.1 أو أحدث**. تأكد باستخدام `php -v`.
- Composer وNode.js وnpm.
- قاعدة بيانات مهيأة في `.env`؛ المشروع يدعم الإعداد المحلي باستخدام MySQL أو SQLite حسب إعدادات Laravel.
- Laravel Herd اختياري لتشغيل الموقع محليًا.

## إعداد المشروع محليًا

الأوامر التالية لـ Windows CMD من مجلد المشروع. عند وجود ملف `.env` مُعد مسبقًا، احتفظ به ولا تنسخ فوقه أو تغيّر مفتاح التطبيق الموجود.

1. ثبّت الاعتماديات:

   ```cmd
   composer install
   npm install
   ```

2. إذا لم يكن ملف `.env` موجودًا، أنشئه ثم ولّد المفتاح مرة واحدة للبيئة الجديدة:

   ```cmd
   copy .env.example .env
   php artisan key:generate
   ```

3. اضبط اتصال قاعدة البيانات في `.env`. مثال MySQL، بعد إنشاء قاعدة البيانات وتشغيل MySQL:

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=اسم_قاعدة_البيانات
   DB_USERNAME=اسم_المستخدم
   DB_PASSWORD=كلمة_المرور
   ```

4. شغّل migrations وابنِ ملفات الواجهة:

   ```cmd
   php artisan migrate
   npm run build
   ```

لا تضع ملف `.env` أو كلمات المرور في مستودع الكود. `php artisan migrate` يطبّق التغييرات المعلقة على قاعدة البيانات المحددة في `.env`؛ تأكد من الاتصال قبل تشغيله.

## التشغيل

مع Herd، اربط مجلد المشروع باسم تختاره وافتح عنوان `.test` الناتج. في الإعداد المحلي الحالي استُخدم `ganostore.test`. يمكن بدلًا من Herd تشغيل:

```cmd
php artisan serve
```

للتطوير المباشر للواجهة، شغّل الأمر التالي في نافذة أخرى واتركه مفتوحًا:

```cmd
npm run dev
```

أو استخدم `npm run build` لتوليد الملفات الثابتة، ثم أعد البناء عند تغيير ملفات الواجهة.

## إعداد أول أدمن

الـ Seeder موجود لكنه لا يُشغّل تلقائيًا. بعد تطبيق migrations، أضف القيم التالية إلى `.env` باستخدام بياناتك الفعلية وكلمة مرور لا تقل عن 12 حرفًا:

```env
ADMIN_NAME="اسم الأدمن"
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD="كلمة مرور قوية وطويلة"
```

ثم نفّذ:

```cmd
php artisan config:clear
php artisan db:seed --class=AdminSeeder
```

يُنشئ الـ Seeder حساب أدمن مفعّلًا إذا لم يوجد حساب بنفس البريد، ولا يغيّر الحساب الموجود. إنشاء الحساب لا يعني أن لوحة الأدمن جاهزة؛ ربط Filament وحماية اللوحة لا يزالان قيد التنفيذ.

## الاختبارات

لتشغيل اختبارات أساس الأدمن وصلاحية الوصول التجريبية:

```cmd
php artisan test --filter=AdminSeederTest
php artisan test --filter=AdminAccessTest
php artisan test --filter=AdminPanelTest
```

ولتشغيل اختبارات Laravel وفحص أنواع الواجهة:

```cmd
php artisan test
npm run types:check
```

إعداد الاختبارات يستخدم SQLite في الذاكرة، ويتطلب امتداد PDO SQLite في نسخة PHP المستخدمة. لا يعني نجاح اختبار المسار التجريبي اكتمال اختبار لوحة Filament.

## التوثيق والمراجع

- [قواعد التطوير](AGENTS.md)
- [المتطلبات وشروط القبول](docs/spec.md)
- [Architecture](docs/architecture.md)
- [مراحل التنفيذ](docs/phases.md)
- [الأدوار والمراجعة](docs/roles.md)
- [تصميم واجهة العميل على Figma](https://www.figma.com/design/vK713mepF7drvhg3TysTUt/T.Shoes?node-id=0-1)
- [مرجع الواجهة](https://stepup-footwear.ai.studio/)
