<?php
session_start();
require_once '../../../php/config.php';
require_once '../../../php/includes/permissions.php';

if (!PermissionManager::isAdmin()) {
    header('Location: ../../auth/login.php');
    exit;
}

$db = Database::getInstance();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة أصحاب العمل - فرصة</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        h1 { color: #1e40af; }
        .back-btn {
            padding: 10px 20px;
            background: #6b7280;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }
        .content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .employers-list {
            display: grid;
            gap: 20px;
        }
        .employer-card {
            border: 2px solid #e5e7eb;
            padding: 20px;
            border-radius: 12px;
            transition: all 0.3s;
        }
        .employer-card:hover {
            border-color: #3b82f6;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.2);
        }
        .employer-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        .company-name {
            font-size: 1.3rem;
            font-weight: bold;
            color: #1e40af;
        }
        .status-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 15px;
        }
        .info-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #6b7280;
        }
        .info-item i {
            color: #3b82f6;
        }
        .actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-approve {
            background: #10b981;
            color: white;
        }
        .btn-approve:hover {
            background: #059669;
        }
        .btn-reject {
            background: #ef4444;
            color: white;
        }
        .btn-reject:hover {
            background: #dc2626;
        }
        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #6b7280;
        }
        .loading {
            text-align: center;
            padding: 40px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📋 إدارة أصحاب العمل</h1>
            <a href="index.php" class="back-btn">← العودة للوحة التحكم</a>
        </div>

        <div class="content">
            <div id="employersList" class="employers-list">
                <div class="loading">جاري تحميل أصحاب العمل المعلقين...</div>
            </div>
        </div>
    </div>

    <script>
        async function loadPendingEmployers() {
            try {
                const response = await fetch('../../../php/api/admin.php?action=pending_employers');
                const result = await response.json();

                const container = document.getElementById('employersList');

                if (result.status === 'success') {
                    if (result.data.length === 0) {
                        container.innerHTML = `
                            <div class="no-data">
                                <i class="fas fa-check-circle" style="font-size: 4rem; color: #10b981; margin-bottom: 15px;"></i>
                                <h3>لا توجد طلبات معلقة</h3>
                                <p>جميع أصحاب العمل تمت مراجعتهم!</p>
                            </div>
                        `;
                        return;
                    }

                    container.innerHTML = result.data.map(employer => `
                        <div class="employer-card" data-user-id="${employer.id}">
                            <div class="employer-header">
                                <div class="company-name">${employer.company_name || 'غير محدد'}</div>
                                <span class="status-badge status-pending">⏳ قيد المراجعة</span>
                            </div>

                            <div class="info-grid">
                                <div class="info-item">
                                    <i class="fas fa-user"></i>
                                    <span>${employer.full_name}</span>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-envelope"></i>
                                    <span>${employer.email}</span>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-phone"></i>
                                    <span>${employer.phone || 'غير متوفر'}</span>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-industry"></i>
                                    <span>${employer.industry || 'غير محدد'}</span>
                                </div>
                            </div>

                            ${employer.company_description ? `
                                <div style="margin: 15px 0; padding: 15px; background: #f9fafb; border-radius: 8px;">
                                    <strong>نبذة عن الشركة:</strong>
                                    <p style="margin-top: 8px; color: #6b7280;">${employer.company_description}</p>
                                </div>
                            ` : ''}

                            ${employer.company_website ? `
                                <div style="margin: 10px 0;">
                                    <a href="${employer.company_website}" target="_blank" style="color: #3b82f6; text-decoration: none;">
                                        <i class="fas fa-external-link-alt"></i> ${employer.company_website}
                                    </a>
                                </div>
                            ` : ''}

                            <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #e5e7eb; color: #6b7280; font-size: 0.9rem;">
                                تاريخ التسجيل: ${new Date(employer.created_at).toLocaleDateString('ar-SA')}
                            </div>

                            <div class="actions">
                                <button class="btn btn-approve" onclick="approveEmployer(${employer.id}, '${employer.company_name}')">
                                    ✅ الموافقة
                                </button>
                                <button class="btn btn-reject" onclick="rejectEmployer(${employer.id}, '${employer.company_name}')">
                                    ❌ الرفض
                                </button>
                            </div>
                        </div>
                    `).join('');
                } else {
                    container.innerHTML = `
                        <div class="no-data" style="color: #ef4444;">
                            <i class="fas fa-exclamation-circle" style="font-size: 3rem;"></i>
                            <p>حدث خطأ في تحميل البيانات</p>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error:', error);
                document.getElementById('employersList').innerHTML = `
                    <div class="no-data" style="color: #ef4444;">
                        <i class="fas fa-exclamation-circle" style="font-size: 3rem;"></i>
                        <p>حدث خطأ في الاتصال</p>
                    </div>
                `;
            }
        }

        async function approveEmployer(userId, companyName) {
            if (!confirm(`هل أنت متأكد من الموافقة على "${companyName}"؟`)) {
                return;
            }

            try {
                const response = await fetch('../../../php/api/admin.php?action=approve_employer', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: userId })
                });

                const result = await response.json();

                if (result.status === 'success') {
                    alert('✅ تمت الموافقة على صاحب العمل بنجاح!');
                    loadPendingEmployers();
                } else {
                    alert('❌ خطأ: ' + result.message);
                }
            } catch (error) {
                alert('❌ حدث خطأ في العملية');
                console.error('Error:', error);
            }
        }

        async function rejectEmployer(userId, companyName) {
            const reason = prompt(`سبب رفض "${companyName}":`);
            if (!reason) return;

            try {
                const response = await fetch('../../../php/api/admin.php?action=reject_employer', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: userId, reason: reason })
                });

                const result = await response.json();

                if (result.status === 'success') {
                    alert('تم رفض الطلب');
                    loadPendingEmployers();
                } else {
                    alert('خطأ: ' + result.message);
                }
            } catch (error) {
                alert('حدث خطأ في العملية');
                console.error('Error:', error);
            }
        }

        loadPendingEmployers();
    </script>
</body>
</html>
