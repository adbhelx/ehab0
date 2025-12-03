<?php
/**
 * نظام إدارة الصلاحيات (RBAC)
 * Permissions Management System
 */

require_once __DIR__ . '/../config.php';

class PermissionManager {
    
    // تعريف الصلاحيات لكل دور
    private static $permissions = [
        'admin' => [
            // إدارة المستخدمين
            'view_all_users',
            'edit_user',
            'delete_user',
            'ban_user',
            'activate_user',
            'add_admin',
            
            // إدارة أصحاب العمل
            'approve_employer',
            'reject_employer',
            'view_pending_employers',
            
            // إدارة الوظائف
            'view_all_jobs',
            'approve_job',
            'reject_job',
            'delete_any_job',
            'edit_any_job',
            'feature_job',
            
            // إدارة البلاغات
            'view_reports',
            'resolve_report',
            'reject_report',
            
            // إدارة المحتوى
            'delete_review',
            'edit_review',
            
            // إدارة النظام
            'view_logs',
            'view_statistics',
            'manage_settings',
            'send_notifications',
            
            // إدارة الطلبات
            'view_all_applications',
            'manage_applications',
            
            // إدارة الدورات
            'add_course',
            'edit_course',
            'delete_course',
        ],
        
        'employer' => [
            // إدارة الوظائف الخاصة
            'create_job',
            'edit_own_job',
            'delete_own_job',
            'view_own_jobs',
            'toggle_job_status',
            
            // إدارة المتقدمين
            'view_applicants',
            'review_application',
            'accept_application',
            'reject_application',
            'shortlist_application',
            'schedule_interview',
            'download_cv',
            
            // إدارة الشركة
            'edit_company_profile',
            'upload_company_logo',
            'view_company_stats',
            
            // الاشتراكات
            'manage_subscription',
            'view_subscription',
            
            // المراسلات
            'send_message_to_applicant',
            'reply_to_message',
        ],
        
        'job_seeker' => [
            // الملف الشخصي
            'edit_own_profile',
            'upload_cv',
            'add_skill',
            'add_experience',
            'add_education',
            'add_certificate',
            
            // التقديم على الوظائف
            'apply_to_job',
            'cancel_application',
            'view_own_applications',
            'view_application_status',
            
            // الوظائف
            'search_jobs',
            'view_job_details',
            'save_job',
            'unsave_job',
            'view_saved_jobs',
            
            // الدورات
            'enroll_course',
            'view_courses',
            'view_own_certificates',
            
            // المراسلات
            'send_message',
            'reply_to_message',
            'view_messages',
            
            // التنبيهات
            'manage_notifications',
        ],
    ];
    
    /**
     * التحقق من صلاحية المستخدم
     */
    public static function can($userType, $permission) {
        if (!isset(self::$permissions[$userType])) {
            return false;
        }
        
        return in_array($permission, self::$permissions[$userType]);
    }
    
