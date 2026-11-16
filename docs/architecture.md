# Architecture

## الوضع الحالي

Laravel 13، Vue 3، Inertia 3، TypeScript، Tailwind 4، Vite Plus وWayfinder. route `/` يعرض Welcome؛ middleware Inertia مسجل. الجداول الحالية users وsessions وcache وjobs وpassword_reset_tokens. وظائف المتجر وAuth المخصص لم تُنفذ.

## تدفق الطلبات

لوحة الأدمن: Filament Panel بتصميمه القياسي وLivewire، داخل نفس التطبيق وقاعدة البيانات، دون لوحة Vue موازية. تستخدم Filament Resources للنماذج والجداول والصفحات، وServices فقط لمنطق العمل الذي يستدعي ذلك. هذه Resources تختلف عن API Resources، وFilament UI Actions ليست طبقة Actions مخصصة. حظر الدخول للوحة يُطبق في السيرفر، بما يشمل طلبات Livewire، وليس عبر إخفاء التنقل فقط. Filament لم يُثبت بعد؛ توافق الإصدار والاعتماديات يُتحقق منه عند التثبيت.

واجهة العميل: Vue + Inertia وفق تصميم Figma؛ التدفق التالي يخصها.

Laravel web routes → Middleware → Form Request → Controller → Eloquent → Inertia props → Vue page. يُستخدم Service عند وجود منطق عمل فعلي معقد أو مشترك، وResource عند الحاجة لتنسيق البيانات؛ لا يلزم المرور بكل الطبقات. لا حاجة لـ API منفصل للواجهة الحالية. لا تمرر أسرارًا ضمن props. استخدم redirects وأخطاء validation الخاصة بـ Inertia.

المشروع صغير: لا Actions ولا طبقات افتراضية. Repository فقط عند وجود حاجة حقيقية للوصول للبيانات، وليس wrapper لعمليات Eloquent. لا interfaces أو base classes استباقية. العمليات البسيطة تستخدم Eloquent مباشرة داخل Controller.

## التنظيم المقترح

## دورة بناء الميزة

نبني ميزة واحدة كاملة في كل مرة: شروط القبول → قاعدة البيانات والعلاقات والصلاحيات والتحقق والمنطق المطلوب → نجاح اختبارات الباك المناسبة → واجهة الميزة وربطها → تجربة التدفق ومراجعة التسليم. لا ننهي باك المشروع كله قبل الواجهات.

Feature Tests هي الأساس لتدفقات الطلبات والمصادقة والصلاحيات والتحقق والحفظ؛ Unit Tests للقواعد والحسابات المستقلة فقط. نجاح Unit وحدها لا يكفي. في Filament نختبر الأساس ثم نبني Resource ونختبر عملياته؛ إعداد النماذج والجداول والتحقق المرتبط بها يتم داخل Filament دون Controllers أو Form Requests موازية. في واجهة العميل نجهز ونختبر Laravel وبيانات Inertia ثم نبني Vue، دون API إضافي.

## تنظيم الملفات

قواعد التطوير الملزمة موثقة في `AGENTS.md`: لا تضاف تعليقات داخل الكود، وكل موديول متعدد الملفات تُجمع ملفاته في مجلد باسمه داخل كل طبقة. ملفات Laravel ذات المواقع التقليدية مثل migrations تظل في مواضعها.

- `app/Http/Controllers/Auth/`: RegistrationController، SessionController، OtpVerificationController، OtpResendController، ForgotPasswordController، NewPasswordController.
- `app/Http/Requests/Auth/`: Form Requests لكل عملية، مع authorization وvalidation.
- `app/Services/Auth/`: خدمة OTP لمنطق الإصدار والتحقق والاستهلاك المشترك؛ لا ننشئ Service لكل Controller أو لكل عملية بسيطة.
- `app/Enums/`: UserRole وOtpPurpose؛ `app/Http/Middleware/EnsureUserIsAdmin.php` وPolicies للملكية.
- `app/Jobs/` و`app/Mail/`: إرسال البريد عبر worker؛ تشفير payload الحساس وعدم الاحتفاظ بالكود الخام في سجل الوظائف الفاشلة.
- `resources/js/pages/auth/` و`components/` و`layouts/`: صفحات Vue ومكونات مشتركة؛ روابط Wayfinder.
- `tests/Feature/Auth/` و`tests/Feature/Authorization/`: اختبارات تدفقات وصلاحيات وسلوك أمني.

