<?php
Auth::need('attendance.view');
if (is_post()) {
    try {
        $act = req('action');
        if ($act === 'delete_log') {
            Auth::need('attendance.checkin');
            $id = (int) req('id');
            [$dsc, $dsp] = scope_branch('branch_id');
            $deleted = DB::exec('DELETE FROM attendance WHERE id=?' . $dsc, array_merge([$id], $dsp));
            if (!$deleted) throw new RuntimeException('Attendance record not found or belongs to another branch.');
            audit('attendance_delete', 'attendance', $id); flash('success', 'Attendance log deleted.');
            redirect('attendance');
        } elseif ($act === 'save_device') {
            if (!Auth::can('branches.manage') && !Auth::can('attendance.checkin')) {
                throw new RuntimeException('Permission denied to register ZKTeco terminals.');
            }
            $sn = strtoupper(preg_replace('/\s+/', '', trim(req('sn'))));
            $name = trim(req('name'));
            $branch = Auth::resolveBranch(req('branch_id'));
            if ($sn === '' || $name === '') throw new RuntimeException('Device Serial Number (SN) and name are required.');
            $existing = DB::val('SELECT id FROM biometric_devices WHERE UPPER(sn)=?', [$sn]);
            if ($existing) {
                DB::update('biometric_devices', ['sn' => $sn, 'name' => $name, 'branch_id' => $branch, 'status' => 'active'], 'id=?', [$existing]);
            } else {
                DB::insert('biometric_devices', ['sn' => $sn, 'name' => $name, 'branch_id' => $branch, 'status' => 'active']);
            }
            $queued = ZKTeco::syncAllMembersToDevice($sn);
            audit('zkteco_device_save', 'biometric_device', null, "$sn -> Branch #$branch ($queued cmds queued)");
            flash('success', "ZKTeco Terminal ($sn) linked successfully! $queued member sync & INFO commands queued.");
            redirect('attendance');
        } elseif ($act === 'delete_device') {
            if (!Auth::can('branches.manage') && !Auth::can('attendance.checkin')) {
                throw new RuntimeException('Permission denied.');
            }
            $id = (int) req('id');
            [$dsc, $dsp] = scope_branch('branch_id');
            DB::exec('DELETE FROM biometric_devices WHERE id=?' . $dsc, array_merge([$id], $dsp));
            flash('success', 'ZKTeco terminal removed.');
            redirect('attendance');
        } elseif ($act === 'unlock_device') {
            Auth::need('attendance.checkin');
            $sn = trim(req('sn'));
            if ($sn !== '') {
                ZKTeco::unlockDoor($sn);
                audit('zkteco_remote_unlock', 'biometric_device', null, "Remote unlock queued for $sn");
                flash('success', "Remote Door Unlock command queued for terminal $sn.");
            }
            redirect('attendance');
        } elseif ($act === 'sync_all_devices') {
            Auth::need('branches.manage');
            $n = ZKTeco::syncAllMembers();
            flash('success', "Queued $n biometric sync commands across all active ZKTeco terminals.");
            redirect('attendance');
        }
    } catch (RuntimeException $e) { flash('error', $e->getMessage()); redirect('attendance'); }
}
$devices = [];
try {
    [$devSc, $devSp] = scope_branch('d.branch_id');
    $devices = DB::all("SELECT d.*, b.code AS branch_code, b.name AS branch_name FROM biometric_devices d JOIN branches b ON b.id=d.branch_id WHERE 1=1 $devSc ORDER BY b.id, d.name", $devSp);
} catch (Throwable $e) {}
$br = (int) req('branch'); $q = req('hq');
$df = req('date_from', date('Y-m-d')); $dt = req('date_to', date('Y-m-d'));
[$sc, $sp] = scope_branch('a.branch_id', $br);
$w = " WHERE a.attendance_date BETWEEN ? AND ? $sc"; $p = array_merge([$df, $dt], $sp);
if ($q !== '') { $w .= ' AND (c.full_name LIKE ? OR c.customer_code LIKE ? OR c.fingerprint_id LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
$from = ' FROM attendance a JOIN customers c ON c.id=a.customer_id JOIN branches b ON b.id=a.branch_id JOIN branches rb ON rb.id=c.registered_branch_id';
$pg = paginate((int) DB::val('SELECT COUNT(*)' . $from . $w, $p), 15);
$rows = DB::all('SELECT a.id, a.check_in_at, a.checkin_method, c.id AS cid, c.full_name, c.customer_code, c.profile_picture, c.fingerprint_id, b.name AS visit_branch, rb.name AS reg_branch, a.branch_id, c.registered_branch_id' . $from . $w . ' ORDER BY a.id DESC LIMIT 15 OFFSET ' . $pg['offset'], $p);
render('attendance', ['pageTitle' => 'Biometric & QR Check-in Console', 'rows' => $rows, 'pg' => $pg, 'stats' => Report::branchStats(), 'df' => $df, 'dt' => $dt, 'br' => $br, 'hq' => $q,
    'canCheckin' => Auth::can('attendance.checkin'), 'branches' => branch_list(), 'initialQ' => req('q'), 'devices' => $devices]);