    /**
     * التحقق من أن المستخدم مسجل دخول
     */
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
    }
    
    /**
     * التحقق من أن المستخدم أدمن
     */
    public static function isAdmin() {
        return self::isLoggedIn() && $_SESSION['user_type'] === 'admin';
    }
    
    /**
     * التحقق من أن المستخدم صاحب عمل
     */
    public static function isEmployer() {
        return self::isLoggedIn() && $_SESSION['user_type'] === 'employer';
    }
    
    /**
     * التحقق من أن المستخدم باحث عن عمل
     */
    public static function isJobSeeker() {
        return self::isLoggedIn() && $_SESSION['user_type'] === 'job_seeker';
    }
    
    /**
     * التحقق من صلاحية المستخدم الحالي
     */
    public static function checkPermission($permission) {
        if (!self::isLoggedIn()) {
            return false;
        }
        
        return self::can($_SESSION['user_type'], $permission);
    }
    
    /**
     * طلب صلاحية (يوقف التنفيذ إذا لم تتوفر)
     */
    public static function requirePermission($permission) {
        if (!self::checkPermission($permission)) {
            Response::error('ليس لديك صلاحية للقيام بهذا الإجراء', null, 403);
        }
    }
    
    /**
     * طلب تسجيل دخول
     */
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            Response::error('يجب تسجيل الدخول أولاً', null, 401);
        }
    }
    
    /**
     * طلب صلاحيات أدمن
     */
    public static function requireAdmin() {
        self::requireLogin();
        if (!self::isAdmin()) {
            Response::error('هذه الصفحة مخصصة للمديرين فقط', null, 403);
        }
    }
    
    /**
     * طلب صلاحيات صاحب عمل
     */
    public static function requireEmployer() {
        self::requireLogin();
        if (!self::isEmployer()) {
            Response::error('هذه الصفحة مخصصة لأصحاب العمل فقط', null, 403);
        }
    }
    
    /**
     * طلب صلاحيات باحث عن عمل
     */
    public static function requireJobSeeker() {
        self::requireLogin();
        if (!self::isJobSeeker()) {
            Response::error('هذه الصفحة مخصصة للباحثين عن عمل فقط', null, 403);
        }
    }
    
    /**
     * الحصول على معرف المستخدم الحالي
     */
    public static function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * الحصول على نوع المستخدم الحالي
     */
    public static function getCurrentUserType() {
        return $_SESSION['user_type'] ?? null;
    }
    
    /**
     * تسجيل نشاط الأدمن
     */
    public static function logAdminAction($actionType, $description, $affectedUserId = null, $affectedResourceType = null, $affectedResourceId = null) {
        if (!self::isAdmin()) {
            return false;
        }
        
        $db = Database::getInstance();
        $adminId = self::getCurrentUserId();
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        $stmt = $db->prepare("
            INSERT INTO admin_logs (admin_id, action_type, action_description, affected_user_id, 
                                   affected_resource_type, affected_resource_id, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param('issisiss', $adminId, $actionType, $description, $affectedUserId, 
                         $affectedResourceType, $affectedResourceId, $ipAddress, $userAgent);
        
        return $stmt->execute();
    }
    
    /**
     * التحقق من حالة المستخدم
     */
    public static function checkUserStatus($userId) {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT status, is_banned FROM users WHERE id = ?");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return ['exists' => false];
        }
        
        $user = $result->fetch_assoc();
        return [
            'exists' => true,
            'status' => $user['status'],
            'is_banned' => (bool)$user['is_banned'],
            'is_active' => $user['status'] === 'active' && !$user['is_banned']
        ];
    }
    
    /**
     * التحقق من حالة تفعيل صاحب العمل
     */
    public static function checkEmployerVerification($userId) {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT e.verification_status 
            FROM employers e 
            JOIN users u ON e.user_id = u.id 
            WHERE u.id = ?
        ");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return ['is_employer' => false];
        }
        
        $employer = $result->fetch_assoc();
        return [
            'is_employer' => true,
            'verification_status' => $employer['verification_status'],
            'is_verified' => $employer['verification_status'] === 'verified'
        ];
    }
    
    /**
     * الحصول على جميع صلاحيات دور معين
     */
    public static function getPermissions($userType) {
        return self::$permissions[$userType] ?? [];
    }
}

/**
 * دالة مساعدة للتحقق من الصلاحية
 */
function can($permission) {
    return PermissionManager::checkPermission($permission);
}

/**
 * دالة مساعدة للتحقق من الأدمن
 */
function isAdmin() {
    return PermissionManager::isAdmin();
}

/**
 * دالة مساعدة للتحقق من صاحب العمل
 */
function isEmployer() {
    return PermissionManager::isEmployer();
}

/**
 * دالة مساعدة للتحقق من الباحث عن عمل
 */
function isJobSeeker() {
    return PermissionManager::isJobSeeker();
}

?>
