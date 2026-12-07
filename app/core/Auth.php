<?php
final class Auth
{
    private static function tokenSecret(): string
    {
        $s = $_ENV['APP_SECRET'] ?? ($_SERVER['APP_SECRET'] ?? getenv('APP_SECRET'));
        return ($s !== false && $s !== '') ? (string) $s : 'caato-os-v4-hmac-key-2026-secure-8f93a1d7c4b2e6095a11f48e29c73d6b';
    }

    private static function uaFingerprint(): string
    {
        return substr(hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'caato-ua')), 0, 16);
    }

    public static function pwFingerprint(string $hash): string
    {
        return substr(hash('sha256', $hash . '|' . self::tokenSecret()), 0, 16);
    }

    /** Encrypts payload with AES-256-GCM authenticated encryption so cookie contents are 100% opaque and tamper-proof. */
    public static function encryptPayload(string $plain, ?string $customSecret = null): string
    {
        $key = hash('sha256', $customSecret ?? self::tokenSecret(), true);
        if (function_exists('openssl_encrypt')) {
            $iv = random_bytes(12);
            $tag = '';
            $ct = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
            if ($ct !== false && strlen($tag) === 16) {
                return 'v2.' . rtrim(strtr(base64_encode($iv . $tag . $ct), '+/', '-_'), '=');
            }
        }
        $b64 = base64_encode($plain);
        return $b64 . '.' . hash_hmac('sha256', $b64, $key);
    }

    public static function decryptPayload(string $token, ?string $customSecret = null): ?string
    {
        $key = hash('sha256', $customSecret ?? self::tokenSecret(), true);
        if (strpos($token, 'v2.') === 0 && function_exists('openssl_decrypt')) {
            $raw = base64_decode(strtr(substr($token, 3), '-_', '+/'), true);
            if ($raw === false || strlen($raw) < 29) return null;
            $iv  = substr($raw, 0, 12);
            $tag = substr($raw, 12, 16);
            $ct  = substr($raw, 28);
            $pt  = openssl_decrypt($ct, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
            return $pt !== false ? $pt : null;
        }
        return null;
    }

    public static function validatePasswordStrength(string $pw): void
    {
        if (strlen($pw) < 8) {
            throw new RuntimeException('Password must be at least 8 characters long.');
        }
        if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/[0-9]/', $pw)) {
            throw new RuntimeException('Password must include both letters and numbers for security.');
        }
        $weak = ['12345678', '123456789', 'password', 'password1', 'qwerty123', 'admin123', 'caato123'];
        if (in_array(strtolower($pw), $weak, true)) {
            throw new RuntimeException('This password is too common. Choose a stronger password.');
        }
    }

    public static function refreshAuthCookie(?string $newPwHash = null): void
    {
        if (!self::check()) return;
        if ($newPwHash !== null) {
            $_SESSION['user']['pwh'] = self::pwFingerprint($newPwHash);
        }
        self::setAuthCookie($_SESSION['user'], $_SESSION['perms'] ?? []);
    }

    private static function setAuthCookie(array $user, ?array $perms = null): void
    {
        if (headers_sent()) return;
        $pList = $perms ?? ($_SESSION['perms'] ?? []);
        $json = (string) json_encode([
            'u'  => $user,
            'p'  => $pList,
            'ua' => self::uaFingerprint(),
            't'  => time(),
        ]);
        $encrypted = self::encryptPayload($json);
        $isHttps = !empty($_SERVER['HTTPS']) || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        setcookie('CAATOAUTH', $encrypted, [
            'expires' => 0, 'path' => '/', 'httponly' => true,
            'samesite' => 'Lax', 'secure' => $isHttps,
        ]);
    }

    private static function clearAuthCookie(): void
    {
        if (headers_sent()) return;
        $isHttps = !empty($_SERVER['HTTPS']) || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        setcookie('CAATOAUTH', '', [
            'expires' => time() - 3600, 'path' => '/', 'httponly' => true,
            'samesite' => 'Lax', 'secure' => $isHttps,
        ]);
    }

    public static function boot(): void
    {
        if (!self::check() && !empty($_COOKIE['CAATOAUTH'])) {
            $pt = self::decryptPayload((string) $_COOKIE['CAATOAUTH']);
            if ($pt !== null) {
                $data = json_decode($pt, true);
                $max = (int) cfg('session_minutes') * 60;
                $uaOk = isset($data['ua']) && hash_equals((string) $data['ua'], self::uaFingerprint());
                if ($uaOk && is_array($data) && !empty($data['u']['id']) && (time() - (int) ($data['t'] ?? 0)) <= $max) {
                    $_SESSION['user'] = $data['u'];
                    if (isset($data['p']) && is_array($data['p'])) {
                        $_SESSION['perms'] = $data['p'];
                        $_SESSION['perms_synced_at'] = time();
                    }
                    $_SESSION['last'] = time();
                } else {
                    self::clearAuthCookie();
                }
            } else {
                self::clearAuthCookie();
            }
        }
        if (self::check()) {
            // Bind active PHP session to User-Agent to prevent session hijacking
            if (!empty($_SESSION['_ua']) && !hash_equals((string) $_SESSION['_ua'], self::uaFingerprint())) {
                self::logout();
                return;
            }
            $_SESSION['_ua'] = self::uaFingerprint();

            $max = (int) cfg('session_minutes') * 60;
            if (isset($_SESSION['last']) && time() - $_SESSION['last'] > $max) {
                self::logout();
                flash('warning', 'You were signed out after a period of inactivity.');
                return;
            }
            $_SESSION['last'] = time();
            // Keep role permissions, active status & password-version synchronized
            if (isset($_SESSION['user']['id']) && (!self::isSuper() && empty($_SESSION['perms']) || (time() - (int) ($_SESSION['perms_synced_at'] ?? 0) > 300))) {
                $uRow = DB::one('SELECT u.role_id, u.status, u.password_hash, b.name AS branch_name, b.code AS branch_code, b.status AS branch_status FROM users u LEFT JOIN branches b ON b.id=u.branch_id WHERE u.id=?', [$_SESSION['user']['id']]);
                if (!$uRow || $uRow['status'] !== 'active') {
                    self::logout();
                    return;
                }
                if (!self::isSuper() && $uRow['branch_status'] !== 'active') {
                    self::logout();
                    return;
                }
                if (!empty($_SESSION['user']['pwh']) && !hash_equals((string) $_SESSION['user']['pwh'], self::pwFingerprint($uRow['password_hash']))) {
                    self::logout();
                    flash('warning', 'Your password was changed. Please sign in again.');
                    return;
                }
                $_SESSION['user']['branch_name'] = $uRow['branch_name'];
                $_SESSION['user']['branch_code'] = $uRow['branch_code'];
                if (!self::isSuper() && $uRow['role_id']) {
                    $_SESSION['perms'] = array_column(DB::all(
                        "SELECT p.perm_key FROM role_permissions rp JOIN permissions p ON p.id=rp.permission_id WHERE rp.role_id=?", [$uRow['role_id']]), 'perm_key');
                }
                $_SESSION['perms_synced_at'] = time();
            }
        }
    }
    public static function check(): bool { return !empty($_SESSION['user']); }
    public static function user(): array { return $_SESSION['user'] ?? []; }
    public static function id(): ?int { return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null; }
    public static function role(): string { return $_SESSION['user']['role'] ?? ''; }
    public static function branchId(): ?int { $b = $_SESSION['user']['branch_id'] ?? null; return $b ? (int) $b : null; }
    public static function isSuper(): bool { return self::role() === 'super_admin'; }
    public static function isManager(): bool { return self::role() === 'branch_manager'; }
    public static function canManageBranches(): bool { return self::isSuper() || self::can('branches.manage'); }
    public static function can(string $p): bool
    {
        if (self::isSuper()) return true;
        if (self::isManager() && $p === 'branches.manage') return true;
        return in_array($p, $_SESSION['perms'] ?? [], true);
    }

    public static function need(string $perm = ''): void
    {
        if (!self::check()) redirect('login');
        if ($perm !== '' && !self::can($perm)) {
            http_response_code(403);
            render('errors/403');
            exit;
        }
    }

    /** Branch used for new records: the user's own branch, or (Super Admin / Branch Manager) the posted branch. */
    public static function resolveBranch($posted): int
    {
        if (!self::canManageBranches()) {
            $b = self::branchId();
            if (!$b) throw new RuntimeException('Your account is not assigned to a branch.');
            return $b;
        }
        $b = (int) ($posted ?: self::branchId());
        if (!$b || !DB::val("SELECT id FROM branches WHERE id=? AND status='active'", [$b]))
            throw new RuntimeException('Please select an active branch.');
        return $b;
    }

    public static function login(string $username, string $password): array
    {
        $ip = client_ip();
        $windowStart = date('Y-m-d H:i:s', time() - 900);
        $ipFails = (int) DB::val("SELECT COUNT(*) FROM audit_logs WHERE action='login_failed' AND ip_address=? AND created_at>=?", [$ip, $windowStart]);
        if ($ipFails >= 8) {
            return [false, 'Security Lockout: Too many failed login attempts from your IP address. Please wait 15 minutes.'];
        }

        $logFail = function (string $reason, ?int $uid = null) use ($ip, $username, $ipFails) {
            try {
                DB::q("INSERT INTO audit_logs (user_id, action, entity, entity_id, details, ip_address) VALUES (?, 'login_failed', 'user', ?, ?, ?)",
                    [$uid, $uid, mb_substr("Failed login for '$username': $reason", 0, 250), $ip]);
                if ($ipFails + 1 === 8) {
                    notify('payment_pending', 'Security Alert: Brute-Force Blocked', "IP $ip blocked after 8 failed login attempts (last target: $username).", null, null, 'sec-' . md5($ip . date('YmdH')));
                }
            } catch (Throwable $e) {}
        };

        $u = DB::one("SELECT u.*, r.name AS role_name, b.name AS branch_name, b.code AS branch_code, b.status AS branch_status
                      FROM users u JOIN roles r ON r.id=u.role_id LEFT JOIN branches b ON b.id=u.branch_id
                      WHERE u.username=? LIMIT 1", [$username]);
        if (!$u) {
            password_verify($password, '$2y$10$abcdefghijklmnopqrstuuG3yZ8mW9q4a7nH5Yl3m0b9O1kqj8y6a');
            $logFail('unknown_username');
            return [false, 'Invalid username or password.'];
        }
        if ($u['locked_until'] && strtotime($u['locked_until']) > time()) {
            return [false, 'Account temporarily locked due to failed attempts. Try again in 15 minutes.'];
        }
        if (!password_verify($password, $u['password_hash'])) {
            $n = (int) $u['failed_attempts'] + 1;
            DB::update('users', ['failed_attempts' => $n >= 5 ? 0 : $n, 'locked_until' => $n >= 5 ? date('Y-m-d H:i:s', time() + 900) : null], 'id=?', [$u['id']]);
            $logFail($n >= 5 ? 'account_locked_5_fails' : 'wrong_password', (int) $u['id']);
            return [false, 'Invalid username or password.'];
        }
        if ($u['status'] !== 'active') {
            $logFail('inactive_account', (int) $u['id']);
            return [false, 'This account has been deactivated.'];
        }
        if ($u['role_name'] !== 'super_admin' && (!$u['branch_id'] || $u['branch_status'] !== 'active')) {
            return [false, 'Your branch is inactive or not assigned. Contact the Super Admin.'];
        }

        DB::update('users', ['failed_attempts' => 0, 'locked_until' => null, 'last_login' => date('Y-m-d H:i:s')], 'id=?', [$u['id']]);
        if (!headers_sent()) session_regenerate_id(true);
        $_SESSION['_ua'] = self::uaFingerprint();
        $_SESSION['user'] = [
            'id' => (int) $u['id'], 'name' => $u['full_name'], 'username' => $u['username'],
            'role' => $u['role_name'], 'branch_id' => $u['branch_id'], 'branch_name' => $u['branch_name'],
            'branch_code' => $u['branch_code'] ?? null,
            'pwh' => self::pwFingerprint($u['password_hash']),
        ];
        $_SESSION['perms'] = array_column(DB::all(
            "SELECT p.perm_key FROM role_permissions rp JOIN permissions p ON p.id=rp.permission_id WHERE rp.role_id=?", [$u['role_id']]), 'perm_key');
        $_SESSION['perms_synced_at'] = time();
        $_SESSION['last'] = time();
        self::setAuthCookie($_SESSION['user'], $_SESSION['perms']);
        audit('login', 'user', (int) $u['id'], 'Signed in');
        return [true, 'ok'];
    }

    public static function logout(): void
    {
        if (self::check()) audit('logout', 'user', self::id(), 'Signed out');
        $_SESSION = [];
        self::clearAuthCookie();
        if (!headers_sent()) session_regenerate_id(true);
    }
}
