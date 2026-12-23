<?php
/**
 * ============================================================================
 * Good Smile Dental Clinic - Automated Code & Database Test Suite
 * ============================================================================
 * Standalone zero-dependency test runner (PHP 7.4 - 8.3 compatible).
 * Tests environment, file structure, PHP syntax, PDO/DB schema (8 tables),
 * security hygiene, helper/business logic, atomic DB transactions (rolled
 * back automatically), and optional HTTP route smoke tests.
 *
 * Usage:
 *   1. Place this file in the project root (next to index.php) OR in /tests/.
 *   2. Localhost Browser (XAMPP):
 *        http://localhost/dental_clinic/run_tests.php
 *      With HTTP route smoke tests:
 *        http://localhost/dental_clinic/run_tests.php?http=1
 *      Custom Base URL:
 *        http://localhost/dental_clinic/run_tests.php?http=1&base_url=http://localhost/dental_clinic
 *   3. CLI (Terminal):
 *        php run_tests.php
 *        php run_tests.php --http
 *        php run_tests.php --http --base-url=http://localhost/dental_clinic
 *
 * SECURITY WARNING:
 *   - Do NOT leave this file exposed on production hosting (e.g., InfinityFree).
 *   - Delete it after finishing tests, just like database.sql.
 * ============================================================================
 */

declare(strict_types=1);

// ---------------- Configuration ----------------
$ALLOW_REMOTE = false;   // Keep false for production safety.
$ACCESS_TOKEN = '';      // Optional secret token (?token=...) if remote test is needed temporarily.
$DEFAULT_BASE_URL = '';  // Auto-detected when accessed via browser, or override e.g. 'http://localhost/dental_clinic'.

// ---------------- Execution Mode & Security Guard ----------------
$isCli = (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg');
$remoteAddr = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
$isLocalhost = $isCli || in_array($remoteAddr, ['127.0.0.1', '::1', 'localhost'], true);

if (!$isLocalhost && !$ALLOW_REMOTE) {
    $providedToken = isset($_GET['token']) ? (string)$_GET['token'] : '';
    if ($ACCESS_TOKEN === '' || !hash_equals($ACCESS_TOKEN, $providedToken)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo "403 Forbidden: Test runner is restricted to localhost / CLI for security.\n";
        echo "Run it on XAMPP (localhost) or delete it from live hosting (InfinityFree).\n";
        exit(1);
    }
}

// ---------------- Resolve Project Root ----------------
$currentDir = __DIR__;
if (is_file($currentDir . '/config/database.php') || is_file($currentDir . '/index.php')) {
    $ROOT = $currentDir;
} elseif (is_file(dirname($currentDir) . '/config/database.php') || is_file(dirname($currentDir) . '/index.php')) {
    $ROOT = dirname($currentDir);
} else {
    $ROOT = $currentDir;
}
$SELF_REAL = realpath(__FILE__);

// ---------------- Options ----------------
$runHttp = false;
$baseUrl = $DEFAULT_BASE_URL;

if ($isCli) {
    $args = isset($argv) ? $argv : [];
    foreach ($args as $arg) {
        if ($arg === '--http') {
            $runHttp = true;
        } elseif (strpos($arg, '--base-url=') === 0) {
            $baseUrl = rtrim(substr($arg, strlen('--base-url=')), '/');
        }
    }
    if ($baseUrl === '') {
        $baseUrl = 'http://localhost/dental_clinic';
    }
} else {
    $runHttp = isset($_GET['http']) && $_GET['http'] === '1';
    if (isset($_GET['base_url']) && trim((string)$_GET['base_url']) !== '') {
        $candidate = rtrim(trim((string)$_GET['base_url']), '/');
        if (filter_var($candidate, FILTER_VALIDATE_URL)) {
            $baseUrl = $candidate;
        }
    }
    if ($baseUrl === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        if (basename($scriptDir) === 'tests') {
            $scriptDir = rtrim(str_replace('\\', '/', dirname($scriptDir)), '/');
        }
        $baseUrl = $scheme . '://' . $host . ($scriptDir !== '' ? $scriptDir : '');
    }
}

// ---------------- Lightweight Test Harness ----------------
class GoodSmileTestRunner
{
    /** @var array<int, array<string, string>> */
    public $results = [];
    public $startTime;
    public $counts = ['PASS' => 0, 'FAIL' => 0, 'WARN' => 0, 'SKIP' => 0];

    public function __construct()
    {
        $this->startTime = microtime(true);
    }

    public function record(string $group, string $id, string $name, string $status, string $detail = ''): void
    {
        $status = strtoupper($status);
        if (!isset($this->counts[$status])) {
            $status = 'WARN';
        }
        $this->counts[$status]++;
        $this->results[] = [
            'group'  => $group,
            'id'     => $id,
            'name'   => $name,
            'status' => $status,
            'detail' => $detail,
        ];
    }

    public function pass(string $group, string $id, string $name, string $detail = ''): void
    {
        $this->record($group, $id, $name, 'PASS', $detail);
    }

    public function fail(string $group, string $id, string $name, string $detail = ''): void
    {
        $this->record($group, $id, $name, 'FAIL', $detail);
    }

    public function warn(string $group, string $id, string $name, string $detail = ''): void
    {
        $this->record($group, $id, $name, 'WARN', $detail);
    }

    public function skip(string $group, string $id, string $name, string $detail = ''): void
    {
        $this->record($group, $id, $name, 'SKIP', $detail);
    }

    public function elapsedMs(): int
    {
        return (int)round((microtime(true) - $this->startTime) * 1000);
    }
}

$T = new GoodSmileTestRunner();

// ---------------- Helper Functions ----------------
function gt_path_join(string $root, string $rel): string
{
    return $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($rel, '/\\'));
}

function gt_collect_php_files(string $root, string $selfReal): array
{
    $files = [];
    if (!is_dir($root)) {
        return $files;
    }
    $skipDirs = ['vendor', '.git', 'node_modules'];
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $fileInfo) {
        if (!$fileInfo->isFile()) {
            continue;
        }
        if (strtolower($fileInfo->getExtension()) !== 'php') {
            continue;
        }
        $real = $fileInfo->getRealPath();
        if ($real === $selfReal) {
            continue;
        }
        $rel = str_replace('\\', '/', ltrim(substr($real, strlen($root)), '/\\'));
        $parts = explode('/', $rel);
        $skip = false;
        foreach ($parts as $p) {
            if (in_array($p, $skipDirs, true)) {
                $skip = true;
                break;
            }
        }
        if (!$skip) {
            $files[$rel] = $real;
        }
    }
    ksort($files);
    return $files;
}

function gt_read_file_safe(string $path): string
{
    if (!is_file($path) || !is_readable($path)) {
        return '';
    }
    $content = @file_get_contents($path);
    return $content === false ? '' : $content;
}


function gt_get_table_columns(PDO $conn, string $table): array
{
    $cols = [];
    $stmt = $conn->query('DESCRIBE `' . str_replace('`', '``', $table) . '`');
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $cols[strtolower($row['Field'])] = $row;
    }
    return $cols;
}

