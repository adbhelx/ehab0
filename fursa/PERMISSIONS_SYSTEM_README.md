# نظام الصلاحيات الكامل - منصة فرصة
## Permissions System - Fursa Platform

## 📋 ما تم إنجازه

### ✅ 1. نظام الصلاحيات (RBAC)
- ✅ ملف `/php/includes/permissions.php` - نظام صلاحيات كامل لجميع الأدوار
- ✅ صلاحيات المدير (Admin): إدارة كاملة للنظام
- ✅ صلاحيات صاحب العمل (Employer): إدارة الوظائف والمتقدمين
- ✅ صلاحيات الباحث عن عمل (Job Seeker): التقديم والملف الشخصي

### ✅ 2. قاعدة البيانات
- ✅ جدول `reports` للبلاغات
- ✅ حقول الحظر في جدول `users` (is_banned, ban_reason, etc.)
- ✅ حقول الموافقة في جدول `jobs` (approval_status, approved_by, etc.)
- ✅ View لإحصائيات الأدمن `admin_dashboard_stats`
- ✅ حساب أدمن افتراضي

### ✅ 3. Admin API
ملف `/php/api/admin.php` يحتوي على:
- ✅ `dashboard_stats` - الحصول على إحصائيات لوحة التحكم
- ✅ `get_users` - جلب جميع المستخدمين مع فلترة وبحث
- ✅ `pending_employers` - جلب أصحاب العمل المعلقين
- ✅ `approve_employer` - الموافقة على صاحب عمل
- ✅ `reject_employer` - رفض صاحب عمل
- ✅ `ban_user` - حظر مستخدم
- ✅ `unban_user` - إلغاء حظر مستخدم
- ✅ `delete_user` - حذف مستخدم
- ✅ `update_user` - تحديث بيانات مستخدم
- ✅ `get_all_jobs` - جلب جميع الوظائف
- ✅ `get_reports` - جلب البلاغات
- ✅ `get_logs` - جلب سجلات النظام
- ✅ `create_admin` - إنشاء مدير جديد

### ✅ 4. نظام التسجيل المحدث
- ✅ تسجيل الباحث عن عمل يتم تفعيله تلقائياً بعد التحقق من البريد
- ✅ تسجيل صاحب العمل يوضع في حالة `pending` وينتظر موافقة الأدمن
- ✅ رسائل واضحة للمستخدمين حول حالة حساباتهم

### ✅ 5. لوحة تحكم الأدمن
ملف `/pages/dashboard/admin/index.php` يحتوي على:
- ✅ لوحة رئيسية مع إحصائيات شاملة
- ✅ قائمة جانبية بجميع الصلاحيات
- ✅ إجراءات سريعة
- ✅ تصميم احترافي responsive

### ✅ 6. سكريبت الإعداد
ملف `/setup_permissions.php` - يعمل عبر المتصفح:
- ✅ إنشاء جدول البلاغات
- ✅ إضافة حقول الحظر
- ✅ إضافة نظام الموافقة على الوظائف
- ✅ إنشاء حساب الأدمن
- ✅ إنشاء Views

---

## 🚀 الخطوات لتشغيل النظام

### الخطوة 1: تشغيل سكريبت الإعداد
افتح المتصفح واذهب إلى:
```
http://your-domain/fursa/setup_permissions.php
```
اضغط على زر "تشغيل الإعداد"

### الخطوة 2: تسجيل دخول المدير
**بيانات الدخول الافتراضية:**
- البريد الإلكتروني: `admin@fursa.ye`
- كلمة المرور: `Admin@123`

```
http://your-domain/fursa/pages/auth/login.php
```

### الخطوة 3: الوصول إلى لوحة تحكم الأدمن
```
http://your-domain/fursa/pages/dashboard/admin/index.php
```

### الخطوة 4: احذف ملف الإعداد (مهم للأمان!)
```bash
rm /app/fursa/setup_permissions.php
```

---

## 📝 الملفات التي تحتاج إلى إنشاء (اختياري - للميزات الإضافية)

### صفحات لوحة تحكم الأدمن (يمكن إنشاؤها لاحقاً):

#### 1. إدارة المستخدمين `/pages/dashboard/admin/users.php`
```php
<?php
// عرض جميع المستخدمين مع:
// - بحث وفلترة
// - تعديل/حذف/حظر
// - تصدير البيانات
?>
```

#### 2. إدارة أصحاب العمل `/pages/dashboard/admin/employers.php`
```php
<?php
// عرض أصحاب العمل المعلقين:
// - الموافقة على الحسابات
// - رفض مع سبب
// - عرض تفاصيل الشركة
?>
```

#### 3. إدارة الوظائف `/pages/dashboard/admin/jobs.php`
```php
<?php
// عرض جميع الوظائف:
// - الموافقة/رفض
// - تحرير/حذف
// - تمييز وظيفة
?>
```

