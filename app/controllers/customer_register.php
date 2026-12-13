<?php
Auth::need('customers.create');
$plans = DB::cacheGet('ms_plans_active', 120);
if (!is_array($plans)) {
    $plans = DB::all("SELECT * FROM membership_plans WHERE status='active' ORDER BY duration_days");
    DB::cacheSet('ms_plans_active', $plans);
}
$methods = DB::cacheGet('pay_methods_active', 120);
if (!is_array($methods)) {
    $methods = DB::all("SELECT * FROM payment_methods WHERE status='active' ORDER BY id");
    DB::cacheSet('pay_methods_active', $methods);
}
$v = [];
$maxCid = (int) DB::val('SELECT COALESCE(MAX(id), 0) FROM customers');
$maxFp  = (int) DB::val("SELECT COALESCE(MAX(CAST(fingerprint_id AS UNSIGNED)), 0) FROM customers WHERE fingerprint_id REGEXP '^[0-9]+$'");
$nextId = (string) (max($maxCid, $maxFp) + 1);

if (is_post()) {
    $v = $_POST; $photo = null;
    try {
        $name = req('full_name');
        $phone = req('phone');
        $email = req('email');
        $dob = req('dob');
        if (mb_strlen($name) < 2) throw new RuntimeException('Enter the member\'s name.');
        $digits = normalize_phone($phone);
        if (strlen($digits) < 7 || strlen($digits) > 15) throw new RuntimeException('Enter a valid phone number (7–15 digits).');

        $genderRaw = strtolower(trim(req('gender')));
        $genderMap = ['male' => 'male', 'rag' => 'male', 'm' => 'male', 'female' => 'female', 'dumar' => 'female', 'f' => 'female'];
        $gender = $genderMap[$genderRaw] ?? '';
        if (!in_array($gender, ['male', 'female'], true)) throw new RuntimeException('Select gender (Rag / Dumar).');

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Email address is not valid.');
        if ($dob !== '' && (!strtotime($dob) || $dob > date('Y-m-d'))) throw new RuntimeException('Date of birth is not valid.');

        $branch = Auth::resolveBranch(req('branch_id'));
        $startDate = req('start_date') ?: date('Y-m-d');
        if (!strtotime($startDate) || $startDate < date('Y-m-d')) {
            throw new RuntimeException('Membership start date cannot be in the past.');
        }

        $dateEnd = trim(req('date_end'));
        if ($dateEnd !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateEnd) || !strtotime($dateEnd)) {
                throw new RuntimeException('Enter a valid Date_end.');
            }
            if ($dateEnd < $startDate) {
                throw new RuntimeException('Date_end cannot be earlier than today.');
            }
        }

        $planId = (int) req('plan_id');
        if (!$planId && ($dateEnd !== '' || (float) req('amount') > 0) && !empty($plans)) {
            $planId = (int) $plans[0]['id'];
        }

        $amount = max(0.0, (float) req('amount', '0'));
        $methodId = (int) req('method_id');
        if (!$methodId && !empty($methods)) {
            $methodId = (int) $methods[0]['id'];
        }
        if ($amount > 0 && !$planId) throw new RuntimeException('No active membership plan configured.');
        if ($amount > 0 && !$methodId) throw new RuntimeException('Choose the payment method.');

        $fp = trim(req('fingerprint_id', ''));
        if ($fp !== '') {
            $dupFp = DB::one('SELECT id, full_name, customer_code FROM customers WHERE fingerprint_id=?', [$fp]);
            if ($dupFp) throw new RuntimeException("Member/Fingerprint ID $fp is already assigned to {$dupFp['full_name']} ({$dupFp['customer_code']}).");
        }

        $info = trim(req('information', req('medical_notes', 'No Information')));
        if ($info === '') $info = 'No Information';
        $shift = req('shift', 'Subax');
        if (!in_array($shift, ['Subax', 'Galab', 'Habeen', 'All Shifts'], true)) $shift = 'Subax';

        $photo = save_photo($_FILES['photo'] ?? []);
        if (!$photo) $photo = save_photo_base64(req('photo_base64'));

        $id = DB::tx(function () use ($name, $phone, $email, $dob, $gender, $shift, $info, $branch, $planId, $amount, $methodId, $photo, $startDate, $dateEnd, $fp) {
            $cid = Customer::create([
                'full_name' => $name, 'phone' => $phone, 'email' => $email, 'gender' => $gender, 'dob' => $dob,
                'address' => req('address'), 'emergency_name' => req('emergency_name'), 'emergency_phone' => req('emergency_phone'),
                'fitness_goal' => req('fitness_goal', 'General Fitness'),
                'shift' => $shift,
                'medical_notes' => $info,
                'assigned_trainer_id' => (int) req('assigned_trainer_id') ?: null,
                'branch_id' => $branch, 'photo' => $photo
            ]);
            if ($fp !== '') {
                DB::update('customers', ['fingerprint_id' => $fp, 'fingerprint_enrolled' => 1], 'id=?', [$cid]);
            }
            if ($planId && ($dateEnd !== '' || $amount > 0 || req('plan_id'))) {
                $custCode = 'CF-' . str_pad((string) $cid, 6, '0', STR_PAD_LEFT);
                $customPrice = ($amount > 0) ? $amount : null;
                $mid = Membership::create(
                    $cid,
                    $planId,
                    $branch,
                    $startDate,
                    ['full_name' => $name, 'customer_code' => $custCode],
                    $dateEnd !== '' ? $dateEnd : null,
                    $customPrice
                );
                if ($amount > 0) {
                    Payment::record($mid, $amount, $methodId, $branch, req('reference'), 'Payment at registration');
                }
            }
            return $cid;
        });

        audit('customer_register', 'customer', $id, "$name registered at branch #$branch");
        if ($fp !== '') {
            try { ZKTeco::syncMemberToAllDevices($id); } catch (Throwable $e) {}
        }
        if ($email) {
            $ms = $planId ? DB::one('SELECT p.name AS plan_name, m.start_date, m.end_date FROM memberships m JOIN membership_plans p ON p.id=m.plan_id WHERE m.customer_id=? ORDER BY m.id DESC LIMIT 1', [$id]) : null;
            send_welcome_message($email, $name, $ms['plan_name'] ?? null, $ms['start_date'] ?? null, $ms['end_date'] ?? null);
        }
        flash('success', "$name registered and synchronized across all 6 branches.");
        redirect('customer_view', ['id' => $id]);
    } catch (RuntimeException $e) {
        if ($photo) @unlink(ROOT . '/uploads/profiles/' . $photo);
        flash('error', $e->getMessage());
    }
}
render('customer_register', ['pageTitle' => 'Register Member', 'plans' => $plans, 'methods' => $methods, 'nextId' => $nextId, 'v' => $v]);