function gt_is_innodb_table(PDO $conn, string $table): bool
{
    $stmt = $conn->prepare(
        'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $stmt->execute([$table]);
    $engine = $stmt->fetchColumn();
    return is_string($engine) && strcasecmp($engine, 'InnoDB') === 0;
}

function gt_table_exists_in_list(array $tables, string $name): bool
{
    return in_array(strtolower($name), $tables, true);
}

function gt_http_probe(string $url): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HEADER         => true,
            CURLOPT_NOBODY         => false,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $hdrSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);
        if ($raw === false) {
            return ['code' => 0, 'location' => '', 'body' => '', 'error' => $err];
        }
        $headers = substr($raw, 0, $hdrSize);
        $body = substr($raw, $hdrSize);
        $location = '';
        if (preg_match('/^Location:\s*(.+)$/im', $headers, $m)) {
            $location = trim($m[1]);
        }
        return ['code' => $code, 'location' => $location, 'body' => $body, 'error' => ''];
    }

    $ctx = stream_context_create([
        'http' => [
            'method'          => 'GET',
            'timeout'         => 8,
            'ignore_errors'   => true,
            'follow_location' => 0,
        ],
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);
    $body = @file_get_contents($url, false, $ctx);
    $hdrs = isset($http_response_header) && is_array($http_response_header) ? $http_response_header : [];
    $code = 0;
    $location = '';
    foreach ($hdrs as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $h, $m)) {
            $code = (int)$m[1];
        } elseif (stripos($h, 'Location:') === 0) {
            $location = trim(substr($h, 9));
        }
    }
    return [
        'code'     => $code,
        'location' => $location,
        'body'     => $body === false ? '' : $body,
        'error'    => $body === false && $code === 0 ? 'HTTP request failed (allow_url_fopen or cURL needed)' : '',
    ];
}

// ============================================================================
// 1. ENVIRONMENT & PHP RUNTIME TESTS
// ============================================================================
$G1 = '1. البيئة وإعدادات PHP';

if (version_compare(PHP_VERSION, '8.0.0', '>=')) {
    $T->pass($G1, 'ENV-01', 'إصدار PHP حديث ومدعوم', 'PHP ' . PHP_VERSION);
} elseif (version_compare(PHP_VERSION, '7.4.0', '>=')) {
    $T->warn($G1, 'ENV-01', 'إصدار PHP قديم نسبياً (يفضل 8.0+)', 'PHP ' . PHP_VERSION);
} else {
    $T->fail($G1, 'ENV-01', 'إصدار PHP غير مدعوم', 'PHP ' . PHP_VERSION . ' (المطلوب >= 7.4)');
}

$requiredExts = ['pdo', 'pdo_mysql', 'session', 'mbstring', 'json'];
foreach ($requiredExts as $idx => $ext) {
    $tid = sprintf('ENV-%02d', $idx + 2);
    if (extension_loaded($ext)) {
        $T->pass($G1, $tid, "إضافة PHP مفعلة: {$ext}");
    } else {
        $T->fail($G1, $tid, "إضافة PHP غير مفعلة: {$ext}", "فعّل extension={$ext} في php.ini");
    }
}

if (function_exists('password_hash') && function_exists('password_verify')) {
    $T->pass($G1, 'ENV-07', 'دوال تشفير كلمات المرور متاحة', 'password_hash / password_verify');
} else {
    $T->fail($G1, 'ENV-07', 'دوال تشفير كلمات المرور غير متاحة');
}

// ============================================================================
// 2. PROJECT STRUCTURE & DEPLOYMENT PATH HYGIENE
// ============================================================================
$G2 = '2. هيكل المشروع ومسارات النشر';

$requiredDirs = ['admin', 'assets', 'auth', 'config', 'doctor', 'includes', 'patient'];
$missingDirs = [];
foreach ($requiredDirs as $d) {
    if (!is_dir(gt_path_join($ROOT, $d))) {
        $missingDirs[] = $d;
    }
}
if (empty($missingDirs)) {
    $T->pass($G2, 'STR-01', 'جميع المجلدات الرئيسية موجودة', implode(', ', $requiredDirs));
} else {
    $T->fail($G2, 'STR-01', 'مجلدات رئيسية مفقودة', implode(', ', $missingDirs) . " داخل {$ROOT}");
}

$coreFiles = [
    'index.php',
    'config/database.php',
    'includes/functions.php',
    'auth/login.php',
    'auth/register.php',
    'auth/logout.php',
    'patient/book_appointment.php',
    'patient/my_appointments.php',
    'doctor/availability.php',
    'doctor/appointments.php',
    'admin/users.php',
    'admin/treatments.php',
];
$missingCore = [];
foreach ($coreFiles as $f) {
    if (!is_file(gt_path_join($ROOT, $f))) {
        $missingCore[] = $f;
    }
}
if (empty($missingCore)) {
    $T->pass($G2, 'STR-02', 'جميع الملفات الأساسية للمشروع موجودة', count($coreFiles) . ' ملفات');
} else {
    $T->fail($G2, 'STR-02', 'ملفات أساسية مفقودة أو بأسماء مختلفة', implode(', ', $missingCore));
}

$optionalFiles = [
    'includes/auth.php',
    'includes/header.php',
    'includes/footer.php',
    'patient/dashboard.php',
    'doctor/dashboard.php',
    'admin/dashboard.php',
];
$foundOpt = [];
foreach ($optionalFiles as $f) {
    if (is_file(gt_path_join($ROOT, $f))) {
        $foundOpt[] = $f;
    }
}
$T->pass(
    $G2,
    'STR-03',
    'فحص الملفات التكميلية والقوالب',
    'موجود: ' . (empty($foundOpt) ? 'لا يوجد' : implode(', ', $foundOpt))
);

// Deployment security: database.sql check
$sqlPath = gt_path_join($ROOT, 'database.sql');
if (is_file($sqlPath)) {
    if ($isLocalhost) {
        $T->warn($G2, 'DEP-01', 'ملف database.sql موجود في جذر المشروع', 'مقبول محلياً (XAMPP)، لكن احذفه من الاستضافة الحية (InfinityFree)');
    } else {
        $T->fail($G2, 'DEP-01', 'خطر أمني: database.sql ما زال مرفوعاً على السيرفر الحي', 'يجب حذفه فوراً بعد الاستيراد');
    }
} else {
    $T->pass($G2, 'DEP-01', 'ملف database.sql غير مكشوف في الجذر', 'ممارسة أمنية ممتازة للنشر');
}

$allPhpFiles = gt_collect_php_files($ROOT, (string)$SELF_REAL);

// Hardcoded /dental_clinic/ path check (common InfinityFree 404 root cause)
$hardcodedPathHits = [];
foreach ($allPhpFiles as $rel => $abs) {
    $src = gt_read_file_safe($abs);
    if (preg_match('/(href|src|action|header\s*\([^)]*Location)\s*[^\n]*\/dental_clinic\//i', $src)) {
        $hardcodedPathHits[] = $rel;
    }
}
if (empty($hardcodedPathHits)) {
    $T->pass($G2, 'DEP-02', 'لا توجد مسارات /dental_clinic/ ثابتة (hardcoded)', 'متوافق مع النشر على دومين جذر مثل InfinityFree');
} else {
    $T->warn(
        $G2,
        'DEP-02',
        'تم العثور على مسارات /dental_clinic/ ثابتة قد تسبب 404 على InfinityFree',
        implode(', ', array_slice($hardcodedPathHits, 0, 12))
    );
}

// ============================================================================
// 3. PHP SYNTAX CHECK (PURE PHP - NO shell_exec REQUIRED)
// ============================================================================
$G3 = '3. فحص أخطاء Syntax في ملفات PHP';

if (empty($allPhpFiles)) {
    $T->skip($G3, 'SYN-01', 'لم يتم العثور على ملفات PHP لفحصها', "المسار: {$ROOT}");
} else {
    $syntaxErrors = [];
    foreach ($allPhpFiles as $rel => $abs) {
        $src = gt_read_file_safe($abs);
        if ($src === '') {
            continue;
        }
        try {
            if (defined('TOKEN_PARSE')) {
                token_get_all($src, TOKEN_PARSE);
            } else {
                token_get_all($src);
            }
        } catch (ParseError $e) {
            $syntaxErrors[] = "{$rel} (line {$e->getLine()}): {$e->getMessage()}";
        } catch (Throwable $e) {
            $syntaxErrors[] = "{$rel}: {$e->getMessage()}";
        }
    }
    if (empty($syntaxErrors)) {
        $T->pass($G3, 'SYN-01', 'جميع ملفات PHP خالية من أخطاء الـ Syntax', 'تم فحص ' . count($allPhpFiles) . ' ملف PHP');
    } else {
        $T->fail($G3, 'SYN-01', 'تم اكتشاف أخطاء Syntax في الكود', implode(' | ', $syntaxErrors));
    }
}

