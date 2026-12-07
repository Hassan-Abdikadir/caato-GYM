<?php
Auth::need('settings.manage');

/** Encrypts raw bytes with PBKDF2-HMAC-SHA256 (100,000 iterations) + AES-256-GCM */
function caato_vault_encrypt(string $jsonPayload, string $passphrase): string
{
    $compressed = function_exists('gzcompress') ? gzcompress($jsonPayload, 9) : $jsonPayload;
    $salt = random_bytes(16);
    $iv   = random_bytes(12);
    $key  = hash_pbkdf2('sha256', $passphrase, $salt, 100000, 32, true);
    $tag  = '';
    $ct   = openssl_encrypt((string) $compressed, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'CAATOBAK2', 16);
    if ($ct === false || strlen($tag) !== 16) {
        throw new RuntimeException('AES-256-GCM encryption failed.');
    }
    return 'CAATOBAK2.' . base64_encode($salt . $iv . $tag . $ct);
}

/** Decrypts and authenticates a CAATOBAK2 vault file using AES-256-GCM */
function caato_vault_decrypt(string $fileContents, string $passphrase): array
{
    $fileContents = trim($fileContents);
    if (strpos($fileContents, 'CAATOBAK2.') !== 0) {
        throw new RuntimeException('Invalid backup file format (Expected CAATOBAK2 encrypted vault).');
    }
    $raw = base64_decode(substr($fileContents, 10), true);
    if ($raw === false || strlen($raw) < 45) {
        throw new RuntimeException('Corrupted encrypted backup file.');
    }
    $salt = substr($raw, 0, 16);
    $iv   = substr($raw, 16, 12);
    $tag  = substr($raw, 28, 16);
    $ct   = substr($raw, 44);
    $key  = hash_pbkdf2('sha256', $passphrase, $salt, 100000, 32, true);
    $comp = openssl_decrypt($ct, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'CAATOBAK2');
    if ($comp === false) {
        throw new RuntimeException('Decryption failed: Wrong Backup Encryption Passphrase or file was tampered with.');
    }
    $json = function_exists('gzuncompress') ? @gzuncompress($comp) : $comp;
    if ($json === false) $json = $comp;
    $data = json_decode((string) $json, true);
    if (!is_array($data) || empty($data['tables']) || !is_array($data['tables'])) {
        throw new RuntimeException('Decrypted payload is not a valid CAATO database snapshot.');
    }
    return $data;
}

/** Ordered table list respecting foreign key hierarchy */
function caato_all_tables(): array
{
    if (DB::isSqlite()) {
        return array_column(DB::all("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name"), 'name');
    }
    return array_column(DB::all('SHOW TABLES'), array_key_first(DB::one('SHOW TABLES') ?: ['t' => 't']));
}

$verifyResult = null;

