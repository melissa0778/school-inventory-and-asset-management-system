<?php
/**
 * functions.php
 * -----------------------------------------------------------
 * Shared helper functions used across the back_end/ files.
 * -----------------------------------------------------------
 */

require_once __DIR__ . '/config.php';

// ============================================================
// 1. RESPONSE HELPERS
// ============================================================

/**
 * Send a JSON response and stop execution.
 */
function jsonResponse($data, int $status = 200): void
{
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Shorthand for a success response.
 *   ok(['user' => $user]);
 */
function ok($data = null, string $message = 'OK'): void
{
    jsonResponse([
        'success' => true,
        'message' => $message,
        'data'    => $data,
    ], 200);
}

/**
 * Shorthand for an error response.
 *   fail('Asset not found', 404);
 */
function fail(string $message, int $status = 400, $extra = null): void
{
    $payload = [
        'success' => false,
        'error'   => $message,
    ];
    if ($extra !== null) {
        $payload['details'] = $extra;
    }
    jsonResponse($payload, $status);
}

// ============================================================
// 2. INPUT HELPERS
// ============================================================

/**
 * Read the request body. Handles JSON, form-encoded, or empty.
 * Returns an associative array.
 */
function getInput(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    // JSON body
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    // Form-encoded (application/x-www-form-urlencoded or multipart)
    if (!empty($_POST)) {
        return $_POST;
    }

    // Fallback: try raw JSON even without the header
    $raw = file_get_contents('php://input');
    if ($raw !== '' && $raw !== false) {
        $data = json_decode($raw, true);
        if (is_array($data)) return $data;
    }

    return [];
}

/**
 * Get a value from the request, with a default fallback.
 */
function input(string $key, $default = null)
{
    $data = getInput();
    return $data[$key] ?? $default;
}

// ============================================================
// 3. SESSION / AUTH HELPERS
// ============================================================

/**
 * Start a PHP session if one isn't already active.
 */
function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function csrfToken(): string
{
    startSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validCsrfToken(?string $token): bool
{
    startSession();
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function validUsername(string $username): bool
{
    return preg_match('/^[a-zA-Z0-9._-]{3,50}$/D', $username) === 1;
}

function validFullName(string $name): bool
{
    $characterCount = preg_match_all('/./us', $name, $matches);
    return $characterCount !== false && $characterCount <= 100
        && preg_match("/^[\\p{L}\\p{M}]+(?:[ .'-][\\p{L}\\p{M}]+)*$/uD", $name) === 1;
}

function validEmailAddress(string $email): bool
{
    return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validPhoneNumber(string $phone): bool
{
    if (strlen($phone) > 30 || preg_match('/^\\+?[0-9](?:[0-9(). -]*[0-9])?$/D', $phone) !== 1) {
        return false;
    }
    $digits = preg_replace('/\\D/', '', $phone);
    return strlen($digits) >= 7 && strlen($digits) <= 15;
}

function validNewPassword(string $password): bool
{
    return preg_match('/^(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]{6,12}$/D', $password) === 1;
}

/**
 * Return the currently logged-in user from the session, or null.
 */
function currentUser(): ?array
{
    startSession();
    return $_SESSION['user'] ?? null;
}

/**
 * Abort the request if no one is logged in.
 * Use inside API endpoints that require authentication.
 */
function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        fail('Not authenticated. Please log in.', 401);
    }
    return $user;
}

/**
 * Abort the request unless the user has one of the given roles.
 *   requireRole('Administrator', 'Bursar');
 */
function requireRole(string ...$roles): array
{
    $user = requireLogin();
    if (!in_array($user['role'] ?? '', $roles, true)) {
        fail('Forbidden: insufficient privileges.', 403);
    }
    return $user;
}

// ============================================================
// 4. AUDIT LOG
// ============================================================

/**
 * Write an entry to the audit_log table.
 *
 * @param string      $action    e.g. 'INSERT', 'UPDATE', 'DELETE', 'LOGIN'
 * @param string      $table     e.g. 'assets'
 * @param string|null $recordId  primary key of the affected record (as string)
 * @param string|null $details   free-text description or JSON of changes
 */
function logAction(string $action, string $table, $recordId = null, $details = null): void
{
    try {
        $conn = db();
        $userId = currentUser()['user_id'] ?? null;

        $stmt = $conn->prepare(
            'INSERT INTO audit_log (user_id, action, table_affected, record_id, details)
             VALUES (?, ?, ?, ?, ?)'
        );
        $recordIdStr = $recordId !== null ? (string)$recordId : null;
        $stmt->bind_param('issss', $userId, $action, $table, $recordIdStr, $details);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
        // Never let audit logging break the main request
        error_log('audit_log failed: ' . $e->getMessage());
    }
}

// ============================================================
// 5. MISC HELPERS
// ============================================================

/**
 * Sanitise a string for output (strip tags, trim whitespace).
 */
function clean(?string $value): ?string
{
    if ($value === null) return null;
    return trim(strip_tags($value));
}

/**
 * Send CORS headers so the React Native app / a browser
 * from another origin can call this API.
 */
function sendCorsHeaders(): void
{
    global $APP_ALLOWED_ORIGINS;

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $originHost = $origin !== '' ? strtolower((string) parse_url($origin, PHP_URL_HOST)) : '';
    $apiHost = strtolower((string) parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));
    $sameHost = $originHost !== '' && $originHost === $apiHost;

    if ($origin === '') {
        header('Access-Control-Allow-Origin: *');
    } elseif (in_array($origin, $APP_ALLOWED_ORIGINS, true) || $sameHost) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');
    }
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Access-Control-Max-Age: 86400');
}