// ============================================================================
// 4. DATABASE CONNECTION & PDO CONFIGURATION
// ============================================================================
$G4 = '4. اتصال قاعدة البيانات وإعدادات PDO';

/** @var PDO|null $conn */
$conn = null;
$dbFile = gt_path_join($ROOT, 'config/database.php');
$dbLoaded = false;

if (!is_file($dbFile)) {
    $T->fail($G4, 'DB-01', 'ملف config/database.php غير موجود', $dbFile);
} else {
    ob_start();
    try {
        require_once $dbFile;
        $dbLoaded = true;
    } catch (Throwable $e) {
        $T->fail($G4, 'DB-01', 'فشل تحميل config/database.php أو الاتصال بقاعدة البيانات', $e->getMessage());
    }
    $strayOutput = trim((string)ob_get_clean());

    if ($dbLoaded) {
        if (isset($conn) && $conn instanceof PDO) {
            $T->pass($G4, 'DB-01', 'متغير $conn متصل بنجاح وهو كائن PDO');
        } elseif (isset($pdo) && $pdo instanceof PDO) {
            $conn = $pdo;
            $T->warn($G4, 'DB-01', 'تم الاتصال عبر $pdo بدلاً من $conn', 'تأكد أن جميع الملفات تستخدم نفس الاسم');
        } else {
            $T->fail($G4, 'DB-01', 'ملف config/database.php لم ينشئ كائن PDO باسم $conn', $strayOutput !== '' ? $strayOutput : '');
        }
    }
    if ($strayOutput !== '' && $conn instanceof PDO) {
        $T->warn($G4, 'DB-02', 'config/database.php يطبع نصاً عند التضمين', 'قد يكسر header(Location:) عند التحويل: ' . substr($strayOutput, 0, 100));
    }
}

$existingTables = [];
$dbName = '';
if ($conn instanceof PDO) {
    try {
        $errMode = $conn->getAttribute(PDO::ATTR_ERRMODE);
        if ($errMode === PDO::ERRMODE_EXCEPTION) {
            $T->pass($G4, 'DB-03', 'وضع أخطاء PDO مضبوط على ERRMODE_EXCEPTION');
        } else {
            $T->warn($G4, 'DB-03', 'وضع أخطاء PDO ليس ERRMODE_EXCEPTION', 'يُفضل تفعيله لاكتشاف الأخطاء بسرعة');
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }

        $emulate = $conn->getAttribute(PDO::ATTR_EMULATE_PREPARES);
        if ($emulate === false || $emulate === 0) {
            $T->pass($G4, 'DB-04', 'Prepared Statements أصلية مفعلة (EMULATE_PREPARES = false)');
        } else {
            $T->warn($G4, 'DB-04', 'ATTR_EMULATE_PREPARES مفعل (true)', 'يُفضل تعيينه إلى false لتعزيز أمان PDO');
        }

        $dbName = (string)$conn->query('SELECT DATABASE()')->fetchColumn();
        $stmtTables = $conn->query('SHOW TABLES');
        foreach ($stmtTables->fetchAll(PDO::FETCH_NUM) as $r) {
            $existingTables[] = strtolower((string)$r[0]);
        }
        $T->pass($G4, 'DB-05', 'تم جلب قائمة الجداول من قاعدة البيانات', "DB: {$dbName} | عدد الجداول: " . count($existingTables));
    } catch (Throwable $e) {
        $T->fail($G4, 'DB-05', 'فشل تنفيذ استعلام على قاعدة البيانات', $e->getMessage());
    }
} else {
    $T->skip($G4, 'DB-03', 'فحوصات PDO الإضافية متوقفة لعدم وجود اتصال DB');
}

// ============================================================================
// 5. SCHEMA, COLUMNS, ENUMS, ENGINE & FOREIGN KEYS (8 TABLES)
// ============================================================================
$G5 = '5. هيكل قاعدة البيانات (الجداول الـ 8 والعلاقات)';

$expectedTables = [
    'users',
    'patients',
    'doctors',
    'treatments',
    'doctor_availability',
    'treatment_plans',
    'appointments',
    'notifications',
];

$allTablesPresent = false;
if ($conn instanceof PDO && !empty($existingTables)) {
    $missingTables = [];
    foreach ($expectedTables as $tbl) {
        if (!gt_table_exists_in_list($existingTables, $tbl)) {
            $missingTables[] = $tbl;
        }
    }
    if (empty($missingTables)) {
        $allTablesPresent = true;
        $T->pass($G5, 'SCH-01', 'جميع جداول النظام الـ 8 موجودة', implode(', ', $expectedTables));
    } else {
        $T->fail($G5, 'SCH-01', 'جداول مفقودة في قاعدة البيانات', implode(', ', $missingTables));
    }

    // Check users columns & role ENUM
    if (gt_table_exists_in_list($existingTables, 'users')) {
        $uCols = gt_get_table_columns($conn, 'users');
        $reqUserCols = ['id', 'name', 'email', 'phone', 'role', 'password_hash'];
        $missUserCols = array_diff($reqUserCols, array_keys($uCols));
        if (empty($missUserCols)) {
            $T->pass($G5, 'SCH-02', 'أعمدة جدول users الأساسية مكتملة', implode(', ', $reqUserCols));
        } else {
            $T->fail($G5, 'SCH-02', 'أعمدة ناقصة في جدول users', implode(', ', $missUserCols));
        }

        if (isset($uCols['role'])) {
            $roleType = strtolower((string)$uCols['role']['Type']);
            $hasAllRoles = strpos($roleType, "'patient'") !== false
                && strpos($roleType, "'doctor'") !== false
                && strpos($roleType, "'admin'") !== false;
            if (strpos($roleType, 'enum(') === 0 && $hasAllRoles) {
                $T->pass($G5, 'SCH-03', 'عمود users.role من نوع ENUM ويشمل الأدوار الثلاثة', $uCols['role']['Type']);
            } else {
                $T->warn($G5, 'SCH-03', 'تعريف users.role غير متوقع', $uCols['role']['Type']);
            }
        }
    }

    // Check treatments columns
    if (gt_table_exists_in_list($existingTables, 'treatments')) {
        $tCols = gt_get_table_columns($conn, 'treatments');
        $reqTreatCols = ['name', 'description', 'session_count', 'interval_days', 'duration_minutes', 'price', 'is_active'];
        $missTreatCols = array_diff($reqTreatCols, array_keys($tCols));
        if (empty($missTreatCols)) {
            $T->pass($G5, 'SCH-04', 'أعمدة جدول treatments مكتملة', implode(', ', $reqTreatCols));
        } else {
            $T->fail($G5, 'SCH-04', 'أعمدة ناقصة في جدول treatments', implode(', ', $missTreatCols));
        }
    }

    // Check appointments status column
    if (gt_table_exists_in_list($existingTables, 'appointments')) {
        $aCols = gt_get_table_columns($conn, 'appointments');
        if (isset($aCols['status'])) {
            $T->pass($G5, 'SCH-05', 'عمود appointments.status موجود', $aCols['status']['Type']);
        } else {
            $T->fail($G5, 'SCH-05', 'عمود appointments.status غير موجود');
        }
    }

    // Check doctors.specialization & dob columns
    $detailNotes = [];
    if (gt_table_exists_in_list($existingTables, 'doctors')) {
        $dCols = gt_get_table_columns($conn, 'doctors');
        $detailNotes[] = 'doctors.specialization: ' . (isset($dCols['specialization']) ? 'OK' : 'MISSING');
    }
    if (gt_table_exists_in_list($existingTables, 'patients')) {
        $pCols = gt_get_table_columns($conn, 'patients');
        $detailNotes[] = 'patients.dob: ' . (isset($pCols['dob']) ? 'OK' : 'MISSING');
    }
    if (!empty($detailNotes)) {
        $hasMiss = strpos(implode(' ', $detailNotes), 'MISSING') !== false;
        if (!$hasMiss) {
            $T->pass($G5, 'SCH-06', 'أعمدة ملفات الأطباء والمرضى موجودة', implode(' | ', $detailNotes));
        } else {
            $T->warn($G5, 'SCH-06', 'تحقق من بعض الأعمدة التخصصية', implode(' | ', $detailNotes));
        }
    }

    // Check storage engines (InnoDB required for transactions & FKs)
    $nonInno = [];
    $stmtEng = $conn->query(
        'SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
    );
    foreach ($stmtEng->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if (gt_table_exists_in_list($expectedTables, $r['TABLE_NAME']) && strcasecmp((string)$r['ENGINE'], 'InnoDB') !== 0) {
            $nonInno[] = $r['TABLE_NAME'] . ' (' . $r['ENGINE'] . ')';
        }
    }
    if (empty($nonInno)) {
        $T->pass($G5, 'SCH-07', 'محرك التخزين لجميع الجداول هو InnoDB', 'يدعم الـ Transactions والـ Foreign Keys');
    } else {
        $T->fail($G5, 'SCH-07', 'جداول لا تستخدم InnoDB (الـ Transactions لن تعمل عليها!)', implode(', ', $nonInno));
    }

    // Check Foreign Keys
    $stmtFk = $conn->query(
        'SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
         FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL'
    );
    $fks = $stmtFk->fetchAll(PDO::FETCH_ASSOC);
    if (count($fks) >= 6) {
        $T->pass($G5, 'SCH-08', 'قيود Foreign Keys موجودة ومفعلة', 'عدد العلاقات: ' . count($fks));
    } elseif (count($fks) > 0) {
        $T->warn($G5, 'SCH-08', 'عدد الـ Foreign Keys أقل من المتوقع', 'عدد العلاقات: ' . count($fks));
    } else {
        $T->fail($G5, 'SCH-08', 'لا توجد Foreign Keys معرفة في قاعدة البيانات');
    }
} else {
    $T->skip($G5, 'SCH-01', 'تم تخطي فحص هيكل قاعدة البيانات لعدم توفر اتصال نشط');
}

