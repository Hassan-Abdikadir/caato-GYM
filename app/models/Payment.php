<?php
final class Payment
{
    /** Records a payment atomically; activates the membership only when it is fully paid. */
    public static function record(int $membershipId, float $amount, int $methodId, int $branchId, string $ref = '', string $notes = ''): int
    {
        return DB::tx(function () use ($membershipId, $amount, $methodId, $branchId, $ref, $notes) {
            $ms = DB::one("SELECT m.*, pl.duration_days, pl.name AS plan_name, c.full_name AS cust_name, c.customer_code AS cust_code,
                           pm.name AS method_name, pm.requires_reference AS method_req_ref, pm.status AS method_status,
                           (SELECT COUNT(*) FROM memberships m0 WHERE m0.customer_id=m.customer_id AND m0.id<m.id) AS prev_cnt
                           FROM memberships m
                           JOIN membership_plans pl ON pl.id=m.plan_id
                           JOIN customers c ON c.id=m.customer_id
                           LEFT JOIN payment_methods pm ON pm.id=?
                           WHERE m.id=? FOR UPDATE", [$methodId, $membershipId]);
            if (!$ms) throw new RuntimeException('Membership not found.');
            if ($ms['status'] === 'cancelled') throw new RuntimeException('This membership was cancelled.');
            $amount = round($amount, 2);
            $balance = round((float) $ms['price'] - (float) $ms['amount_paid'], 2);
            if ($amount <= 0) throw new RuntimeException('Enter a payment amount greater than zero.');
            if ($amount > $balance + 0.001) throw new RuntimeException('Amount exceeds the outstanding balance of ' . money($balance) . '.');
            if (empty($ms['method_name']) || $ms['method_status'] !== 'active') throw new RuntimeException('Select a valid payment method.');
            if ($ms['method_req_ref'] && $ref === '') throw new RuntimeException($ms['method_name'] . ' payments need a transaction reference number.');

            $receiptNo = 'RC-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            $pid = DB::insert('payments', [
                'receipt_no' => $receiptNo, 'customer_id' => $ms['customer_id'], 'membership_id' => $membershipId,
                'branch_id' => $branchId, 'method_id' => $methodId, 'amount' => $amount, 'payment_date' => date('Y-m-d H:i:s'),
                'reference' => $ref ?: null, 'notes' => $notes ?: null, 'received_by' => Auth::id(),
            ]);

            $paid = round((float) $ms['amount_paid'] + $amount, 2);
            $full = $paid >= (float) $ms['price'] - 0.001;
            $upd = ['amount_paid' => $paid, 'payment_status' => $full ? 'paid' : 'partial'];
            if ($full && $ms['status'] === 'pending') {
                $start = max($ms['start_date'], date('Y-m-d'));
                $upd += ['status' => 'active', 'start_date' => $start,
                         'end_date' => date('Y-m-d', strtotime($start . ' +' . ((int) $ms['duration_days'] - 1) . ' days'))];
            }
            DB::update('memberships', $upd, 'id=?', [$membershipId]);

            notify('payment_success', 'Payment received', "{$ms['cust_name']} paid " . money($amount) . " ({$ms['method_name']}) for {$ms['plan_name']}", $branchId, (int) $ms['customer_id']);
            if ($full && (int) $ms['prev_cnt'] > 0)
                notify('membership_renewal', 'Membership renewed', "{$ms['cust_name']} ({$ms['cust_code']}) renewed {$ms['plan_name']}", $branchId, (int) $ms['customer_id']);
            audit('payment_record', 'payment', $pid, money($amount) . " via {$ms['method_name']} for membership #$membershipId");
            if ($full) {
                try { ZKTeco::syncMemberToAllDevices((int) $ms['customer_id']); } catch (Throwable $e) {}
            }
            return $pid;
        });
    }

    public static function receipt(int $id): ?array
    {
        return DB::one("SELECT p.*, c.full_name, c.customer_code, c.phone, c.registered_branch_id, b.name AS branch_name, pm.name AS method_name,
                        m.price, m.amount_paid, m.start_date, m.end_date, m.status AS ms_status, m.payment_status, pl.name AS plan_name, u.full_name AS received_name
                        FROM payments p JOIN customers c ON c.id=p.customer_id JOIN branches b ON b.id=p.branch_id
                        JOIN payment_methods pm ON pm.id=p.method_id JOIN memberships m ON m.id=p.membership_id
                        JOIN membership_plans pl ON pl.id=m.plan_id LEFT JOIN users u ON u.id=p.received_by WHERE p.id=?", [$id]);
    }
}
