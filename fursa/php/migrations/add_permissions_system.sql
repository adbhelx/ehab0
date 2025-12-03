-- إضافة نظام الصلاحيات والبلاغات
-- Add Permissions System and Reports

USE helxdb;

-- جدول البلاغات / Reports Table
CREATE TABLE IF NOT EXISTS reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    reporter_id INT NOT NULL,
    reported_type ENUM('user', 'job', 'company', 'review') NOT NULL,
    reported_id INT NOT NULL,
    report_reason ENUM('inappropriate_content', 'fake_job', 'scam', 'harassment', 'other') NOT NULL,
    report_details TEXT,
    status ENUM('pending', 'under_review', 'resolved', 'rejected') DEFAULT 'pending',
    admin_notes TEXT,
    resolved_by INT,
    resolved_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_reported_type (reported_type)
);

-- إضافة حقول جديدة لجدول users إذا لم تكن موجودة
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS is_banned BOOLEAN DEFAULT FALSE,
ADD COLUMN IF NOT EXISTS ban_reason TEXT,
ADD COLUMN IF NOT EXISTS banned_at DATETIME,
ADD COLUMN IF NOT EXISTS banned_by INT,
ADD INDEX IF NOT EXISTS idx_is_banned (is_banned);

-- إضافة حقول جديدة لجدول jobs لنظام الموافقات
ALTER TABLE jobs
ADD COLUMN IF NOT EXISTS approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
ADD COLUMN IF NOT EXISTS approved_by INT,
ADD COLUMN IF NOT EXISTS approved_at DATETIME,
ADD COLUMN IF NOT EXISTS rejection_reason TEXT,
ADD INDEX IF NOT EXISTS idx_approval_status (approval_status);

-- تحديث حقل verification_status في جدول employers
ALTER TABLE employers
MODIFY COLUMN verification_status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending';

-- إنشاء حساب أدمن افتراضي
-- كلمة المرور: Admin@123
-- Password hash for: Admin@123
INSERT INTO users (username, email, password, phone, full_name, user_type, status, email_verified, phone_verified, created_at, updated_at) 
VALUES (
    'admin',
    'admin@fursa.ye',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    '777000000',
    'مدير النظام الرئيسي',
    'admin',
    'active',
    TRUE,
    TRUE,
    NOW(),
    NOW()
)
ON DUPLICATE KEY UPDATE email=email;

-- إضافة سجل في admin_logs
INSERT INTO admin_logs (admin_id, action_type, action_description, ip_address, created_at)
SELECT id, 'system_setup', 'تم إنشاء حساب المدير الرئيسي تلقائياً', '127.0.0.1', NOW()
FROM users WHERE email = 'admin@fursa.ye' LIMIT 1;

-- إنشاء عرض (View) لإحصائيات الأدمن
DROP VIEW IF EXISTS admin_dashboard_stats;
CREATE VIEW admin_dashboard_stats AS
SELECT 
    (SELECT COUNT(*) FROM users WHERE status = 'active') as active_users,
    (SELECT COUNT(*) FROM users WHERE user_type = 'job_seeker') as total_job_seekers,
    (SELECT COUNT(*) FROM users WHERE user_type = 'employer') as total_employers,
    (SELECT COUNT(*) FROM employers WHERE verification_status = 'pending') as pending_employers,
    (SELECT COUNT(*) FROM jobs WHERE status = 'active') as active_jobs,
    (SELECT COUNT(*) FROM jobs WHERE approval_status = 'pending') as pending_jobs,
    (SELECT COUNT(*) FROM job_applications) as total_applications,
    (SELECT COUNT(*) FROM reports WHERE status = 'pending') as pending_reports,
    (SELECT COUNT(*) FROM users WHERE is_banned = TRUE) as banned_users,
    (SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as new_users_this_week,
    (SELECT COUNT(*) FROM jobs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as new_jobs_this_week;

-- إنشاء عرض لآخر الأنشطة
DROP VIEW IF EXISTS recent_activities_view;
CREATE VIEW recent_activities_view AS
SELECT 
    'user_registered' as activity_type,
    u.id as related_id,
    CONCAT(u.full_name, ' - ', u.user_type) as activity_description,
    u.created_at as activity_time
FROM users u
WHERE u.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
UNION ALL
SELECT 
    'job_posted' as activity_type,
    j.id as related_id,
    CONCAT('وظيفة جديدة: ', j.job_title_ar) as activity_description,
    j.created_at as activity_time
FROM jobs j
WHERE j.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
UNION ALL
SELECT 
    'application_submitted' as activity_type,
    ja.id as related_id,
    'طلب توظيف جديد' as activity_description,
    ja.created_at as activity_time
FROM job_applications ja
WHERE ja.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
ORDER BY activity_time DESC
LIMIT 50;

COMMIT;