// ============================================================================
// 6. SECURITY & STATIC CODE ANALYSIS
// ============================================================================
$G6 = '6. فحص الأمان ومنطق العمل داخل الكود (Static Analysis)';

$registerCode = gt_read_file_safe(gt_path_join($ROOT, 'auth/register.php'));
if ($registerCode !== '') {
    if (strpos($registerCode, 'password_hash') !== false) {
        $T->pass($G6, 'SEC-01', 'التسجيل يستخدم password_hash لتشفير كلمات المرور', 'auth/register.php');
    } else {
        $T->fail($G6, 'SEC-01', 'لم يتم العثور على password_hash في auth/register.php');
    }
    if (preg_match('/\b(md5|sha1)\s*\(/i', $registerCode)) {
        $T->fail($G6, 'SEC-02', 'استخدام دالة تجزئة ضعيفة (md5/sha1) في التسجيل', 'استخدم password_hash فقط');
    } else {
        $T->pass($G6, 'SEC-02', 'لا يوجد استخدام لـ md5 أو sha1 في auth/register.php');
    }
} else {
    $T->skip($G6, 'SEC-01', 'auth/register.php غير موجود للفحص');
}

$loginCode = gt_read_file_safe(gt_path_join($ROOT, 'auth/login.php'));
if ($loginCode !== '') {
    if (strpos($loginCode, 'password_verify') !== false) {
        $T->pass($G6, 'SEC-03', 'تسجيل الدخول يستخدم password_verify', 'auth/login.php');
    } else {
        $T->fail($G6, 'SEC-03', 'لم يتم العثور على password_verify في auth/login.php');
    }
} else {
    $T->skip($G6, 'SEC-03', 'auth/login.php غير موجود للفحص');
}

$logoutCode = gt_read_file_safe(gt_path_join($ROOT, 'auth/logout.php'));
if ($logoutCode !== '') {
    $hasUnset = strpos($logoutCode, 'session_unset') !== false || strpos($logoutCode, '$_SESSION = []') !== false;
    $hasDestroy = strpos($logoutCode, 'session_destroy') !== false;
    if ($hasUnset && $hasDestroy) {
        $T->pass($G6, 'SEC-04', 'تسجيل الخروج يمسح ويدمر الجلسة بشكل صحيح', 'session_unset + session_destroy');
    } else {
        $T->warn($G6, 'SEC-04', 'تحقق من تنظيف الجلسة الكامل في auth/logout.php', 'يفضل استخدام session_unset() و session_destroy() معاً');
    }
} else {
    $T->skip($G6, 'SEC-04', 'auth/logout.php غير موجود للفحص');
}

// RBAC check across protected directories
$protectedDirs = ['admin', 'doctor', 'patient'];
$missingGuard = [];
$checkedProtected = 0;
foreach ($protectedDirs as $dir) {
    foreach ($allPhpFiles as $rel => $abs) {
        if (strpos($rel, $dir . '/') !== 0) {
            continue;
        }
        $checkedProtected++;
        $src = gt_read_file_safe($abs);
        $hasGuard = (bool)preg_match('/(require_role|require_login|require_auth|current_user|\$_SESSION\s*\[|auth\.php|functions\.php)/i', $src);
        if (!$hasGuard) {
            $missingGuard[] = $rel;
        }
    }
}
if ($checkedProtected > 0 && empty($missingGuard)) {
    $T->pass($G6, 'SEC-05', 'جميع صفحات الأدوار المحمية تشير لفحص جلسة/صلاحيات', "تم فحص {$checkedProtected} صفحة");
} elseif ($checkedProtected > 0) {
    $T->warn($G6, 'SEC-05', 'صفحات داخل مجلدات الأدوار قد تفتقر لفحص RBAC صريح', implode(', ', $missingGuard));
} else {
    $T->skip($G6, 'SEC-05', 'لم يتم العثور على صفحات داخل admin/doctor/patient');
}

// SQL injection static scan
$sqlRiskFiles = [];
$preparedCount = 0;
foreach ($allPhpFiles as $rel => $abs) {
    $src = gt_read_file_safe($abs);
    if (strpos($src, '->prepare(') !== false) {
        $preparedCount++;
    }
    if (preg_match('/->query\s*\([^;]*\$_(GET|POST|REQUEST|COOKIE)\b/i', $src)) {
        $sqlRiskFiles[] = $rel;
    }
    if (preg_match('/->query\s*\(\s*"[^"]*\$[a-zA-Z_]/i', $src)) {
        $sqlRiskFiles[] = $rel . ' (variable in query string)';
    }
}
if (empty($sqlRiskFiles)) {
    $T->pass($G6, 'SEC-06', 'لا توجد استعلامات SQL خطرة مكشوفة عبر query() بمدخلات مباشرة', "ملفات تستخدم prepare(): {$preparedCount}");
} else {
    $T->fail($G6, 'SEC-06', 'احتمال SQL Injection: استعلامات query() تحتوي متغيرات/مدخلات', implode(', ', array_unique($sqlRiskFiles)));
}

