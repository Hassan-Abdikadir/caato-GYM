<?php
final class Membership
{
    /** Business rules deciding whether a customer may enter ANY branch. Returns [allowed, code, message, level]. */
    public static function access(array $r): array
    {
        $today = date('Y-m-d');
        if (($r['status'] ?? 'active') !== 'active') return [false, 'blocked', 'Customer account is blocked. Please see the branch manager.', 'danger'];
        if (empty($r['ms_id'])) return [false, 'none', 'No membership found. Please sell a membership plan first.', 'warning'];
        $s = $r['ms_status'];
        if ($s === 'suspended') return [false, 'suspended', 'Membership is suspended. A manager must reactivate it.', 'danger'];
        if ($s === 'cancelled') return [false, 'cancelled', 'Membership was cancelled. Please sell a new plan.', 'danger'];
        if ($s === 'pending' || $r['payment_status'] !== 'paid')
            return [false, 'unpaid', 'PAYMENT WARNING: membership not fully paid. Outstanding balance ' . money($r['ms_price'] - $r['amount_paid']) . '.', 'danger'];
        if ($s === 'expired' || $r['end_date'] < $today) return [false, 'expired', 'EXPIRED on ' . fmt_date($r['end_date']) . '. Renewal required before entry.', 'danger'];
        if ($r['start_date'] > $today) return [false, 'future', 'Membership starts on ' . fmt_date($r['start_date']) . '.', 'warning'];
        $left = (int) floor((strtotime($r['end_date']) - strtotime($today)) / 86400);
        return [true, 'ok', 'Valid until ' . fmt_date($r['end_date']) . ' (' . $left . ' day' . ($left === 1 ? '' : 's') . ' left).', $left <= (int) setting('expiry_warning_days', '7') ? 'warning' : 'success'];
    }

    public static function nextStart(int $customerId): string
    {
        $e = DB::val("SELECT MAX(end_date) FROM memberships WHERE customer_id=? AND status='active' AND end_date>=CURDATE()", [$customerId]);
        return $e ? date('Y-m-d', strtotime($e . ' +1 day')) : date('Y-m-d');
    }

