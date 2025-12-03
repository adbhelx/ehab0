<?php
/**
 * سكريبت تشغيل الهجرات (Migrations)
 * Run Database Migrations
 */

require_once __DIR__ . '/../config.php';

echo "🔧 بدء تشغيل الهجرات...\n";
echo "Starting migrations...\n\n";

$db = Database::getInstance()->getConnection();

// قراءة ملف SQL
$sqlFile = __DIR__ . '/../migrations/add_permissions_system.sql';

if (!file_exists($sqlFile)) {
    die("❌ ملف الهجرة غير موجود: $sqlFile\n");
}

$sql = file_get_contents($sqlFile);

// تقسيم الاستعلامات
$queries = array_filter(
    array_map('trim', 
    preg_split('/;[\s]*[\n\r]/m', $sql)),
    function($q) { 
        return !empty($q) && 
               !preg_match('/^--/', $q) && 
               !preg_match('/^USE /', $q) &&
               !preg_match('/^\/\*/', $q) &&
               $q !== 'COMMIT';
    }
);

$success = 0;
$failed = 0;
$skipped = 0;

foreach ($queries as $query) {
    $query = trim($query);
    if (empty($query)) continue;
    
    // إزالة التعليقات
    $query = preg_replace('/--.*$/m', '', $query);
    $query = preg_replace('/\/\*.*?\*\//s', '', $query);
    $query = trim($query);
    
    if (empty($query)) continue;
    
    echo "⚙️  تنفيذ: " . substr($query, 0, 60) . "...\n";
    
    try {
        if ($db->query($query)) {
            $success++;
            echo "✅ نجح\n\n";
        } else {
            // التحقق من الأخطاء المتوقعة
            $error = $db->error;
            if (strpos($error, 'Duplicate') !== false || 
                strpos($error, 'already exists') !== false ||
                strpos($error, 'Duplicate column') !== false) {
                $skipped++;
                echo "⚠️  تم التخطي (موجود بالفعل)\n\n";
            } else {
                $failed++;
                echo "❌ فشل: " . $error . "\n\n";
            }
        }
    } catch (Exception $e) {
        $failed++;
        echo "❌ خطأ: " . $e->getMessage() . "\n\n";
    }
}

echo "\n📊 النتائج:\n";
echo "✅ نجح: $success\n";
echo "⚠️  تخطي: $skipped\n";
echo "❌ فشل: $failed\n";

if ($failed === 0) {
    echo "\n🎉 تمت الهجرة بنجاح!\n";
} else {
    echo "\n⚠️  بعض الهجرات فشلت. يرجى مراجعة الأخطاء أعلاه.\n";
}

// التحقق من وجود حساب الأدمن
echo "\n🔍 التحقق من حساب الأدمن...\n";
$result = $db->query("SELECT id, username, email, user_type FROM users WHERE user_type = 'admin' LIMIT 1");

if ($result && $result->num_rows > 0) {
    $admin = $result->fetch_assoc();
    echo "✅ حساب الأدمن موجود:\n";
    echo "   ID: " . $admin['id'] . "\n";
    echo "   Username: " . $admin['username'] . "\n";
    echo "   Email: " . $admin['email'] . "\n";
    echo "\n📝 بيانات الدخول:\n";
    echo "   البريد: " . $admin['email'] . "\n";
    echo "   كلمة المرور: Admin@123\n";
} else {
    echo "❌ لم يتم العثور على حساب أدمن!\n";
}

$db->close();

echo "\n✨ انتهى السكريبت!\n";
?>