// XSS escaping check
$xssRiskFiles = [];
$escapeCount = 0;
foreach ($allPhpFiles as $rel => $abs) {
    $src = gt_read_file_safe($abs);
    if (preg_match('/htmlspecialchars|htmlentities|\be\s*\(/i', $src)) {
        $escapeCount++;
    }
    if (preg_match('/echo\s+\$_(GET|POST|REQUEST)\s*\[/i', $src)) {
        $xssRiskFiles[] = $rel;
    }
}
if (empty($xssRiskFiles)) {
    $T->pass($G6, 'SEC-07', 'لا توجد طباعة مباشرة لـ $_GET/$_POST بدون تنقية', "ملفات تستخدم escaping: {$escapeCount}");
} else {
    $T->fail($G6, 'SEC-07', 'احتمال XSS: طباعة مباشرة لمدخلات المستخدم', implode(', ', $xssRiskFiles));
}

// Atomic transaction check in booking logic
$bookCode = gt_read_file_safe(gt_path_join($ROOT, 'patient/book_appointment.php'));
if ($bookCode !== '') {
    $hasTx = strpos($bookCode, 'beginTransaction') !== false
        && strpos($bookCode, 'commit') !== false
        && strpos($bookCode, 'rollBack') !== false;
    if ($hasTx) {
        $T->pass($G6, 'BIZ-01', 'حجز المواعيد يستخدم Transaction ذرية (Atomicity)', 'beginTransaction / commit / rollBack');
    } else {
        $T->warn($G6, 'BIZ-01', 'لم يُكتشف استخدام Transaction كامل داخل book_appointment.php', 'مهم جداً عند حجز عدة جلسات معاً');
    }
} else {
    $T->skip($G6, 'BIZ-01', 'patient/book_appointment.php غير موجود للفحص');
}

// 24-hour cancellation rule check
$cancelCode = gt_read_file_safe(gt_path_join($ROOT, 'patient/my_appointments.php'))
    . "\n" . gt_read_file_safe(gt_path_join($ROOT, 'includes/functions.php'));
if (preg_match('/(24|86400)/', $cancelCode)) {
    $T->pass($G6, 'BIZ-02', 'تم العثور على مرجع قاعدة الـ 24 ساعة لإلغاء الموعد', '24 ساعة / 86400 ثانية');
} else {
    $T->warn($G6, 'BIZ-02', 'لم يتم العثور صراحةً على شرط الـ 24 ساعة في my_appointments.php أو functions.php');
}

// ============================================================================
// 7. UNIT TESTS: HELPER FUNCTIONS & BUSINESS LOGIC
// ============================================================================
$G7 = '7. اختبارات الوحدات والمنطق (Unit Tests)';

$fnFile = gt_path_join($ROOT, 'includes/functions.php');
if (is_file($fnFile)) {
    ob_start();
    $fnOk = false;
    try {
        require_once $fnFile;
        $fnOk = true;
    } catch (Throwable $e) {
        $T->warn($G7, 'UNIT-01', 'تعذر تضمين includes/functions.php منفرداً', $e->getMessage());
    }
    ob_end_clean();

    if ($fnOk) {
        if (function_exists('current_user')) {
            $T->pass($G7, 'UNIT-01', 'الدالة المساعدة current_user() معرفة وتُحمّل بنجاح');
        } else {
            $T->warn($G7, 'UNIT-01', 'تم تحميل includes/functions.php لكن الدالة current_user() غير معرفة بهذا الاسم');
        }
    }
} else {
    $T->skip($G7, 'UNIT-01', 'includes/functions.php غير موجود');
}

// Password hashing & verify behavior
$samplePass = 'GoodSmile#2026!';
$hash = password_hash($samplePass, PASSWORD_DEFAULT);
if ($hash !== false && password_verify($samplePass, $hash) && !password_verify('WrongPass', $hash)) {
    $T->pass($G7, 'UNIT-02', 'اختبار password_hash و password_verify ناجح', 'خوارزمية: ' . password_get_info($hash)['algoName']);
} else {
    $T->fail($G7, 'UNIT-02', 'فشل اختبار تشفير والتحقق من كلمة المرور');
}

// XSS escaping test
$xssPayload = '<script>alert("xss")</script>';
$escaped = htmlspecialchars($xssPayload, ENT_QUOTES, 'UTF-8');
if (strpos($escaped, '<script>') === false && strpos($escaped, '&lt;script&gt;') !== false) {
    $T->pass($G7, 'UNIT-03', 'اختبار تنقية XSS باستخدام htmlspecialchars ناجح');
} else {
    $T->fail($G7, 'UNIT-03', 'فشل اختبار تنقية XSS');
}

// 24-hour cancellation rule math test
$now = new DateTimeImmutable('2026-12-23 12:00:00');
$canCancel = function (DateTimeImmutable $apptTime) use ($now): bool {
    return ($apptTime->getTimestamp() - $now->getTimestamp()) >= 86400;
};
$case25h = $canCancel($now->modify('+25 hours'));
$case24h = $canCancel($now->modify('+24 hours'));
$case23h = $canCancel($now->modify('+23 hours'));
$casePast = $canCancel($now->modify('-2 hours'));
if ($case25h === true && $case24h === true && $case23h === false && $casePast === false) {
    $T->pass($G7, 'UNIT-04', 'اختبار منطق قاعدة الإلغاء (24 ساعة)', '25س=مسموح | 24س=مسموح | 23س=مرفوض | ماضي=مرفوض');
} else {
    $T->fail($G7, 'UNIT-04', 'فشل اختبار حساب فارق الـ 24 ساعة');
}

// Multi-session treatment plan schedule math test
$sessionsCount = 3;
$intervalDays = 7;
$durationMinutes = 45;
$priceEgp = 1500.00;
$startDate = new DateTimeImmutable('2026-12-25 10:00:00');
$generatedDates = [];
for ($i = 0; $i < $sessionsCount; $i++) {
    $generatedDates[] = $startDate->modify('+' . ($i * $intervalDays) . ' days')->format('Y-m-d H:i');
}
$expectedDates = ['2026-12-25 10:00', '2027-01-01 10:00', '2027-01-08 10:00'];
$endTime = $startDate->modify('+' . $durationMinutes . ' minutes')->format('H:i');
if ($generatedDates === $expectedDates && $endTime === '10:45' && number_format($priceEgp, 2, '.', '') === '1500.00') {
    $T->pass($G7, 'UNIT-05', 'اختبار جدولة جلسات خطة العلاج وحساب السعر (EGP)', implode(' → ', $generatedDates));
} else {
    $T->fail($G7, 'UNIT-05', 'فشل اختبار حساب مواعيد الجلسات المتعددة');
}

// ============================================================================
// 8. TRANSACTIONAL DB CRUD, SECURITY & INTEGRITY TESTS (AUTO ROLLBACK!)
// ============================================================================
$G8 = '8. اختبارات قاعدة البيانات الفعلية (داخل Transaction مع Rollback تلقائي)';