if (is_post()) {
    try {
        // Re-authenticate current Super Admin password before any sensitive backup export or restore!
        $adminPw = (string) ($_POST['admin_password'] ?? '');
        $me = DB::one('SELECT password_hash FROM users WHERE id=?', [Auth::id()]);
        if (!$me || !password_verify($adminPw, $me['password_hash'])) {
            throw new RuntimeException('Security Verification Failed: Your current Admin password is incorrect.');
        }

        $act = req('action');

        if ($act === 'download_encrypted') {
            $passphrase = (string) ($_POST['vault_passphrase'] ?? '');
            if (strlen($passphrase) < 8) {
                throw new RuntimeException('Backup Encryption Passphrase must be at least 8 characters.');
            }
            $tables = caato_all_tables();
            $dump = [
                'version'    => 'CAATO-OS-v4.3',
                'created_at' => date('c'),
                'created_by' => Auth::user()['username'] ?? 'admin',
                'gym_name'   => setting('gym_name', 'CAATO FITNESS GYM'),
                'schemas'    => [],
                'tables'     => [],
            ];
            foreach ($tables as $t) {
                if (!DB::isSqlite()) {
                    $cr = DB::q("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM);
                    $dump['schemas'][$t] = $cr[1] ?? '';
                }
                $dump['tables'][$t] = DB::all("SELECT * FROM `$t`");
            }
            $encryptedBlob = caato_vault_encrypt((string) json_encode($dump, JSON_UNESCAPED_UNICODE), $passphrase);
            set_setting('last_backup_at', date('Y-m-d H:i:s'));
            set_setting('last_backup_type', 'AES-256-GCM Encrypted Vault (.caatobak)');
            audit('backup_export_encrypted', 'backup', null, 'Downloaded AES-256-GCM encrypted backup (' . count($tables) . ' tables)');

            $fname = 'caato_gym_vault_' . date('Ymd_His') . '.caatobak';
            while (ob_get_level() > 0) @ob_end_clean();
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $fname . '"');
            header('Content-Length: ' . strlen($encryptedBlob));
            header('Cache-Control: no-store');
            echo $encryptedBlob;
            exit;
        }

        if ($act === 'download_sql') {
            $pdo = DB::pdo();
            $tables = caato_all_tables();
            $sql = "-- ===================================================================\n"
                 . "-- CAATO FITNESS GYM OS v4.3 — Full Database Backup\n"
                 . "-- Generated: " . date('c') . " by " . (Auth::user()['username'] ?? 'admin') . "\n"
                 . "-- ===================================================================\n"
                 . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

            foreach ($tables as $t) {
                $sql .= "-- Table: `$t`\nDROP TABLE IF EXISTS `$t`;\n";
                if (!DB::isSqlite()) {
                    $cr = DB::q("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM);
                    $sql .= ($cr[1] ?? '') . ";\n";
                }
                $rows = DB::all("SELECT * FROM `$t`");
                if ($rows) {
                    $cols = implode(',', array_map(fn($c) => "`$c`", array_keys($rows[0])));
                    foreach (array_chunk($rows, 50) as $chunk) {
                        $tuples = [];
                        foreach ($chunk as $r) {
                            $vals = [];
                            foreach ($r as $v) {
                                if ($v === null) $vals[] = 'NULL';
                                elseif (is_int($v) || is_float($v)) $vals[] = (string) $v;
                                else $vals[] = $pdo->quote((string) $v);
                            }
                            $tuples[] = '(' . implode(',', $vals) . ')';
                        }
                        $sql .= "INSERT INTO `$t` ($cols) VALUES\n" . implode(",\n", $tuples) . ";\n";
                    }
                }
                $sql .= "\n";
            }
            $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";

            set_setting('last_backup_at', date('Y-m-d H:i:s'));
            set_setting('last_backup_type', 'Full SQL Dump (.sql)');
            audit('backup_export_sql', 'backup', null, 'Downloaded full SQL backup (' . count($tables) . ' tables)');

            $fname = 'caato_gym_backup_' . date('Ymd_His') . '.sql';
            while (ob_get_level() > 0) @ob_end_clean();
            header('Content-Type: application/sql; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $fname . '"');
            header('Content-Length: ' . strlen($sql));
            header('Cache-Control: no-store');
            echo $sql;
            exit;
        }

        if ($act === 'verify_or_restore') {
            $mode = req('restore_mode', 'verify');
            $passphrase = (string) ($_POST['vault_passphrase'] ?? '');
            $f = $_FILES['backup_file'] ?? [];
            if (empty($f['tmp_name']) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Please choose a .caatobak encrypted backup file.');
            }
            $rawContent = (string) file_get_contents($f['tmp_name']);
            $snapshot = caato_vault_decrypt($rawContent, $passphrase);

            $summary = [];
            $totalRows = 0;
            foreach ($snapshot['tables'] as $tbl => $tRows) {
                $cnt = is_array($tRows) ? count($tRows) : 0;
                $summary[$tbl] = $cnt;
                $totalRows += $cnt;
            }

            if ($mode === 'verify') {
                $verifyResult = [
                    'created_at' => $snapshot['created_at'] ?? 'Unknown',
                    'created_by' => $snapshot['created_by'] ?? 'Unknown',
                    'gym_name'   => $snapshot['gym_name'] ?? 'CAATO FITNESS GYM',
                    'version'    => $snapshot['version'] ?? 'v4',
                    'tables'     => $summary,
                    'total_rows' => $totalRows,
                ];
                audit('backup_verify', 'backup', null, "Verified .caatobak integrity (" . count($summary) . " tables, $totalRows rows)");
                flash('success', "Backup Verified: AES-256-GCM signature valid! Contains " . count($summary) . " tables ($totalRows total records).");
            } elseif ($mode === 'restore') {
                if (req('confirm_word') !== 'RESTORE_DATABASE') {
                    throw new RuntimeException('Type RESTORE_DATABASE in capital letters to confirm full database restore.');
                }
                $pdo = DB::pdo();
                if (!DB::isSqlite()) $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
                try {
                    foreach ($snapshot['tables'] as $tbl => $tRows) {
                        $safeTbl = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $tbl);
                        if ($safeTbl === '') continue;
                        if (!empty($snapshot['schemas'][$safeTbl]) && !DB::isSqlite()) {
                            $pdo->exec("DROP TABLE IF EXISTS `$safeTbl`");
                            $pdo->exec($snapshot['schemas'][$safeTbl]);
                        } else {
                            $pdo->exec("DELETE FROM `$safeTbl`");
                        }
                        if (!empty($tRows) && is_array($tRows)) {
                            $cols = array_keys($tRows[0]);
                            $colList = implode(',', array_map(fn($c) => "`$c`", $cols));
                            $rowPh = '(' . implode(',', array_fill(0, count($cols), '?')) . ')';
                            foreach (array_chunk($tRows, 50) as $chunk) {
                                $allPh = implode(',', array_fill(0, count($chunk), $rowPh));
                                $vals = [];
                                foreach ($chunk as $r) foreach ($cols as $c) $vals[] = $r[$c] ?? null;
                                $st = $pdo->prepare("INSERT INTO `$safeTbl` ($colList) VALUES $allPh");
                                $st->execute($vals);
                            }
                        }
                    }
                } finally {
                    if (!DB::isSqlite()) $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
                }
                DB::cacheClear();
                set_setting('last_backup_at', date('Y-m-d H:i:s'));
                audit('backup_restore', 'backup', null, "Restored database from .caatobak ($totalRows rows across " . count($summary) . " tables)");
                flash('success', "Database successfully restored ($totalRows records across " . count($summary) . " tables)!");
                redirect('backups');
            }
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
}

// Gather live table inventory & security telemetry in a single combined query
$tables = caato_all_tables();
$inventory = [];
$grandTotalRows = 0;
if ($tables) {
    $unions = array_map(fn($t) => "SELECT " . DB::pdo()->quote($t) . " AS tbl, COUNT(*) AS cnt FROM `$t`", $tables);
    foreach (DB::all(implode(' UNION ALL ', $unions)) as $ir) {
        $c = (int) $ir['cnt'];
        $inventory[] = ['table' => $ir['tbl'], 'rows' => $c];
        $grandTotalRows += $c;
    }
}
$secRow = DB::one("SELECT COUNT(*) AS fails, COUNT(DISTINCT ip_address) AS ips FROM audit_logs WHERE action='login_failed' AND created_at >= ?", [date('Y-m-d H:i:s', time() - 86400)]) ?: [];
$blockedIps24h = (int) ($secRow['ips'] ?? 0);
$failedLogins24h = (int) ($secRow['fails'] ?? 0);

render('backups', [
    'pageTitle'       => 'Security & Encrypted Backup Vault',
    'inventory'       => $inventory,
    'grandTotalRows'  => $grandTotalRows,
    'verifyResult'    => $verifyResult,
    'lastBackupAt'    => setting('last_backup_at'),
    'lastBackupType'  => setting('last_backup_type', 'None yet'),
    'failedLogins24h' => $failedLogins24h,
    'blockedIps24h'   => $blockedIps24h,
]);
