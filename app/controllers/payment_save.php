<?php
Auth::need('payments.create');
if (!is_post()) redirect('payments');
$mid = (int) req('membership_id');
try {
    if (!req('verified')) throw new RuntimeException('Confirm that the payment was received and verified.');
    $branch = Auth::resolveBranch(req('branch_id'));
    if (DB::val("SELECT status FROM cashier_shifts WHERE branch_id=? AND user_id=? AND shift_date=CURDATE() LIMIT 1", [$branch, Auth::id()]) === 'closed') {
        throw new RuntimeException('Shift Locked: Your cash shift for today at this branch has already been closed and locked by Management.');
    }
    $pid = Payment::record($mid, (float) req('amount'), (int) req('method_id'), $branch, req('reference'), req('notes'));
    flash('success', 'Payment recorded.');
    redirect('receipt', ['id' => $pid]);
} catch (RuntimeException $e) {
    flash('error', $e->getMessage());
    $cid = (int) DB::val('SELECT customer_id FROM memberships WHERE id=?', [$mid]);
    $cid ? redirect('customer_view', ['id' => $cid]) : redirect('payments');
}