if ($conn instanceof PDO && gt_table_exists_in_list($existingTables, 'users')) {
    $usersIsInno = gt_is_innodb_table($conn, 'users');
    if (!$usersIsInno) {
        $T->skip($G8, 'INT-01', 'تم تخطي اختبارات الكتابة لأن جدول users ليس InnoDB (حمايةً لبياناتك)');
    } else {
        $testEmail = '__automated_test_' . bin2hex(random_bytes(5)) . '@goodsmile.local';
        $testPassHash = password_hash('TestClinic!99', PASSWORD_DEFAULT);
        $insertedUserId = null;

        try {
            $conn->beginTransaction();

            // INT-01: SQL Injection resistance check via prepared statement
            $sqliPayload = "' OR '1'='1";
            $stmtSqli = $conn->prepare('SELECT id FROM users WHERE email = ?');
            $stmtSqli->execute([$sqliPayload]);
            $sqliRows = $stmtSqli->fetchAll(PDO::FETCH_ASSOC);
            if (count($sqliRows) === 0) {
                $T->pass($G8, 'INT-01', 'مقاومة SQL Injection عبر Prepared Statements', "الحمولة {$sqliPayload} أعادت 0 صفوف");
            } else {
                $T->fail($G8, 'INT-01', 'خطر SQL Injection!', 'الحمولة أعادت بيانات');
            }

            // INT-02: Insert & read user dynamically matching columns
            $uCols = gt_get_table_columns($conn, 'users');
            $userPayload = [];
            if (isset($uCols['name'])) $userPayload['name'] = 'Automated Test Patient';
            if (isset($uCols['email'])) $userPayload['email'] = $testEmail;
            if (isset($uCols['phone'])) $userPayload['phone'] = '01000000099';
            if (isset($uCols['role'])) $userPayload['role'] = 'patient';
            if (isset($uCols['password_hash'])) $userPayload['password_hash'] = $testPassHash;

            $missingReq = [];
            foreach ($uCols as $cName => $meta) {
                if (
                    $meta['Null'] === 'NO'
                    && $meta['Default'] === null
                    && stripos((string)$meta['Extra'], 'auto_increment') === false
                    && !array_key_exists($cName, $userPayload)
                ) {
                    $missingReq[] = $meta['Field'];
                }
            }

            if (empty($missingReq) && !empty($userPayload)) {
                $colsSql = implode(', ', array_map(function ($k) { return '`' . $k . '`'; }, array_keys($userPayload)));
                $phSql = implode(', ', array_fill(0, count($userPayload), '?'));
                $stmtIns = $conn->prepare("INSERT INTO users ({$colsSql}) VALUES ({$phSql})");
                $stmtIns->execute(array_values($userPayload));
                $insertedUserId = (int)$conn->lastInsertId();

                $stmtSel = $conn->prepare('SELECT id, email, role, password_hash FROM users WHERE id = ?');
                $stmtSel->execute([$insertedUserId]);
                $fetched = $stmtSel->fetch(PDO::FETCH_ASSOC);

                if (
                    $fetched
                    && $fetched['email'] === $testEmail
                    && $fetched['role'] === 'patient'
                    && password_verify('TestClinic!99', $fetched['password_hash'])
                ) {
                    $T->pass($G8, 'INT-02', 'اختبار INSERT/SELECT للمستخدم والتحقق من password_hash', "Test ID={$insertedUserId} (سيُحذف تلقائياً)");
                } else {
                    $T->fail($G8, 'INT-02', 'فشل التحقق من بيانات المستخدم المدخلة');
                }
            } else {
                $T->skip($G8, 'INT-02', 'تم تخطي إدخال مستخدم اختباري لوجود أعمدة إلزامية إضافية', implode(', ', $missingReq));
            }

            // INT-03: Unique email constraint check via SAVEPOINT
            if ($insertedUserId !== null) {
                $conn->exec('SAVEPOINT sp_dup_email');
                try {
                    $colsSql = implode(', ', array_map(function ($k) { return '`' . $k . '`'; }, array_keys($userPayload)));
                    $phSql = implode(', ', array_fill(0, count($userPayload), '?'));
                    $stmtDup = $conn->prepare("INSERT INTO users ({$colsSql}) VALUES ({$phSql})");
                    $stmtDup->execute(array_values($userPayload));
                    $conn->exec('ROLLBACK TO SAVEPOINT sp_dup_email');
                    $T->fail($G8, 'INT-03', 'تم قبول بريد إلكتروني مكرر!', 'أضف قيد UNIQUE على عمود users.email');
                } catch (PDOException $e) {
                    $conn->exec('ROLLBACK TO SAVEPOINT sp_dup_email');
                    $T->pass($G8, 'INT-03', 'قاعدة البيانات ترفض تكرار البريد الإلكتروني (UNIQUE)', 'Code: ' . $e->getCode());
                }
            } else {
                $T->skip($G8, 'INT-03', 'تم تخطي اختبار تكرار الإيميل (يعتمد على INT-02)');
            }

            // INT-04: Savepoint rollback atomicity proof
            if (gt_table_exists_in_list($existingTables, 'treatments') && gt_is_innodb_table($conn, 'treatments')) {
                $tCols = gt_get_table_columns($conn, 'treatments');
                $tPayload = [];
                if (isset($tCols['name'])) $tPayload['name'] = '__TEST_TX_TREATMENT__';
                if (isset($tCols['description'])) $tPayload['description'] = 'Rollback verification row';
                if (isset($tCols['session_count'])) $tPayload['session_count'] = 3;
                if (isset($tCols['interval_days'])) $tPayload['interval_days'] = 7;
                if (isset($tCols['duration_minutes'])) $tPayload['duration_minutes'] = 45;
                if (isset($tCols['price'])) $tPayload['price'] = 1500.00;
                if (isset($tCols['is_active'])) $tPayload['is_active'] = 1;

                $missT = [];
                foreach ($tCols as $cName => $meta) {
                    if (
                        $meta['Null'] === 'NO'
                        && $meta['Default'] === null
                        && stripos((string)$meta['Extra'], 'auto_increment') === false
                        && !array_key_exists($cName, $tPayload)
                    ) {
                        $missT[] = $meta['Field'];
                    }
                }

                if (empty($missT) && isset($tPayload['name'])) {
                    $conn->exec('SAVEPOINT sp_tx_atom');
                    $tColsSql = implode(', ', array_map(function ($k) { return '`' . $k . '`'; }, array_keys($tPayload)));
                    $tPhSql = implode(', ', array_fill(0, count($tPayload), '?'));
                    $stmtT = $conn->prepare("INSERT INTO treatments ({$tColsSql}) VALUES ({$tPhSql})");
                    $stmtT->execute(array_values($tPayload));
                    $conn->exec('ROLLBACK TO SAVEPOINT sp_tx_atom');

                    $stmtChk = $conn->prepare('SELECT COUNT(*) FROM treatments WHERE name = ?');
                    $stmtChk->execute(['__TEST_TX_TREATMENT__']);
                    $cnt = (int)$stmtChk->fetchColumn();
                    if ($cnt === 0) {
                        $T->pass($G8, 'INT-04', 'اختبار Transaction Rollback (Atomicity) في treatments ناجح', 'التراجع حذف السجل التجريبي فوراً');
                    } else {
                        $T->fail($G8, 'INT-04', 'فشل التراجع داخل Transaction في جدول treatments');
                    }
                } else {
                    $T->skip($G8, 'INT-04', 'تم تخطي اختبار treatments لوجود أعمدة إلزامية إضافية', implode(', ', $missT));
                }
            } else {
                $T->skip($G8, 'INT-04', 'جدول treatments غير متاح أو ليس InnoDB');
            }

            // INT-05: Foreign key enforcement test (patients -> users)
            if (gt_table_exists_in_list($existingTables, 'patients') && gt_is_innodb_table($conn, 'patients')) {
                $stmtFkChk = $conn->query(
                    "SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patients'
                       AND REFERENCED_TABLE_NAME = 'users' LIMIT 1"
                );
                $fkCol = $stmtFkChk->fetchColumn();
                if ($fkCol) {
                    $pCols = gt_get_table_columns($conn, 'patients');
                    $pColsData = [strtolower($fkCol) => 999999999];
                    foreach ($pCols as $cName => $meta) {
                        if (
                            !isset($pColsData[$cName])
                            && $meta['Null'] === 'NO'
                            && $meta['Default'] === null
                            && stripos((string)$meta['Extra'], 'auto_increment') === false
                        ) {
                            $type = strtolower((string)$meta['Type']);
                            if (strpos($type, 'int') !== false || strpos($type, 'decimal') !== false) {
                                $pColsData[$cName] = 1;
                            } elseif (strpos($type, 'date') !== false) {
                                $pColsData[$cName] = '2000-01-01';
                            } else {
                                $pColsData[$cName] = 'test';
                            }
                        }
                    }
                    $conn->exec('SAVEPOINT sp_fk_test');
                    try {
                        $pColsSql = implode(', ', array_map(function ($k) { return '`' . $k . '`'; }, array_keys($pColsData)));
                        $pPhSql = implode(', ', array_fill(0, count($pColsData), '?'));
                        $stmtFkIns = $conn->prepare("INSERT INTO patients ({$pColsSql}) VALUES ({$pPhSql})");
                        $stmtFkIns->execute(array_values($pColsData));
                        $conn->exec('ROLLBACK TO SAVEPOINT sp_fk_test');
                        $T->fail($G8, 'INT-05', 'تم قبول سجل مريض مرتبط بـ user_id غير موجود!');
                    } catch (PDOException $e) {
                        $conn->exec('ROLLBACK TO SAVEPOINT sp_fk_test');
                        $T->pass($G8, 'INT-05', 'قيد Foreign Key (patients → users) يمنع البيانات اليتيمة', 'Code: ' . $e->getCode());
                    }
                } else {
                    $T->skip($G8, 'INT-05', 'لم يُكتشف FK مباشر من patients إلى users');
                }
            } else {
                $T->skip($G8, 'INT-05', 'جدول patients غير متاح أو ليس InnoDB');
            }
        } catch (Throwable $e) {
            $T->fail($G8, 'INT-ERR', 'حدث خطأ أثناء الاختبارات التكاملية لقاعدة البيانات', $e->getMessage());
        } finally {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
        }

        // Verify cleanup after rollback
        try {
            $stmtVerify = $conn->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
            $stmtVerify->execute([$testEmail]);
            if ((int)$stmtVerify->fetchColumn() === 0) {
                $T->pass($G8, 'INT-06', 'تأكيد نظافة قاعدة البيانات بعد Rollback', 'صفر سجلات اختبار متبقية');
            } else {
                $T->fail($G8, 'INT-06', 'تحذير: السجل التجريبي ما زال موجوداً في جدول users!', $testEmail);
            }
        } catch (Throwable $e) {
            $T->warn($G8, 'INT-06', 'تعذر التحقق من نظافة جدول users بعد Rollback', $e->getMessage());
        }
    }
} else {
    $T->skip($G8, 'INT-01', 'تم تخطي اختبارات قاعدة البيانات الفعلية لعدم توفر اتصال أو جدول users');
}