    /** Creates a PENDING membership. It only becomes active once the full payment is recorded. */
    public static function create(int $customerId, int $planId, int $branchId, ?string $start = null, ?array $newCust = null, ?string $customEnd = null, ?float $customPrice = null): int
    {
        $plan = DB::one("SELECT * FROM membership_plans WHERE id=? AND status='active'", [$planId]);
        if (!$plan) throw new RuntimeException('Please choose an active membership plan.');
        if (!$newCust && DB::val("SELECT id FROM memberships WHERE customer_id=? AND status='pending' LIMIT 1", [$customerId]))
            throw new RuntimeException('This customer already has an unpaid membership. Record its payment (or cancel it) first.');
        $start = $start ?: ($newCust ? date('Y-m-d') : self::nextStart($customerId));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !strtotime($start)) throw new RuntimeException('Invalid start date.');
        if ($start < date('Y-m-d')) throw new RuntimeException('Membership start date cannot be in the past. Taariikhdii hore ee la soo dhaafey lama ogola (Select today or a future date).');
        if ($customEnd !== null && $customEnd !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $customEnd) || !strtotime($customEnd)) throw new RuntimeException('Invalid end date.');
            if ($customEnd < $start) throw new RuntimeException('End date cannot be earlier than today.');
            $end = $customEnd;
        } else {
            $end = date('Y-m-d', strtotime($start . ' +' . ((int) $plan['duration_days'] - 1) . ' days'));
        }
        $price = ($customPrice !== null && $customPrice > 0) ? $customPrice : (float) $plan['price'];
        $id = DB::insert('memberships', [
            'customer_id' => $customerId, 'plan_id' => $planId, 'branch_id' => $branchId, 'start_date' => $start, 'end_date' => $end,
            'price' => $price, 'created_by' => Auth::id(),
        ]);
        $c = $newCust ?: DB::one('SELECT full_name, customer_code, registered_branch_id FROM customers WHERE id=?', [$customerId]);
        notify('payment_pending', 'Payment pending', "{$c['full_name']} ({$c['customer_code']}) – {$plan['name']} plan awaiting payment of " . money($price), $branchId, $customerId, 'pend-' . $id);
        audit('membership_create', 'membership', $id, "Plan {$plan['name']} for customer #$customerId (end $end)");
        return $id;
    }

    private static function lock(int $id): array
    {
        $m = DB::one('SELECT * FROM memberships WHERE id=? FOR UPDATE', [$id]);
        if (!$m) throw new RuntimeException('Membership not found.');
        return $m;
    }

    public static function extend(int $id, int $days): void
    {
        if ($days < 1 || $days > 365) throw new RuntimeException('Extension must be between 1 and 365 days.');
        DB::tx(function () use ($id, $days) {
            $m = self::lock($id);
            if (!in_array($m['status'], ['active', 'expired'], true) || $m['payment_status'] !== 'paid') throw new RuntimeException('Only paid active or expired memberships can be extended.');
            $end = date('Y-m-d', strtotime($m['end_date'] . " +$days days"));
            $st = ($m['status'] === 'expired' && $end >= date('Y-m-d')) ? 'active' : $m['status'];
            DB::update('memberships', ['end_date' => $end, 'status' => $st], 'id=?', [$id]);
            audit('membership_extend', 'membership', $id, "+$days days, new expiry $end");
            try { ZKTeco::syncMemberToAllDevices((int) $m['customer_id']); } catch (Throwable $e) {}
        });
    }

    public static function suspend(int $id): void
    {
        DB::tx(function () use ($id) {
            $m = self::lock($id);
            if ($m['status'] !== 'active') throw new RuntimeException('Only active memberships can be suspended.');
            DB::update('memberships', ['status' => 'suspended', 'suspended_on' => date('Y-m-d')], 'id=?', [$id]);
            audit('membership_suspend', 'membership', $id);
            try { ZKTeco::syncMemberToAllDevices((int) $m['customer_id']); } catch (Throwable $e) {}
        });
    }

    public static function resume(int $id): void
    {
        DB::tx(function () use ($id) {
            $m = self::lock($id);
            if ($m['status'] !== 'suspended') throw new RuntimeException('Membership is not suspended.');
            $lost = max(0, (int) floor((strtotime(date('Y-m-d')) - strtotime($m['suspended_on'] ?: date('Y-m-d'))) / 86400));
            $end = date('Y-m-d', strtotime($m['end_date'] . " +$lost days"));
            DB::update('memberships', ['status' => $m['payment_status'] === 'paid' ? 'active' : 'pending', 'end_date' => $end, 'suspended_on' => null], 'id=?', [$id]);
            audit('membership_activate', 'membership', $id, "Resumed, +$lost days added");
            try { ZKTeco::syncMemberToAllDevices((int) $m['customer_id']); } catch (Throwable $e) {}
        });
    }

    public static function cancel(int $id): void
    {
        DB::tx(function () use ($id) {
            $m = self::lock($id);
            if ($m['status'] !== 'pending' || (float) $m['amount_paid'] > 0) throw new RuntimeException('Only unpaid pending memberships (with no payments) can be cancelled.');
            DB::update('memberships', ['status' => 'cancelled'], 'id=?', [$id]);
            audit('membership_cancel', 'membership', $id);
        });
    }

    /** Marks lapsed memberships as expired and raises automatic 5-day warning & expired messages + real-time notifications. */
    public static function sync(bool $force = false): array
    {
        DB::exec("UPDATE memberships SET status='expired' WHERE status='active' AND end_date < CURDATE()");
        $stats = ['expired_alerts' => 0, 'warning_5d_alerts' => 0, 'emails_sent' => 0, 'sms_sent' => 0];
        if (!$force && setting('last_notify_run') === date('Y-m-d')) return $stats;
        set_setting('last_notify_run', date('Y-m-d'));

        // Enforce 5-day warning default as requested by stakeholder
        $days = (int) setting('expiry_warning_days', '5');
        if ($days === 7) {
            $days = 5;
            set_setting('expiry_warning_days', '5');
        }

        $q = "SELECT m.id, m.end_date, m.customer_id, c.full_name, c.customer_code, c.phone, c.email, c.registered_branch_id, pl.name AS plan_name
              FROM memberships m JOIN customers c ON c.id=m.customer_id JOIN membership_plans pl ON pl.id=m.plan_id ";

        // 1. Expired Memberships: "Macmiil lacagtii way kaa dhamaatay ee dib isku diiwaan geli"
        foreach (DB::all($q . "WHERE m.status='expired' AND m.end_date >= CURDATE() - INTERVAL 14 DAY") as $r) {
            $key = 'exp-' . $r['id'] . '-' . $r['end_date'];
            $already = (bool) DB::val('SELECT id FROM notifications WHERE dedupe_key=? LIMIT 1', [$key]);
            $msg = "Macmiil {$r['full_name']} ({$r['customer_code']}) lacagtii & mudadii ({$r['plan_name']}) way ka dhamaatay (" . fmt_date($r['end_date']) . ") — Fariin automatic ah: Dib isku diiwaan geli!";
            notify('membership_expired', 'Lacagtii way ka dhamaatay — Dib isku diiwaan geli', $msg, (int) $r['registered_branch_id'], (int) $r['customer_id'], $key);
            if (!$already) {
                $stats['expired_alerts']++;
                if (!empty($r['email']) && send_expiry_auto_email($r, 'expired')) $stats['emails_sent']++;
                if (!empty($r['phone']) && dispatch_auto_sms_webhook($r['phone'], build_expiry_customer_message($r, 'expired'), $r)) $stats['sms_sent']++;
            }
        }

        // 2. 5-Day Pre-Expiry Warning: "5 maalmood ka hor inta aanay ka dhammaan"
        foreach (DB::all($q . "WHERE m.status='active' AND m.end_date BETWEEN CURDATE() AND CURDATE() + INTERVAL $days DAY") as $r) {
            $daysLeft = max(0, (int) floor((strtotime($r['end_date']) - strtotime(date('Y-m-d'))) / 86400));
            $key = 'soon5d-' . $r['id'] . '-' . $r['end_date'];
            $already = (bool) DB::val('SELECT id FROM notifications WHERE dedupe_key=? LIMIT 1', [$key]);
            $msg = "Xasuusin ({$daysLeft} maalmood ayaa u hadhay): Macmiil {$r['full_name']} ({$r['customer_code']}) mudadiisa ({$r['plan_name']}) waxay ku egtahay " . fmt_date($r['end_date']) . ". Fariinta xasuusinta 5-ta maalmood waa diyaar.";
            notify('expiring_soon', "5-Maalmood Xasuusin ({$daysLeft}d left): {$r['full_name']}", $msg, (int) $r['registered_branch_id'], (int) $r['customer_id'], $key);
            if (!$already) {
                $stats['warning_5d_alerts']++;
                if (!empty($r['email']) && send_expiry_auto_email($r, '5day')) $stats['emails_sent']++;
                if (!empty($r['phone']) && dispatch_auto_sms_webhook($r['phone'], build_expiry_customer_message($r, '5day'), $r)) $stats['sms_sent']++;
            }
        }
        return $stats;
    }
}
