<?php
/**
 * Admin API - إدارة النظام
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/permissions.php';

// التحقق من صلاحيات الأدمن
PermissionManager::requireAdmin();

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
$json_input = file_get_contents('php://input');
$data = json_decode($json_input, true) ?: $_POST;

$db = Database::getInstance();

switch ($action) {
    
    // إحصائيات لوحة التحكم
    case 'dashboard_stats':
        $stats = $db->query("SELECT * FROM admin_dashboard_stats")->fetch_assoc();
        Response::success('تم جلب الإحصائيات', $stats);
        break;
    
    // الحصول على جميع المستخدمين
    case 'get_users':
        $page = intval($_GET['page'] ?? 1);
        $limit = intval($_GET['limit'] ?? 20);
        $userType = $_GET['user_type'] ?? '';
        $status = $_GET['status'] ?? '';
        $search = $_GET['search'] ?? '';
        
        $offset = ($page - 1) * $limit;
        
        $where = [];
        $params = [];
        $types = '';
        
        if (!empty($userType)) {
            $where[] = "u.user_type = ?";
            $params[] = $userType;
            $types .= 's';
        }
        
        if (!empty($status)) {
            $where[] = "u.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($search)) {
            $where[] = "(u.full_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'sss';
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT u.*, 
                       CASE WHEN e.id IS NOT NULL THEN e.company_name ELSE NULL END as company_name,
                       CASE WHEN e.id IS NOT NULL THEN e.verification_status ELSE NULL END as employer_status
                FROM users u
                LEFT JOIN employers e ON u.id = e.user_id
                $whereClause
                ORDER BY u.created_at DESC
                LIMIT ? OFFSET ?";
        
        $stmt = $db->prepare($sql);
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        if (!empty($types)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $users = [];
        
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        
        // إجمالي العدد
        $countSql = "SELECT COUNT(*) as total FROM users u $whereClause";
        $countStmt = $db->prepare($countSql);
        
        if (!empty($types) && count($params) > 2) {
            $countParams = array_slice($params, 0, -2);
            $countTypes = substr($types, 0, -2);
            $countStmt->bind_param($countTypes, ...$countParams);
        }
        
        $countStmt->execute();
        $total = $countStmt->get_result()->fetch_assoc()['total'];
        
        Response::success('تم جلب المستخدمين', [
            'users' => $users,
            'total' => $total,
            'page' => $page,
            'pages' => ceil($total / $limit)
        ]);
        break;
    
    // الحصول على أصحاب العمل المعلقين
    case 'pending_employers':
        $sql = "SELECT u.id, u.username, u.email, u.full_name, u.phone, u.created_at,
                       e.company_name, e.company_description, e.industry, e.company_website,
                       e.verification_status, e.verification_document
                FROM users u
                JOIN employers e ON u.id = e.user_id
                WHERE e.verification_status = 'pending'
                ORDER BY u.created_at DESC";
        
        $result = $db->query($sql);
        $employers = [];
        
        while ($row = $result->fetch_assoc()) {
            $employers[] = $row;
        }
        
        Response::success('تم جلب أصحاب العمل المعلقين', $employers);
        break;
    
    // الموافقة على صاحب عمل
    case 'approve_employer':
        if ($method !== 'POST') Response::error('Method not allowed', null, 405);
        
        $userId = intval($data['user_id'] ?? 0);
        if (!$userId) Response::error('معرف المستخدم مطلوب');
        
        $db->beginTransaction();
        
        try {
            // تحديث حالة التحقق
            $stmt = $db->prepare("UPDATE employers SET verification_status = 'verified' WHERE user_id = ?");
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            
            // تحديث حالة المستخدم
            $stmt = $db->prepare("UPDATE users SET status = 'active' WHERE id = ?");
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            
            // تسجيل في السجلات
            PermissionManager::logAdminAction('approve_employer', 'تمت الموافقة على صاحب عمل', $userId);
            
            $db->commit();
            
            Response::success('تمت الموافقة على صاحب العمل بنجاح');
        } catch (Exception $e) {
            $db->rollback();
            Response::error('فشلت العملية: ' . $e->getMessage());
        }
        break;
    
    // رفض صاحب عمل
    case 'reject_employer':
        if ($method !== 'POST') Response::error('Method not allowed', null, 405);
        
        $userId = intval($data['user_id'] ?? 0);
        $reason = $data['reason'] ?? 'لم يتم توفير سبب';
        
        if (!$userId) Response::error('معرف المستخدم مطلوب');
        
        $db->beginTransaction();
        
        try {
            $stmt = $db->prepare("UPDATE employers SET verification_status = 'rejected' WHERE user_id = ?");
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            
            $stmt = $db->prepare("UPDATE users SET status = 'inactive' WHERE id = ?");
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            
            PermissionManager::logAdminAction('reject_employer', "تم رفض صاحب عمل: $reason", $userId);
            
            $db->commit();
            
            Response::success('تم رفض صاحب العمل');
        } catch (Exception $e) {
            $db->rollback();
            Response::error('فشلت العملية: ' . $e->getMessage());
        }
        break;
    
    // حذف/حظر مستخدم
    case 'ban_user':
        if ($method !== 'POST') Response::error('Method not allowed', null, 405);
        
        $userId = intval($data['user_id'] ?? 0);
        $reason = $data['reason'] ?? 'مخالفة الشروط';
        
        if (!$userId) Response::error('معرف المستخدم مطلوب');
        
        $stmt = $db->prepare("UPDATE users SET is_banned = TRUE, ban_reason = ?, banned_at = NOW(), banned_by = ? WHERE id = ?");
        $adminId = PermissionManager::getCurrentUserId();
        $stmt->bind_param('sii', $reason, $adminId, $userId);
        
        if ($stmt->execute()) {
            PermissionManager::logAdminAction('ban_user', "تم حظر مستخدم: $reason", $userId);
            Response::success('تم حظر المستخدم بنجاح');
        } else {
            Response::error('فشل حظر المستخدم');
        }
        break;
    
    // إلغاء حظر مستخدم
    case 'unban_user':
        if ($method !== 'POST') Response::error('Method not allowed', null, 405);
        
        $userId = intval($data['user_id'] ?? 0);
        if (!$userId) Response::error('معرف المستخدم مطلوب');
        
        $stmt = $db->prepare("UPDATE users SET is_banned = FALSE, ban_reason = NULL, banned_at = NULL, banned_by = NULL WHERE id = ?");
        $stmt->bind_param('i', $userId);
        
        if ($stmt->execute()) {
            PermissionManager::logAdminAction('unban_user', 'تم إلغاء حظر مستخدم', $userId);
            Response::success('تم إلغاء حظر المستخدم');
        } else {
            Response::error('فشل إلغاء الحظر');
        }
        break;
    
    // حذف مستخدم
    case 'delete_user':
        if ($method !== 'DELETE' && $method !== 'POST') Response::error('Method not allowed', null, 405);
        
        $userId = intval($data['user_id'] ?? $_GET['user_id'] ?? 0);
        if (!$userId) Response::error('معرف المستخدم مطلوب');
        
        // منع حذف الأدمن لنفسه
        if ($userId === PermissionManager::getCurrentUserId()) {
            Response::error('لا يمكنك حذف حسابك الخاص');
        }
        
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param('i', $userId);
        
        if ($stmt->execute()) {
            PermissionManager::logAdminAction('delete_user', 'تم حذف مستخدم', $userId);
            Response::success('تم حذف المستخدم بنجاح');
        } else {
            Response::error('فشل حذف المستخدم');
        }
        break;
    
    // تحديث بيانات مستخدم
    case 'update_user':
        if ($method !== 'POST' && $method !== 'PUT') Response::error('Method not allowed', null, 405);
        
        $userId = intval($data['user_id'] ?? 0);
        if (!$userId) Response::error('معرف المستخدم مطلوب');
        
        $updates = [];
        $params = [];
        $types = '';
        
        if (isset($data['full_name'])) {
            $updates[] = "full_name = ?";
            $params[] = $data['full_name'];
            $types .= 's';
        }
        
        if (isset($data['email'])) {
            $updates[] = "email = ?";
            $params[] = $data['email'];
            $types .= 's';
        }
        
        if (isset($data['phone'])) {
            $updates[] = "phone = ?";
            $params[] = $data['phone'];
            $types .= 's';
        }
        
        if (isset($data['status'])) {
            $updates[] = "status = ?";
            $params[] = $data['status'];
            $types .= 's';
        }
        
        if (empty($updates)) Response::error('لا توجد بيانات للتحديث');
        
        $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
        $params[] = $userId;
        $types .= 'i';
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute()) {
            PermissionManager::logAdminAction('update_user', 'تم تحديث بيانات مستخدم', $userId);
            Response::success('تم تحديث البيانات بنجاح');
        } else {
            Response::error('فشل تحديث البيانات');
        }
        break;
    
    // الحصول على جميع الوظائف
    case 'get_all_jobs':
        $page = intval($_GET['page'] ?? 1);
        $limit = intval($_GET['limit'] ?? 20);
        $status = $_GET['status'] ?? '';
        $approval = $_GET['approval'] ?? '';
        
        $offset = ($page - 1) * $limit;
        
        $where = [];
        $params = [];
        $types = '';
        
        if (!empty($status)) {
            $where[] = "j.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        
        if (!empty($approval)) {
            $where[] = "j.approval_status = ?";
            $params[] = $approval;
            $types .= 's';
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT j.*, e.company_name, u.email as employer_email, u.full_name as employer_name
                FROM jobs j
                JOIN employers e ON j.employer_id = e.id
                JOIN users u ON e.user_id = u.id
                $whereClause
                ORDER BY j.created_at DESC
                LIMIT ? OFFSET ?";
        
        $stmt = $db->prepare($sql);
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';
        
        if (!empty($types)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $jobs = [];
        
        while ($row = $result->fetch_assoc()) {
            $jobs[] = $row;
        }
        
        Response::success('تم جلب الوظائف', $jobs);
        break;
    
    // الحصول على البلاغات
    case 'get_reports':
        $status = $_GET['status'] ?? 'pending';
        
        $sql = "SELECT r.*, 
                       u1.full_name as reporter_name, u1.email as reporter_email,
                       u2.full_name as resolved_by_name
                FROM reports r
                JOIN users u1 ON r.reporter_id = u1.id
                LEFT JOIN users u2 ON r.resolved_by = u2.id
                WHERE r.status = ?
                ORDER BY r.created_at DESC";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param('s', $status);
        $stmt->execute();
        $result = $stmt->get_result();
        $reports = [];
        
        while ($row = $result->fetch_assoc()) {
            $reports[] = $row;
        }
        
        Response::success('تم جلب البلاغات', $reports);
        break;
    
    // الحصول على السجلات
    case 'get_logs':
        $limit = intval($_GET['limit'] ?? 50);
        
        $sql = "SELECT l.*, u.full_name as admin_name, u.email as admin_email
                FROM admin_logs l
                LEFT JOIN users u ON l.admin_id = u.id
                ORDER BY l.created_at DESC
                LIMIT ?";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $logs = [];
        
        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
        
        Response::success('تم جلب السجلات', $logs);
        break;
    
    // إنشاء مدير جديد
    case 'create_admin':
        if ($method !== 'POST') Response::error('Method not allowed', null, 405);
        
        if (!isset($data['username'], $data['email'], $data['password'], $data['full_name'])) {
            Response::error('جميع الحقول مطلوبة');
        }
        
        if (!Security::validatePassword($data['password'])) {
            Response::error('كلمة المرور ضعيفة');
        }
        
        $passwordHash = Security::hashPassword($data['password']);
        
        $stmt = $db->prepare("
            INSERT INTO users (username, email, password, full_name, phone, user_type, status, email_verified)
            VALUES (?, ?, ?, ?, ?, 'admin', 'active', TRUE)
        ");
        
        $phone = $data['phone'] ?? '';
        $stmt->bind_param('sssss', $data['username'], $data['email'], $passwordHash, $data['full_name'], $phone);
        
        if ($stmt->execute()) {
            $newAdminId = $db->lastId();
            PermissionManager::logAdminAction('create_admin', 'تم إنشاء مدير جديد: ' . $data['username'], $newAdminId);
            Response::success('تم إنشاء المدير بنجاح', ['admin_id' => $newAdminId]);
        } else {
            Response::error('فشل إنشاء المدير: ' . $db->getConnection()->error);
        }
        break;
    
    default:
        Response::error('إجراء غير معروف', null, 404);
}
?>