// ============================================================================
// 9. OPTIONAL HTTP ENDPOINT SMOKE TESTS
// ============================================================================
$G9 = '9. اختبارات المسارات عبر HTTP (Smoke Tests)';

if (!$runHttp) {
    $T->skip(
        $G9,
        'HTTP-00',
        'اختبارات HTTP غير مفعّلة افتراضياً',
        $isCli ? 'شغّلها باستخدام: php run_tests.php --http' : 'افتح ?http=1 في الرابط لتشغيلها'
    );
} else {
    $publicRoutes = ['index.php', 'auth/login.php', 'auth/register.php'];
    foreach ($publicRoutes as $idx => $route) {
        $url = $baseUrl . '/' . $route;
        $res = gt_http_probe($url);
        $tid = sprintf('HTTP-%02d', $idx + 1);
        if ($res['code'] === 200) {
            $hasPhpFatal = (bool)preg_match('/(Fatal error|Parse error|Uncaught (PDO)?Exception)/i', $res['body']);
            if ($hasPhpFatal) {
                $T->fail($G9, $tid, "الصفحة {$route} أعادت 200 لكن تحتوي خطأ PHP", $url);
            } else {
                $T->pass($G9, $tid, "الصفحة العامة {$route} تعمل (HTTP 200)", $url);
            }
        } elseif ($res['code'] === 0) {
            $T->warn($G9, $tid, "تعذر الاتصال بـ {$route}", $res['error'] . " ({$url})");
        } else {
            $T->fail($G9, $tid, "الصفحة {$route} أعادت حالة غير متوقعة ({$res['code']})", $url . ($res['location'] ? " -> {$res['location']}" : ''));
        }
    }

    $protectedRoutes = [
        'admin/users.php',
        'admin/treatments.php',
        'doctor/appointments.php',
        'doctor/availability.php',
        'patient/book_appointment.php',
        'patient/my_appointments.php',
    ];
    foreach ($protectedRoutes as $idx => $route) {
        $url = $baseUrl . '/' . $route;
        $res = gt_http_probe($url);
        $tid = sprintf('HTTP-%02d', $idx + 4);
        if (in_array($res['code'], [301, 302, 303, 401, 403], true)) {
            $T->pass($G9, $tid, "حماية RBAC فعّالة على {$route} (HTTP {$res['code']})", $res['location'] ? "Redirect → {$res['location']}" : 'Blocked');
        } elseif ($res['code'] === 404) {
            $T->fail($G9, $tid, "خطأ 404: المسار {$route} غير موجود", $url);
        } elseif ($res['code'] === 200) {
            $T->fail($G9, $tid, "خطر أمني محتمل: {$route} أعادت HTTP 200 بدون تسجيل دخول!", 'تأكد من فحص الجلسة والصلاحية');
        } elseif ($res['code'] === 0) {
            $T->warn($G9, $tid, "تعذر اختبار {$route}", $res['error']);
        } else {
            $T->warn($G9, $tid, "استجابة غير متوقعة من {$route} (HTTP {$res['code']})", $url);
        }
    }
}

// ============================================================================
// OUTPUT RENDERING (CLI vs BROWSER HTML)
// ============================================================================
$elapsed = $T->elapsedMs();
$total = count($T->results);

if ($isCli) {
    $line = str_repeat('=', 72);
    echo "\n{$line}\n";
    echo " Good Smile Dental Clinic - Automated Test Report\n";
    echo " Root: {$ROOT}\n";
    echo " Time: " . date('Y-m-d H:i:s') . " ({$elapsed} ms)\n";
    echo "{$line}\n\n";

    $lastGroup = '';
    foreach ($T->results as $r) {
        if ($r['group'] !== $lastGroup) {
            $lastGroup = $r['group'];
            echo "\n[{$lastGroup}]\n";
        }
        $badge = str_pad($r['status'], 4, ' ');
        echo "  [{$badge}] {$r['id']} - {$r['name']}\n";
        if ($r['detail'] !== '') {
            echo "         {$r['detail']}\n";
        }
    }

    echo "\n{$line}\n";
    echo sprintf(
        " SUMMARY: Total=%d | PASS=%d | FAIL=%d | WARN=%d | SKIP=%d\n",
        $total,
        $T->counts['PASS'],
        $T->counts['FAIL'],
        $T->counts['WARN'],
        $T->counts['SKIP']
    );
    echo "{$line}\n\n";
    exit($T->counts['FAIL'] > 0 ? 1 : 0);
}

