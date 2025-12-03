<?php
/**
 * سكريبت الإعداد - تشغيل عبر المتصفح
 * Setup Script - Run via Browser
 * 
 * الوصول: http://your-domain/fursa/setup_permissions.php
 */

require_once 'php/config.php';

// للأمان - احذف هذا الملف بعد التشغيل
$setupComplete = false;

if (isset($_GET['run']) && $_GET['run'] === 'migrations') {
    $db = Database::getInstance()->getConnection();
    $errors = [];
    $success = [];
    
    // إنشاء جدول reports
    try {
        $sql = "CREATE TABLE IF NOT EXISTS reports (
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
        )";
        
        if ($db->query($sql)) {
            $success[] = "✅ تم إنشاء جدول reports";
        }
    } catch (Exception $e) {
        $errors[] = "جدول reports: " . $e->getMessage();
    }
    
    // إضافة حقول للمستخدمين
    try {
        $fields = [
            "ALTER TABLE users ADD COLUMN IF NOT EXISTS is_banned BOOLEAN DEFAULT FALSE" => "is_banned",
            "ALTER TABLE users ADD COLUMN IF NOT EXISTS ban_reason TEXT" => "ban_reason",
            "ALTER TABLE users ADD COLUMN IF NOT EXISTS banned_at DATETIME" => "banned_at",
            "ALTER TABLE users ADD COLUMN IF NOT EXISTS banned_by INT" => "banned_by",
        ];
        
        foreach ($fields as $sql => $field) {
            if ($db->query($sql)) {
                $success[] = "✅ تمت إضافة حقل $field";
            }
        }
        
        // إضافة index
        $db->query("ALTER TABLE users ADD INDEX IF NOT EXISTS idx_is_banned (is_banned)");
    } catch (Exception $e) {
        // قد يكون الحقل موجوداً
    }
    
    // إضافة حقول للوظائف
    try {
        $db->query("ALTER TABLE jobs ADD COLUMN IF NOT EXISTS approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved'");
        $db->query("ALTER TABLE jobs ADD COLUMN IF NOT EXISTS approved_by INT");
        $db->query("ALTER TABLE jobs ADD COLUMN IF NOT EXISTS approved_at DATETIME");
        $db->query("ALTER TABLE jobs ADD COLUMN IF NOT EXISTS rejection_reason TEXT");
        $db->query("ALTER TABLE jobs ADD INDEX IF NOT EXISTS idx_approval_status (approval_status)");
        $success[] = "✅ تمت إضافة حقول الموافقة للوظائف";
    } catch (Exception $e) {
        // قد تكون الحقول موجودة
    }
    
    // إنشاء حساب أدمن
    try {
        $stmt = $db->prepare("SELECT id FROM users WHERE email = 'admin@fursa.ye'");
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            // كلمة المرور: Admin@123
            $password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
            
            $stmt = $db->prepare("
                INSERT INTO users (username, email, password, phone, full_name, user_type, status, email_verified, phone_verified)
                VALUES ('admin', 'admin@fursa.ye', ?, '777000000', 'مدير النظام الرئيسي', 'admin', 'active', TRUE, TRUE)
            ");
            $stmt->bind_param('s', $password);
            
            if ($stmt->execute()) {
                $success[] = "✅ تم إنشاء حساب الأدمن";
                $success[] = "📧 البريد: admin@fursa.ye";
                $success[] = "🔑 كلمة المرور: Admin@123";
            }
        } else {
            $success[] = "ℹ️ حساب الأدمن موجود بالفعل";
        }
    } catch (Exception $e) {
        $errors[] = "حساب الأدمن: " . $e->getMessage();
    }
    
    // إنشاء Views
    try {
        $db->query("DROP VIEW IF EXISTS admin_dashboard_stats");
        $sql = "CREATE VIEW admin_dashboard_stats AS
        SELECT 
            (SELECT COUNT(*) FROM users WHERE status = 'active') as active_users,
            (SELECT COUNT(*) FROM users WHERE user_type = 'job_seeker') as total_job_seekers,
            (SELECT COUNT(*) FROM users WHERE user_type = 'employer') as total_employers,
            (SELECT COUNT(*) FROM employers WHERE verification_status = 'pending') as pending_employers,
            (SELECT COUNT(*) FROM jobs WHERE status = 'active') as active_jobs,
            (SELECT COUNT(*) FROM job_applications) as total_applications,
            (SELECT COUNT(*) FROM reports WHERE status = 'pending') as pending_reports,
            (SELECT COUNT(*) FROM users WHERE is_banned = TRUE) as banned_users";
        
        if ($db->query($sql)) {
            $success[] = "✅ تم إنشاء admin_dashboard_stats view";
        }
    } catch (Exception $e) {
        $errors[] = "Views: " . $e->getMessage();
    }
    
    $setupComplete = true;
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعداد نظام الصلاحيات - فرصة</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 20px;
            padding: 50px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        h1 {
            color: #1e40af;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .emoji {
            font-size: 3rem;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .description {
            color: #666;
            margin-bottom: 30px;
            line-height: 1.6;
            text-align: center;
        }
        
        .btn {
            display: block;
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .results {
            margin-top: 30px;
            padding: 20px;
            background: #f0fdf4;
            border-radius: 10px;
            border-right: 4px solid #10b981;
        }
        
        .results.error {
            background: #fef2f2;
            border-right-color: #ef4444;
        }
        
        .result-item {
            padding: 8px 0;
            font-size: 0.95rem;
        }
        
        .success-icon {
            color: #10b981;
            margin-left: 5px;
        }
        
        .error-icon {
            color: #ef4444;
            margin-left: 5px;
        }
        
        .warning {
            background: #fef3c7;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            color: #92400e;
            font-size: 0.9rem;
        }
        
        .admin-credentials {
            background: #dbeafe;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        
        .admin-credentials h3 {
            color: #1e40af;
            margin-bottom: 15px;
        }
        
        .credential {
            padding: 10px;
            background: white;
            border-radius: 5px;
            margin-bottom: 10px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="emoji">🔧</div>
        <h1>إعداد نظام الصلاحيات</h1>
        
        <?php if (!$setupComplete): ?>
            <p class="description">
                هذا السكريبت سيقوم بإعداد قاعدة البيانات وإنشاء نظام الصلاحيات الكامل:
            </p>
            <ul style="text-align: right; padding: 0 20px; margin-bottom: 30px; color: #666;">
                <li>إنشاء جدول البلاغات</li>
                <li>إضافة حقول الحظر للمستخدمين</li>
                <li>إضافة نظام الموافقة على الوظائف</li>
                <li>إنشاء حساب المدير الرئيسي</li>
                <li>إنشاء Views للإحصائيات</li>
            </ul>
            
            <a href="?run=migrations" class="btn">▶️ تشغيل الإعداد</a>
            
            <div class="warning">
                ⚠️ <strong>تحذير:</strong> احذف هذا الملف بعد الانتهاء من الإعداد لأسباب أمنية!
            </div>
        <?php else: ?>
            <div class="emoji">✅</div>
            <h2 style="text-align: center; color: #10b981; margin-bottom: 20px;">تم الإعداد بنجاح!</h2>
            
            <?php if (!empty($success)): ?>
                <div class="results">
                    <h3 style="color: #10b981; margin-bottom: 15px;">✨ العمليات الناجحة:</h3>
                    <?php foreach ($success as $msg): ?>
                        <div class="result-item"><?php echo $msg; ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="results error">
                    <h3 style="color: #ef4444; margin-bottom: 15px;">⚠️ الأخطاء:</h3>
                    <?php foreach ($errors as $error): ?>
                        <div class="result-item"><?php echo $error; ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <div class="admin-credentials">
                <h3>🔐 بيانات دخول المدير</h3>
                <div class="credential">
                    <strong>البريد الإلكتروني:</strong> admin@fursa.ye
                </div>
                <div class="credential">
                    <strong>كلمة المرور:</strong> Admin@123
                </div>
            </div>
            
            <div style="margin-top: 30px; display: grid; gap: 10px;">
                <a href="pages/auth/login.php" class="btn">🔑 تسجيل الدخول</a>
                <a href="pages/dashboard/admin/index.php" class="btn" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);">📊 لوحة تحكم الأدمن</a>
            </div>
            
            <div class="warning">
                ⚠️ <strong>مهم جداً:</strong> احذف ملف setup_permissions.php الآن!
            </div>
        <?php endif; ?>
    </div>
</body>
</html>