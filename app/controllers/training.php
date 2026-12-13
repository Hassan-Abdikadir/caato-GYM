<?php
Auth::need();

$baseUrl = 'https://github.com/Hassan-Abdikadir/caato-GYM/releases/download/videos-v1';

$videos = [
    [
        'id'       => 1,
        'file'     => '1.mp4',
        'url'      => $baseUrl . '/1.mp4',
        'duration' => '09:38',
        'size'     => '521 MB',
        'role'     => 'All Staff · Core System',
        'badge'    => 'brand',
        'icon'     => 'bi-speedometer2',
        'title'    => 'Qaybta 1aad: Hordhaca System-ka, Login-ka & Maamulka Guud',
        'subtitle' => 'System Overview, 5-Role Dashboards, Navigation & Daily Workflow',
        'desc'     => 'Muuqaalkan wuxuu si faahfaahsan u sharaxayaa sida loogu galo system-ka, shaqada Dashboard-ka role kasta (Admin, Manager, Reception, Accountant, Trainer), iyo habka guud ee maamulka 6-da laamood ee CAATO FITNESS GYM.',
    ],
    [
        'id'       => 2,
        'file'     => '2.mp4',
        'url'      => $baseUrl . '/2.mp4',
        'duration' => '04:42',
        'size'     => '254 MB',
        'role'     => 'Reception & Manager',
        'badge'    => 'emerald',
        'icon'     => 'bi-person-plus-fill',
        'title'    => 'Qaybta 2aad: Diiwaangelinta Macaamiisha, Sawirka & Biometric ID',
        'subtitle' => 'Member Registration, Webcam Photo, PVC Card & Customer 360° Profile',
        'desc'     => 'Baro sida macmiil cusub loo diiwaangeliyo, looga qaado sawirka (Webcam/Upload), loogu xidho lambarka farta (Biometric Fingerprint), iyo sida loo daabaco kaadhka PVC ID Card-ka.',
    ],
    [
        'id'       => 3,
        'file'     => '3.mp4',
        'url'      => $baseUrl . '/3.mp4',
        'duration' => '06:39',
        'size'     => '354 MB',
        'role'     => 'Reception & Accountant',
        'badge'    => 'cyan',
        'icon'     => 'bi-cash-coin',
        'title'    => 'Qaybta 3aad: Xubinnimada, Lacag Qabashada & POS Supplement Bar',
        'subtitle' => 'Memberships, EVC Plus / Salaam Bank / E-Dahab Payments, Receipts & POS',
        'desc'     => 'Sharaxaadda iibinta iyo cusboonaysiinta xubinnimada (Plans), xaqiijinta lacagaha EVC Plus / Salaam Bank / E-Dahab, daabacaadda rasiidhada, iyo iibka alaabta POS Supplement Bar-ka.',
    ],
    [
        'id'       => 4,
        'file'     => '4.mp4',
        'url'      => $baseUrl . '/4.mp4',
        'duration' => '02:14',
        'size'     => '119 MB',
        'role'     => 'Front Desk & Trainers',
        'badge'    => 'amber',
        'icon'     => 'bi-fingerprint',
        'title'    => 'Qaybta 4aad: Albaabka Biometric/QR Check-in & WhatsApp Alerts',
        'subtitle' => 'Gate Check-in, 5-Day Expiry Warnings, Expired Alerts & Real-Time Bell',
        'desc'     => 'Sida albaabka looga hubiyo macmiilka (QR/Fingerprint), sida system-ku si toos ah u soo saaro digniinta 5-ta maalmood & kuwa dhacay, iyo sida WhatsApp-ka loogu diro macaamiisha.',
    ],
    [
        'id'       => 5,
        'file'     => '5.mp4',
        'url'      => $baseUrl . '/5.mp4',
        'duration' => '01:31',
        'size'     => '80 MB',
        'role'     => 'Manager & Admin',
        'badge'    => 'violet',
        'icon'     => 'bi-graph-up-arrow',
        'title'    => 'Qaybta 5aad: Maamulka Laamaha, Shaqaalaha & Warbixinnada (Reports)',
        'subtitle' => 'Multi-Branch Control, Staff RBAC, Expenses & Excel/PDF Reports',
        'desc'     => 'Koorso kooban oo ku saabsan ku darista laamaha cusub (Branches), maamulka shaqaalaha & tababarayaasha, kharashaadka (Expenses), iyo soo saarista warbixinnada maaliyadeed.',
    ],
    [
        'id'       => 6,
        'file'     => 'Record.mp4',
        'url'      => $baseUrl . '/Record.mp4',
        'duration' => '00:50',
        'size'     => '52 MB',
        'role'     => 'All Staff · Quick Guide',
        'badge'    => 'brand',
        'icon'     => 'bi-play-btn-fill',
        'title'    => 'Qaybta 6aad: Record — Muuqaal Dheeraad ah',
        'subtitle' => 'Record Training Module (CAATO FITNESS GYM)',
        'desc'     => 'Muuqaal kooban oo dheeraad ah (Record) oo ku jira qaybta Training Academy ee shaqaalaha CAATO FITNESS GYM.',
    ],
];

$activeId = max(1, min(count($videos), (int) req('v', 1)));

render('training', [
    'pageTitle' => 'Training Academy',
    'videos'    => $videos,
    'activeId'  => $activeId,
]);