// HTML Output (RTL Arabic + Clean Palette)
header('Content-Type: text/html; charset=utf-8');
$groups = [];
foreach ($T->results as $r) {
    $groups[$r['group']][] = $r;
}
$passRate = $total > 0 ? (int)round(($T->counts['PASS'] / max(1, $T->counts['PASS'] + $T->counts['FAIL'])) * 100) : 0;
function gt_esc(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>نتائج اختبار كود Good Smile Dental Clinic</title>
<style>
  :root {
    --bg: #f4f7f8;
    --card: #ffffff;
    --text: #1b2a32;
    --muted: #5a6f7a;
    --border: #d9e2e7;
    --teal: #0f766e;
    --pass: #15803d; --pass-bg: #dcfce7;
    --fail: #b91c1c; --fail-bg: #fee2e2;
    --warn: #a16207; --warn-bg: #fef9c3;
    --skip: #475569; --skip-bg: #e2e8f0;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0; padding: 24px 16px 48px;
    background: var(--bg); color: var(--text);
    font-family: system-ui, -apple-system, "Segoe UI", Tahoma, sans-serif;
    line-height: 1.5;
  }
  .wrap { max-width: 1080px; margin: 0 auto; }
  .hero {
    background: #133c44; color: #fff; border-radius: 12px;
    padding: 20px 24px; margin-bottom: 18px;
  }
  .hero h1 { margin: 0 0 6px; font-size: 1.35rem; }
  .hero p { margin: 0; font-size: 0.9rem; color: #cde2e6; word-break: break-all; }
  .actions { margin-top: 14px; display: flex; gap: 10px; flex-wrap: wrap; }
  .btn {
    display: inline-block; text-decoration: none; font-size: 0.85rem;
    padding: 7px 14px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.28);
    color: #fff; background: rgba(255,255,255,0.08); cursor: pointer;
  }
  .btn:hover { background: rgba(255,255,255,0.18); }
  .btn-teal { background: var(--teal); border-color: var(--teal); }
  .kpis {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 12px; margin-bottom: 18px;
  }
  .kpi {
    background: var(--card); border: 1px solid var(--border);
    border-radius: 10px; padding: 14px 16px; text-align: center;
  }
  .kpi .num { font-size: 1.65rem; font-weight: 700; display: block; }
  .kpi .lbl { font-size: 0.82rem; color: var(--muted); }
  .kpi.pass .num { color: var(--pass); }
  .kpi.fail .num { color: var(--fail); }
  .kpi.warn .num { color: var(--warn); }
  .kpi.skip .num { color: var(--skip); }
  .filters { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
  .chip {
    padding: 6px 13px; border-radius: 999px; border: 1px solid var(--border);
    background: var(--card); color: var(--text); font-size: 0.83rem; cursor: pointer;
  }
  .chip.active { background: #133c44; color: #fff; border-color: #133c44; }
  .group {
    background: var(--card); border: 1px solid var(--border);
    border-radius: 12px; margin-bottom: 16px; overflow: hidden;
  }
  .group h2 {
    margin: 0; padding: 12px 16px; font-size: 0.98rem;
    background: #edf3f5; border-bottom: 1px solid var(--border); color: #133c44;
  }
  table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
  th, td { padding: 10px 12px; border-bottom: 1px solid var(--border); text-align: right; vertical-align: top; }
  tr:last-child td { border-bottom: 0; }
  .code { font-family: ui-monospace, SFMono-Regular, Consolas, monospace; direction: ltr; unicode-bidi: embed; font-size: 0.82rem; color: #334e5a; }
  .badge {
    display: inline-block; padding: 3px 9px; border-radius: 6px;
    font-size: 0.76rem; font-weight: 700; direction: ltr;
  }
  .b-PASS { background: var(--pass-bg); color: var(--pass); }
  .b-FAIL { background: var(--fail-bg); color: var(--fail); }
  .b-WARN { background: var(--warn-bg); color: var(--warn); }
  .b-SKIP { background: var(--skip-bg); color: var(--skip); }
  .note {
    margin-top: 20px; padding: 12px 16px; border-radius: 10px;
    background: #fff8e6; border: 1px solid #f0d78c; font-size: 0.85rem; color: #6c4d05;
  }
</style>
</head>
<body>
<div class="wrap">
  <div class="hero">
    <h1>تقرير الاختبار الآلي — Good Smile Dental Clinic</h1>
    <p>المسار المفحوص: <span class="code" style="color:#fff"><?= gt_esc($ROOT) ?></span> | الزمن: <?= $elapsed ?> ms | نسبة النجاح (Pass/Fail): <?= $passRate ?>%</p>
    <div class="actions">
      <a class="btn btn-teal" href="?http=1">تشغيل مع اختبارات HTTP للمسارات (?http=1)</a>
      <a class="btn" href="?">إعادة التشغيل العادي</a>
    </div>
  </div>

  <div class="kpis">
    <div class="kpi"><span class="num"><?= $total ?></span><span class="lbl">إجمالي الاختبارات</span></div>
    <div class="kpi pass"><span class="num"><?= $T->counts['PASS'] ?></span><span class="lbl">ناجح (PASS)</span></div>
    <div class="kpi fail"><span class="num"><?= $T->counts['FAIL'] ?></span><span class="lbl">فشل (FAIL)</span></div>
    <div class="kpi warn"><span class="num"><?= $T->counts['WARN'] ?></span><span class="lbl">تحذير (WARN)</span></div>
    <div class="kpi skip"><span class="num"><?= $T->counts['SKIP'] ?></span><span class="lbl">متخطّى (SKIP)</span></div>
  </div>

  <div class="filters">
    <button class="chip active" onclick="filterRows('ALL', this)">الكل (<?= $total ?>)</button>
    <button class="chip" onclick="filterRows('FAIL', this)">فشل فقط (<?= $T->counts['FAIL'] ?>)</button>
    <button class="chip" onclick="filterRows('WARN', this)">تحذيرات (<?= $T->counts['WARN'] ?>)</button>
    <button class="chip" onclick="filterRows('PASS', this)">ناجح (<?= $T->counts['PASS'] ?>)</button>
    <button class="chip" onclick="filterRows('SKIP', this)">متخطّى (<?= $T->counts['SKIP'] ?>)</button>
  </div>

  <?php foreach ($groups as $gName => $rows): ?>
    <div class="group">
      <h2><?= gt_esc($gName) ?></h2>
      <table>
        <thead>
          <tr>
            <th style="width:92px">الرمز</th>
            <th style="width:82px">الحالة</th>
            <th style="width:36%">الاختبار</th>
            <th>التفاصيل</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr data-status="<?= gt_esc($r['status']) ?>">
              <td class="code"><?= gt_esc($r['id']) ?></td>
              <td><span class="badge b-<?= gt_esc($r['status']) ?>"><?= gt_esc($r['status']) ?></span></td>
              <td><?= gt_esc($r['name']) ?></td>
              <td class="code" style="text-align:right; direction:rtl;"><?= gt_esc($r['detail']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endforeach; ?>

  <div class="note">
    <strong>تذكير أمني:</strong> جميع اختبارات الكتابة على قاعدة البيانات تُنفَّذ داخل <span class="code">Transaction</span> وتُلغى تلقائياً عبر <span class="code">rollBack()</span> حتى لا تتلوث بياناتك. وبعد الانتهاء من الاختبار محلياً على XAMPP، احذف ملف <span class="code">run_tests.php</span> قبل رفعه على الاستضافة الحية مثل InfinityFree.
  </div>
</div>
<script>
function filterRows(status, btn) {
  document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
  btn.classList.add('active');
  document.querySelectorAll('tbody tr').forEach(tr => {
    tr.style.display = (status === 'ALL' || tr.dataset.status === status) ? '' : 'none';
  });
  document.querySelectorAll('.group').forEach(g => {
    const anyVisible = Array.from(g.querySelectorAll('tbody tr')).some(tr => tr.style.display !== 'none');
    g.style.display = anyVisible ? '' : 'none';
  });
}
</script>
</body>
</html>
