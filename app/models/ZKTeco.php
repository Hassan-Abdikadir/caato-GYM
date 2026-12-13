<?php
/**
 * ZKTeco ADMS / iClock Cloud Push Engine
 * Manages physical ZKTeco biometric door terminals across all branches:
 * - Auto-syncs enrolled fingerprints from 1 branch to ALL active branch devices
 * - Blocks expired/unpaid members (TZ=0) WITHOUT deleting their fingerprint template
 * - Re-enables door access (TZ=1) across all branches the instant payment is recorded
 */
final class ZKTeco
{
    public static function deviceBySn(string $sn, ?string $ip = null): ?array
    {
        $sn = strtoupper(trim($sn));
        if ($sn === '') return null;
        $dev = DB::one("SELECT * FROM biometric_devices WHERE UPPER(sn)=? LIMIT 1", [$sn]);
        if ($dev) {
            DB::q("UPDATE biometric_devices SET last_seen=NOW(), ip_address=COALESCE(?, ip_address) WHERE id=?", [$ip, $dev['id']]);
        }
        return $dev;
    }

    public static function queueCommand(string $sn, string $cmd): int
    {
        return DB::insert('device_commands', [
            'device_sn' => $sn,
            'cmd'       => $cmd,
            'status'    => 'pending',
        ]);
    }

    /** Queues an instant remote door unlock command for a ZKTeco terminal */
    public static function unlockDoor(string $sn): int
    {
        return self::queueCommand($sn, 'AC_UNLOCK');
    }

    /** Builds USERINFO and optional FINGERTMP ADMS commands for a customer */
    private static function memberCommands(int $customerId): array
    {
        $c = Customer::find($customerId);
        if (!$c) return [];

        [$allowed] = Membership::access($c);
        $pin  = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($c['fingerprint_id'] ?: $c['customer_code']));
        $name = preg_replace('/[\r\n\t]/', ' ', mb_substr((string) $c['full_name'], 0, 24));
        $tz   = $allowed ? '0000000100000000' : '0000000000000000';
        $grp  = $allowed ? '1' : '0';

        $cmds = ["DATA UPDATE USERINFO PIN={$pin}\tName={$name}\tPri=0\tPasswd=\tCard={$c['customer_code']}\tGrp={$grp}\tTZ={$tz}"];
        $tpl = trim((string) ($c['fingerprint_template'] ?? ''));
        if ($tpl !== '') {
            $cmds[] = "DATA UPDATE FINGERTMP PIN={$pin}\tFID=0\tSize=" . strlen($tpl) . "\tValid=1\tTMP={$tpl}";
        }
        return $cmds;
    }

    /**
     * Pushes a member's biometric profile & access state to ALL active ZKTeco terminals across all branches.
     * Expired/blocked members are denied access (Grp=0/TZ=0) WITHOUT deleting their fingerprint!
     */
    public static function syncMemberToAllDevices(int $customerId): int
    {
        $devices = DB::all("SELECT sn FROM biometric_devices WHERE status='active'");
        if (!$devices) return 0;
        $cmds = self::memberCommands($customerId);
        if (!$cmds) return 0;

        $count = 0;
        foreach ($devices as $dev) {
            foreach ($cmds as $cmd) {
                self::queueCommand($dev['sn'], $cmd);
                $count++;
            }
        }
        return $count;
    }

    /** Queues INFO handshake + all enrolled members to a newly linked ZKTeco device */
    public static function syncAllMembersToDevice(string $sn): int
    {
        $sn = strtoupper(trim($sn));
        if ($sn === '') return 0;
        self::queueCommand($sn, 'INFO');
        $count = 1;
        $members = DB::all("SELECT id FROM customers WHERE fingerprint_id IS NOT NULL AND fingerprint_id<>''");
        foreach ($members as $m) {
            foreach (self::memberCommands((int) $m['id']) as $cmd) {
                self::queueCommand($sn, $cmd);
                $count++;
            }
        }
        return $count;
    }

    /** Re-syncs all biometric-enrolled members across all active ZKTeco devices */
    public static function syncAllMembers(): int
    {
        $devices = DB::all("SELECT sn FROM biometric_devices WHERE status='active'");
        if (!$devices) return 0;
        $members = DB::all("SELECT id FROM customers WHERE fingerprint_id IS NOT NULL AND fingerprint_id<>''");
        $total = 0;
        foreach ($members as $m) {
            $total += self::syncMemberToAllDevices((int) $m['id']);
        }
        return $total;
    }
}
