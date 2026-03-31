# Workflow شرح كامل للموقع (Perfection Indoor Mapping)

هذا الملف يشرح كيف يعمل النظام الحالي من البداية للنهاية بعد التنفيذ.

## 1) نظرة عامة سريعة

المشروع عبارة عن نظام خرائط تفاعلية للفعاليات الداخلية:

- Backend: Laravel 10 (PHP 8.2)
- Frontend: Next.js
- Admin: إنشاء الخرائط وإدارة المناطق (Zones)
- Visitor: مشاهدة الخريطة المنشورة والتفاعل مع المناطق

المسارات الأساسية في الواجهة:

- `/` الصفحة الرئيسية
- `/admin/login` تسجيل دخول الأدمن
- `/admin/maps` إدارة الخرائط
- `/admin/maps/[id]/edit` محرر المناطق بالخريطة
- `/map/[slug]` الصفحة العامة للزوار

---

## 2) Workflow الأدمن (Admin Flow)

### A) تسجيل الدخول

1. الأدمن يفتح `/admin/login`
2. الواجهة تستدعي:
   - `GET /sanctum/csrf-cookie`
   - `POST /api/login`
3. إذا البيانات صحيحة:
   - يتم إنشاء جلسة session
   - ينتقل الأدمن إلى `/admin/maps`

### B) إدارة الخرائط

داخل `/admin/maps` يمكن للأدمن:

1. إنشاء خريطة جديدة
   - رفع صورة + إدخال عنوان
   - API: `POST /api/admin/maps`
   - الباكند:
     - يتحقق من الصورة (نوع/حجم)
     - يستخرج `image_width` و `image_height`
     - يخزن الصورة في `storage/app/public/maps`
     - يولد `slug` فريد

2. عرض كل الخرائط
   - API: `GET /api/admin/maps`

3. تعديل عنوان الخريطة
   - API: `PATCH /api/admin/maps/{id}`

4. حذف الخريطة
   - API: `DELETE /api/admin/maps/{id}`

5. نشر/إلغاء نشر الخريطة
   - API: `POST /api/admin/maps/{id}/publish`
   - عندما `is_published=true` تصبح الخريطة متاحة للعامة عبر `slug`

### C) إدارة المناطق (Zones) داخل محرر الخريطة

داخل `/admin/maps/{id}/edit`:

1. تحميل بيانات الخريطة والمناطق
   - `GET /api/admin/maps/{id}`
   - `GET /api/admin/maps/{id}/zones`

2. رسم Zone جديدة
   - النقر على الخريطة يضيف نقاط polygon
   - يلزم 3 نقاط على الأقل
   - API: `POST /api/admin/maps/{id}/zones`

3. تعديل Zone موجودة
   - اختيار Zone من القائمة أو بالنقر عليها
   - تعديل: `name`, `type`, `description`
   - API: `PATCH /api/admin/zones/{zoneId}`

4. حذف Zone
   - API: `DELETE /api/admin/zones/{zoneId}`

ملاحظات مهمة:

- إحداثيات `polygon_json` محفوظة normalized بين `0` و `1`
- كل استدعاءات الأدمن محمية بـ `auth:sanctum`
- يوجد تحقق ownership لمنع الوصول لبيانات مستخدم آخر

---

## 3) Workflow الزائر (Public Flow)

### A) فتح الخريطة العامة

1. الزائر يفتح الرابط: `/map/{slug}`
2. الواجهة تستدعي:
   - `GET /api/public/maps/{slug}`
   - `GET /api/public/maps/{slug}/zones`
3. الباكند يعيد البيانات فقط إذا الخريطة `is_published=true`
   - إذا غير منشورة -> `404`

### B) التفاعل مع المناطق

1. الـ zones تظهر كـ overlays فوق صورة الخريطة
2. عند النقر على أي zone:
   - يتم تحديدها بصريًا
   - تظهر تفاصيلها (الاسم/النوع/الوصف)

### C) البحث (Optional - تم تنفيذه)

1. المستخدم يكتب في search box
2. API: `GET /api/public/maps/{slug}/search?q=...`
3. البحث LIKE على `name` و `type`
4. النتائج تظهر في قائمة ويمكن اختيار أي نتيجة لتحديد zone على الخريطة

---

## 4) دورة البيانات (Data Lifecycle)

1. Admin ينشئ Map -> تتخزن في جدول `maps`
2. Admin يضيف Zones -> تتخزن في جدول `zones` مرتبطة بـ `map_id`
3. Admin يعمل Publish -> `is_published=true`
4. Visitor يقرأ الخريطة والمناطق عبر public endpoints

الجداول الأساسية:

- `users`
- `maps`
- `zones`

---

## 5) الحماية والتحقق

- Auth للأدمن عبر Sanctum + session cookies
- Ownership checks في Admin endpoints
- Validation على كل عمليات الإدخال
- Validation خاص لـ polygon:
  - array
  - min 3 points
  - كل نقطة تحتوي x,y ضمن 0..1

---

## 6) هوية الواجهة المطبقة

- الاسم: Perfection / بيرفيكشن
- الخط: Tajawal
- الألوان:
  - Primary: `#4d9b97`, `#4596cf`
  - Secondary: `#31719d`, `#317c77`, `#e7c539`
- الأصول:
  - `public/logo.png`
  - `public/icon.png`

---

## 7) ملخص جاهزية النظام

النظام الحالي يدعم فعليًا:

- تسجيل دخول الأدمن
- إنشاء الخرائط ورفع الصور
- تحرير/حذف/نشر الخرائط
- رسم Zones وتعديلها وحذفها
- عرض خريطة عامة عبر slug
- التفاعل مع zones من الزائر
- البحث البسيط عن المناطق

وبالتالي الـ MVP يعمل End-to-End.
