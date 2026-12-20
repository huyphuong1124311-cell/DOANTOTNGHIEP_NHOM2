<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('HAPA_MART_SESSION');
    session_start();
}

const DB_HOST = '127.0.0.1';
const DB_NAME = 'hapa_mart';
const DB_USER = 'root';
const DB_PASS = '';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Không kết nối được MySQL. Hãy bật MySQL trong XAMPP và import hapa_mart_new_fixed.sql.']);
    exit;
}

function jsonResponse(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function requireAdmin(): void {
    if (empty($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
        jsonResponse(['ok' => false, 'error' => 'Bạn cần đăng nhập bằng tài khoản Admin.'], 403);
    }
}
function requestData(): array {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : $_POST;
}
function isStrongPassword(string $password): bool {
    return strlen($password) >= 8 && preg_match('/[A-Z]/', $password) && preg_match('/[^a-zA-Z0-9]/', $password);
}
function ensureDefaultAdmin(PDO $pdo): void {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare("INSERT INTO users (name, phone, email, address, role, password_hash) VALUES (?, ?, ?, ?, 'admin', ?)");
        $stmt->execute(['Quản trị viên HAPA', '', 'admin@hapamart.vn', 'HAPA MART', password_hash('Admin@12345', PASSWORD_DEFAULT)]);
    }
}
try { ensureDefaultAdmin($pdo); } catch (Throwable $e) { /* API reports schema errors at the action level. */ }