## البيانات والتكامل

إضافة migrations جديدة؛ لا نفترض إمكانية تعديل migrations قد تكون مطبقة.

`users`: إضافة role بقيمة user افتراضيًا وcast إلى PHP Enum؛ email unique مطبّع؛ email_verified_at هو مصدر حقيقة التفعيل.

Seeder الأدمن المنفصل يقرأ ADMIN_NAME وADMIN_EMAIL وADMIN_PASSWORD من إعدادات البيئة، ويتطلب كلمة مرور لا تقل عن 12 حرفًا، ولا يغير حسابًا موجودًا بنفس البريد. لا يُشغّل تلقائيًا من DatabaseSeeder.

أضيف middleware يتحقق من دور admin وتفعيل البريد ويرفض غير المصرح لهم؛ ربطه باللوحة وبطلبات Livewire لم يُنجز بعد حتى تثبيت Filament واختبار التكامل.

`otp_codes`: كل صف تحدٍّ واحد. id مفتاح أساسي، email مطبّع، code hash، purpose enum، expires_at، attempts افتراضي صفر، consumed_at nullable، timestamps. فهرس على email/purpose/created_at وعلى expires_at. email هنا عنوان التحدي المقصود وليس نسخة من اسم عرض؛ يظل تغيير بريد الحساب خارج النطاق حتى تعريف سياسة إبطال الأكواد. لا unique على email وحده لأن هناك أغراضًا وسجل تحديات متعددة.

لا يكفي hash لمنع التخمين بسبب قصر الكود: يلزم rate limit وحد المحاولات. إصدار كود جديد والتحقق منه يتطلبان قفلًا/transaction يضمن تحديًا فعالًا واحدًا لكل email/purpose حتى عند التزامن؛ تفاصيل القفل تثبت عند التنفيذ. تنظيف السجلات المنتهية بمهمة مجدولة.

تصريح reset في session يتضمن user ID ووقت انتهاء وnonce؛ الاستهلاك الذري وفحص عدم إعادة استخدام تصريح قديم مطلوبان حتى عبر جلستين. لا تستخدم جدول password_reset_tokens الحالي بالتوازي كمسار reset بديل دون قرار موثق.

جلسات database تسمح بإلغاء جلسات المستخدم الأخرى؛ تحديد session/cache/queue drivers واختبارها قبل Auth. Queue يبدأ الإرسال بعد commit مع صلاحية وفحص نسخة التحدي عند التنفيذ.

## نموذج المتجر قبل مراحله

تصنيفات ومنتجات وعلاقاتها، product variants للمقاس/اللون والمخزون، جداول مستقلة للسلة وعناصرها والمفضلة. تفرد عناصر السلة والمفضلة بالمستخدم والمنتج/variant. توثيق المفاتيح والفهارس وFK وقواعد الحذف قبل migrations.

الطلبات وعناصرها تحفظ snapshot للاسم وSKU والسعر والعنوان وقت الشراء، مع علاقة مصدر اختيارية تحافظ على التاريخ عند حذف المنتج. المبالغ بوحدات العملة الصغرى، دون float. بيانات مرجعية قابلة للإدارة مثل المدن والتصنيفات في جداول مستقلة، والحالات المحدودة Enums. مخزون ودفع transactional مع idempotency.

التطوير عبر Herd؛ النسخة المبنية عبر npm run build. Worker مستقل للبريد وscheduler للتنظيف. مفاتيح البريد والدفع داخل env فقط.