#### 4. البلاغات `/pages/dashboard/admin/reports.php`
```php
<?php
// إدارة البلاغات:
// - عرض البلاغات المعلقة
// - اتخاذ إجراءات
// - حل/رفض البلاغ
?>
```

#### 5. إنشاء مديرين `/pages/dashboard/admin/admins.php`
```php
<?php
// إضافة مديرين جدد:
// - نموذج إضافة مدير
// - عرض المديرين الحاليين
// - إدارة الصلاحيات
?>
```

#### 6. السجلات `/pages/dashboard/admin/logs.php`
```php
<?php
// عرض سجلات النظام:
// - كل نشاطات الأدمن
// - فلترة حسب التاريخ والنوع
// - تصدير السجلات
?>
```

---

## 🔐 الصلاحيات المطبقة

### صلاحيات المدير (Admin):
```php
✅ view_all_users         - عرض جميع المستخدمين
✅ edit_user              - تعديل مستخدم
✅ delete_user            - حذف مستخدم
✅ ban_user               - حظر مستخدم
✅ activate_user          - تفعيل مستخدم
✅ add_admin              - إضافة مدير
✅ approve_employer       - الموافقة على صاحب عمل
✅ reject_employer        - رفض صاحب عمل
✅ view_pending_employers - عرض أصحاب العمل المعلقين
✅ view_all_jobs          - عرض جميع الوظائف
✅ approve_job            - الموافقة على وظيفة
✅ reject_job             - رفض وظيفة
✅ delete_any_job         - حذف أي وظيفة
✅ edit_any_job           - تعديل أي وظيفة
✅ feature_job            - تمييز وظيفة
✅ view_reports           - عرض البلاغات
✅ resolve_report         - حل بلاغ
✅ reject_report          - رفض بلاغ
✅ delete_review          - حذف تقييم
✅ edit_review            - تعديل تقييم
✅ view_logs              - عرض السجلات
✅ view_statistics        - عرض الإحصائيات
✅ manage_settings        - إدارة الإعدادات
✅ send_notifications     - إرسال إشعارات
✅ view_all_applications  - عرض جميع الطلبات
✅ manage_applications    - إدارة الطلبات
✅ add_course             - إضافة دورة
✅ edit_course            - تعديل دورة
✅ delete_course          - حذف دورة
```

### صلاحيات صاحب العمل (Employer):
```php
✅ create_job             - إنشاء وظيفة
✅ edit_own_job           - تعديل وظيفة خاصة
✅ delete_own_job         - حذف وظيفة خاصة
✅ view_own_jobs          - عرض وظائف خاصة
✅ toggle_job_status      - تفعيل/تعطيل وظيفة
✅ view_applicants        - عرض المتقدمين
✅ review_application     - مراجعة طلب
✅ accept_application     - قبول طلب
✅ reject_application     - رفض طلب
✅ shortlist_application  - وضع طلب في القائمة المختصرة
✅ schedule_interview     - جدولة مقابلة
✅ download_cv            - تحميل السيرة الذاتية
✅ edit_company_profile   - تعديل ملف الشركة
✅ upload_company_logo    - رفع شعار الشركة
✅ view_company_stats     - عرض إحصائيات الشركة
✅ manage_subscription    - إدارة الاشتراك
✅ view_subscription      - عرض الاشتراك
✅ send_message_to_applicant - إرسال رسالة للمتقدم
✅ reply_to_message       - الرد على رسالة
```

### صلاحيات الباحث عن عمل (Job Seeker):
```php
✅ edit_own_profile       - تعديل الملف الشخصي
✅ upload_cv              - رفع السيرة الذاتية
✅ add_skill              - إضافة مهارة
✅ add_experience         - إضافة خبرة
✅ add_education          - إضافة مؤهل
✅ add_certificate        - إضافة شهادة
✅ apply_to_job           - التقديم على وظيفة
✅ cancel_application     - إلغاء طلب
✅ view_own_applications  - عرض طلبات خاصة
✅ view_application_status - عرض حالة الطلب
✅ search_jobs            - البحث عن وظائف
✅ view_job_details       - عرض تفاصيل وظيفة
✅ save_job               - حفظ وظيفة
✅ unsave_job             - إلغاء حفظ وظيفة
✅ view_saved_jobs        - عرض الوظائف المحفوظة
✅ enroll_course          - التسجيل في دورة
✅ view_courses           - عرض الدورات
✅ view_own_certificates  - عرض شهادات خاصة
✅ send_message           - إرسال رسالة
✅ reply_to_message       - الرد على رسالة
✅ view_messages          - عرض الرسائل
✅ manage_notifications   - إدارة الإشعارات
```

---

## 💻 استخدام نظام الصلاحيات في الكود

### التحقق من الصلاحيات في PHP:

