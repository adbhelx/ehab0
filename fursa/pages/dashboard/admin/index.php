<?php
session_start();
require_once '../../../php/config.php';
require_once '../../../php/includes/permissions.php';

// التحقق من صلاحيات الأدمن
if (!PermissionManager::isAdmin()) {
    header('Location: ../../auth/login.php');
    exit;
}

$db = Database::getInstance();
$userId = PermissionManager::getCurrentUserId();

// جلب معلومات الأدمن
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param('i', $userId);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المدير - فرصة</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../../css/theme.css">
    <link rel="stylesheet" href="../../../css/dashboard.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #1e40af 0%, #1e3a8a 100%);
            color: white;
            padding: 20px;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 4px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 2px solid rgba(255,255,255,0.1);
            margin-bottom: 30px;
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .nav-menu {
            list-style: none;
        }

        .nav-item {
            margin-bottom: 5px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
            gap: 12px;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(255,255,255,0.15);
            transform: translateX(-5px);
        }

        .nav-link i {
            width: 20px;
        }

        .badge {
            margin-right: auto;
            background: #ef4444;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: bold;
        }

        .main-content {
            flex: 1;
            margin-right: 280px;
            padding: 30px;
        }

        .header {
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: #1e40af;
            font-size: 1.8rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }

        .stat-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .stat-icon.blue {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .stat-icon.green {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .stat-icon.orange {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }

        .stat-icon.red {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: #1e40af;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .content-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 1.4rem;
            color: #1e40af;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e5e7eb;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            justify-content: center;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
        }

        .action-btn.green {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }

        .action-btn.orange {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }

        .action-btn.red {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                height: auto;
            }

            .main-content {
                margin-right: 0;
            }

            .header {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <div style="font-size: 3rem; margin-bottom: 10px;">🔐</div>
                <h2>لوحة تحكم المدير</h2>
                <p><?php echo htmlspecialchars($admin['full_name']); ?></p>
            </div>

            <nav>
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="index.php" class="nav-link active">
                            <i class="fas fa-home"></i>
                            <span>الرئيسية</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="users.php" class="nav-link">
                            <i class="fas fa-users"></i>
                            <span>إدارة المستخدمين</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="employers.php" class="nav-link">
                            <i class="fas fa-building"></i>
                            <span>أصحاب العمل</span>
                            <span class="badge" id="pending-employers-badge">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="jobs.php" class="nav-link">
                            <i class="fas fa-briefcase"></i>
                            <span>إدارة الوظائف</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="applications.php" class="nav-link">
                            <i class="fas fa-file-alt"></i>
                            <span>طلبات التوظيف</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="reports.php" class="nav-link">
                            <i class="fas fa-flag"></i>
                            <span>البلاغات</span>
                            <span class="badge" id="pending-reports-badge">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="admins.php" class="nav-link">
                            <i class="fas fa-user-shield"></i>
                            <span>إدارة المديرين</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="logs.php" class="nav-link">
                            <i class="fas fa-history"></i>
                            <span>سجلات النظام</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="settings.php" class="nav-link">
                            <i class="fas fa-cog"></i>
                            <span>الإعدادات</span>
                        </a>
                    </li>
                    <li class="nav-item" style="margin-top: 30px;">
                        <a href="../../../php/logout.php" class="nav-link" style="background: rgba(239, 68, 68, 0.2);">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>تسجيل الخروج</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <div class="header">
                <div>
                    <h1>مرحباً، <?php echo htmlspecialchars($admin['full_name']); ?> 👋</h1>
                    <p style="color: #6b7280; margin-top: 5px;">إليك ملخص نشاط المنصة اليوم</p>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($admin['full_name'], 0, 1)); ?>
                    </div>
                    <div>
                        <div style="font-weight: 600; color: #1e40af;"><?php echo htmlspecialchars($admin['username']); ?></div>
                        <div style="font-size: 0.85rem; color: #6b7280;">مدير النظام</div>
                    </div>
                </div>
            </div>

            <div class="stats-grid" id="stats-container">
                <div class="loading">جاري تحميل الإحصائيات...</div>
            </div>

            <div class="content-section">
                <h2 class="section-title">⚡ إجراءات سريعة</h2>
                <div class="quick-actions">
                    <a href="employers.php" class="action-btn orange">
                        <i class="fas fa-check-circle"></i>
                        <span>موافقة أصحاب العمل</span>
                    </a>
                    <a href="users.php" class="action-btn blue">
                        <i class="fas fa-users"></i>
                        <span>إدارة المستخدمين</span>
                    </a>
                    <a href="jobs.php" class="action-btn green">
                        <i class="fas fa-briefcase"></i>
                        <span>إدارة الوظائف</span>
                    </a>
                    <a href="reports.php" class="action-btn red">
                        <i class="fas fa-flag"></i>
                        <span>مراجعة البلاغات</span>
                    </a>
                    <a href="admins.php" class="action-btn">
                        <i class="fas fa-user-plus"></i>
                        <span>إضافة مدير</span>
                    </a>
                    <a href="logs.php" class="action-btn">
                        <i class="fas fa-history"></i>
                        <span>السجلات</span>
                    </a>
                </div>
            </div>
        </main>
    </div>

    <script>
        async function loadStats() {
            try {
                const response = await fetch('../../../php/api/admin.php?action=dashboard_stats');
                const result = await response.json();

                if (result.status === 'success') {
                    const stats = result.data;
                    
                    document.getElementById('stats-container').innerHTML = `
                        <div class="stat-card">
                            <div class="stat-card-header">
                                <div class="stat-icon blue">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                            <div class="stat-value">${stats.active_users || 0}</div>
                            <div class="stat-label">مستخدم نشط</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-card-header">
                                <div class="stat-icon green">
                                    <i class="fas fa-briefcase"></i>
                                </div>
                            </div>
                            <div class="stat-value">${stats.active_jobs || 0}</div>
                            <div class="stat-label">وظيفة نشطة</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-card-header">
                                <div class="stat-icon orange">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                            <div class="stat-value">${stats.pending_employers || 0}</div>
                            <div class="stat-label">صاحب عمل معلق</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-card-header">
                                <div class="stat-icon red">
                                    <i class="fas fa-flag"></i>
                                </div>
                            </div>
                            <div class="stat-value">${stats.pending_reports || 0}</div>
                            <div class="stat-label">بلاغ جديد</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-card-header">
                                <div class="stat-icon blue">
                                    <i class="fas fa-user-tie"></i>
                                </div>
                            </div>
                            <div class="stat-value">${stats.total_employers || 0}</div>
                            <div class="stat-label">صاحب عمل</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-card-header">
                                <div class="stat-icon green">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                            </div>
                            <div class="stat-value">${stats.total_job_seekers || 0}</div>
                            <div class="stat-label">باحث عن عمل</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-card-header">
                                <div class="stat-icon orange">
                                    <i class="fas fa-file-alt"></i>
                                </div>
                            </div>
                            <div class="stat-value">${stats.total_applications || 0}</div>
                            <div class="stat-label">طلب توظيف</div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-card-header">
                                <div class="stat-icon red">
                                    <i class="fas fa-ban"></i>
                                </div>
                            </div>
                            <div class="stat-value">${stats.banned_users || 0}</div>
                            <div class="stat-label">مستخدم محظور</div>
                        </div>
                    `;

                    // تحديث badges
                    if (stats.pending_employers > 0) {
                        document.getElementById('pending-employers-badge').textContent = stats.pending_employers;
                    } else {
                        document.getElementById('pending-employers-badge').style.display = 'none';
                    }

                    if (stats.pending_reports > 0) {
                        document.getElementById('pending-reports-badge').textContent = stats.pending_reports;
                    } else {
                        document.getElementById('pending-reports-badge').style.display = 'none';
                    }
                } else {
                    document.getElementById('stats-container').innerHTML = `
                        <div style="grid-column: 1/-1; text-align: center; padding: 40px; color: #ef4444;">
                            <i class="fas fa-exclamation-circle" style="font-size: 3rem; margin-bottom: 15px;"></i>
                            <p>فشل تحميل الإحصائيات</p>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error loading stats:', error);
                document.getElementById('stats-container').innerHTML = `
                    <div style="grid-column: 1/-1; text-align: center; padding: 40px; color: #ef4444;">
                        <i class="fas fa-exclamation-circle" style="font-size: 3rem; margin-bottom: 15px;"></i>
                        <p>حدث خطأ في تحميل الإحصائيات</p>
                    </div>
                `;
            }
        }

        loadStats();
    </script>
</body>
</html>