```php
// التحقق من تسجيل الدخول
PermissionManager::requireLogin();

// التحقق من صلاحيات الأدمن
PermissionManager::requireAdmin();

// التحقق من صلاحية محددة
if (PermissionManager::checkPermission('approve_employer')) {
    // السماح بالموافقة على صاحب عمل
}

// التحقق باستخدام الدوال المساعدة
if (can('delete_user')) {
    // السماح بحذف المستخدم
}

if (isAdmin()) {
    // إجراءات خاصة بالأدمن
}

// تسجيل نشاط الأدمن
PermissionManager::logAdminAction(
    'approve_employer',
    'تمت الموافقة على صاحب عمل',
    $userId
);
```

---

## 🔄 تدفق عمل الموافقات

### 1. تسجيل الباحث عن عمل:
```
التسجيل → التحقق من البريد → تفعيل تلقائي ✅
```

### 2. تسجيل صاحب العمل:
```
التسجيل → حالة pending ⏳ → مراجعة الأدمن → الموافقة/الرفض ✅/❌
```

### 3. نشر وظيفة (إذا تم تفعيل الموافقات):
```
نشر الوظيفة → approval_status = pending → مراجعة الأدمن → الموافقة/الرفض
```

---

## 📊 API Endpoints

### Admin API - `/php/api/admin.php`

| Endpoint | Method | الوصف |
|----------|--------|-------|
| `?action=dashboard_stats` | GET | إحصائيات لوحة التحكم |
| `?action=get_users` | GET | جلب المستخدمين |
| `?action=pending_employers` | GET | أصحاب العمل المعلقين |
| `?action=approve_employer` | POST | الموافقة على صاحب عمل |
| `?action=reject_employer` | POST | رفض صاحب عمل |
| `?action=ban_user` | POST | حظر مستخدم |
| `?action=unban_user` | POST | إلغاء حظر |
| `?action=delete_user` | DELETE/POST | حذف مستخدم |
| `?action=update_user` | PUT/POST | تحديث مستخدم |
| `?action=get_all_jobs` | GET | جلب الوظائف |
| `?action=get_reports` | GET | جلب البلاغات |
| `?action=get_logs` | GET | جلب السجلات |
| `?action=create_admin` | POST | إنشاء مدير |

---

## 🛡️ الأمان

### تم تطبيق:
✅ التحقق من الصلاحيات على مستوى API
✅ التحقق من الصلاحيات على مستوى الصفحات
✅ تسجيل جميع نشاطات الأدمن
✅ حماية من CSRF
✅ تشفير كلمات المرور (bcrypt)
✅ prepared statements لمنع SQL injection
✅ تعقيم المدخلات

---

## 📱 الخطوات التالية (اختياري)

1. **إنشاء صفحات لوحة التحكم الإضافية:**
   - users.php, employers.php, jobs.php, reports.php, admins.php, logs.php

2. **إنشاء API البلاغات:**
   - `/php/api/reports.php`

3. **تحديث لوحات تحكم أصحاب العمل والباحثين:**
   - إضافة الميزات الجديدة
   - تحسين واجهة المستخدم

4. **نظام الإشعارات:**
   - إشعار الأدمن عند تسجيل صاحب عمل جديد
   - إشعار صاحب العمل عند الموافقة/الرفض

5. **نظام البلاغات:**
   - واجهة للإبلاغ عن وظائف/مستخدمين
   - لوحة إدارة البلاغات للأدمن

---

## 🐛 استكشاف الأخطاء

### مشكلة: لا يمكن الوصول إلى لوحة الأدمن
**الحل:** تأكد من تشغيل setup_permissions.php أولاً

### مشكلة: خطأ في تسجيل الدخول
**الحل:** تأكد من البيانات:
- البريد: admin@fursa.ye
- كلمة المرور: Admin@123

### مشكلة: Forbidden 403
**الحل:** تأكد من أن المستخدم لديه الصلاحيات المطلوبة

### مشكلة: قاعدة البيانات
**الحل:** تأكد من تشغيل setup_permissions.php لإنشاء الجداول

---

## 📞 الدعم

لأي أسئلة أو مشاكل، راجع:
1. سجلات الأخطاء: `/php/../logs/error.log`
2. سجلات الأدمن: جدول `admin_logs`
3. حالة الخدمات: تحقق من قاعدة البيانات والخادم

---

## 🎉 تم بنجاح!

الآن لديك نظام صلاحيات كامل يشمل:
- ✅ 3 مستويات من الصلاحيات (Admin, Employer, Job Seeker)
- ✅ نظام موافقات متكامل
- ✅ لوحة تحكم أدمن احترافية
- ✅ API شامل لإدارة النظام
- ✅ تسجيل جميع الأنشطة
- ✅ أمان متقدم

**جرب النظام الآن!** 🚀
