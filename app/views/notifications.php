<?php
$notifActs = '<form method="post" class="d-inline me-1">' . csrf_field() . '<input type="hidden" name="action" value="run_auto_alerts"><button class="btn btn-sm px-3 py-2 fw-bold" style="background:rgba(16,185,129,0.2);color:#6ee7b7;border:1px solid rgba(16,185,129,0.45)" title="Scan all memberships & trigger 5-day warnings + expired auto-messages"><i class="bi bi-broadcast-pin me-1"></i> Run Auto-Expiry &amp; 5-Day Alerts Now</button></form>'
  . '<form method="post" class="d-inline me-1">' . csrf_field() . '<button class="btn btn-brand btn-sm px-3 py-2"><i class="bi bi-check2-all"></i> Mark All Read</button></form>'
  . '<form method="post" class="d-inline">' . csrf_field() . '<input type="hidden" name="action" value="clear_read"><button class="btn btn-sm px-3 py-2" style="background:rgba(225,29,72,0.2);color:#fda4af;border:1px solid rgba(225,29,72,0.4)" data-confirm="Clear all read notifications?"><i class="bi bi-trash3"></i> Clear Read</button></form>';
$unreadPageCnt = count(array_filter($rows, fn($x) => empty($x['is_read'])));
page_banner(
  'REALTIME ALERTS · 5-DAY WARNING & EXPIRED AUTO-MESSAGE HUB',
  'Real-Time Notification',
  '& Auto-Alert Hub',
  'Automated customer alerts 5 days before expiry and instant renewal reminders when membership expires.',
  $notifActs,
  [
    [(int) ($pg['total'] ?? 0), 'Total Alerts', 'info'],
    [$unreadPageCnt, 'Unread Now', 'warning'],
  ]
);
?>

<!-- 3D Holographic Alert KPI Strip -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card stat stat-pro brand">
      <div class="stat-glow-orb"></div>
      <i class="bi bi-bell-fill stat-watermark"></i>
      <div class="stat-top">
        <div class="ico"><i class="bi bi-bell-fill"></i></div>
        <div class="stat-meta-right">
          <span class="stat-pill"><span class="stat-dot"></span> Telemetry Stream</span>
        </div>
      </div>
      <div class="stat-body">
        <div class="num"><?= (int) ($pg['total'] ?? count($rows)) ?> Alerts</div>
        <div class="stat-title">TOTAL EVENT NOTIFICATIONS</div>
      </div>
      <div class="stat-foot">
        <span class="stat-sub"><i class="bi bi-activity"></i> Automated expiry &amp; payment triggers</span>
        <div class="stat-spark"><div class="stat-spark-fill" style="width:90%"></div></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card stat stat-pro <?= $unreadPageCnt > 0 ? 'amber' : 'emerald' ?>">
      <div class="stat-glow-orb"></div>
      <i class="bi bi-envelope-exclamation-fill stat-watermark"></i>
      <div class="stat-top">
        <div class="ico"><i class="bi bi-envelope-exclamation-fill"></i></div>
        <div class="stat-meta-right">
          <span class="stat-pill"><span class="stat-dot"></span> Attention</span>
        </div>
      </div>
      <div class="stat-body">
        <div class="num"><?= $unreadPageCnt ?> Unread</div>
        <div class="stat-title">UNREAD ON CURRENT VIEW</div>
      </div>
      <div class="stat-foot">
        <span class="stat-sub"><i class="bi bi-check2-all"></i> 1-click mark all read supported</span>
        <div class="stat-spark"><div class="stat-spark-fill" style="width:<?= $unreadPageCnt > 0 ? 75 : 100 ?>%"></div></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card stat stat-pro cyan">
      <div class="stat-glow-orb"></div>
      <i class="bi bi-diagram-3-fill stat-watermark"></i>
      <div class="stat-top">
        <div class="ico"><i class="bi bi-diagram-3-fill"></i></div>
        <div class="stat-meta-right">
          <span class="stat-pill"><span class="stat-dot"></span> 5 Channels</span>
        </div>
      </div>
      <div class="stat-body">
        <div class="num">6-Branch Sync</div>
        <div class="stat-title">EXPIRY · RENEWAL · PAYMENTS</div>
      </div>
      <div class="stat-foot">
        <span class="stat-sub"><i class="bi bi-shield-check"></i> Scoped to your facility permissions</span>
        <div class="stat-spark"><div class="stat-spark-fill" style="width:100%"></div></div>
      </div>
    </div>
  </div>
</div>

<div class="mb-4 d-flex flex-wrap gap-2">
  <?php foreach ([
    ''                   => ['All Notifications', 'bi-bell'],
    'membership_expired' => ['Expired Plans', 'bi-x-octagon-fill text-danger'],
    'expiring_soon'      => ['Expiring Soon', 'bi-alarm-fill text-warning'],
    'payment_success'    => ['Payment Received', 'bi-check-circle-fill text-success'],
    'membership_renewal' => ['Renewals', 'bi-arrow-repeat text-info'],
    'payment_pending'    => ['Pending Balances', 'bi-exclamation-circle-fill text-danger']
  ] as $k => [$l, $ic]): ?>
    <a class="btn btn-sm <?= $type === $k ? 'btn-brand' : 'btn-outline-secondary' ?>" href="<?= url('notifications', $k ? ['type' => $k] : []) ?>">
      <i class="bi <?= $ic ?> me-1"></i> <?= $l ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="card card-bento-panel shadow-sm">
  <i class="bi bi-bell-fill panel-watermark"></i>
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2">
      <span class="panel-hdr-ico brand"><i class="bi bi-bell-fill"></i></span>
      <span>Live Notification &amp; Alert Stream</span>
    </div>
    <span class="stat-pill"><span class="stat-dot"></span> <?= count($rows) ?> Listed</span>
  </div>
  <div class="list-group list-group-flush position-relative" style="z-index:1">
    <?php foreach ($rows as $n):
      $meta = [
        'membership_expired' => ['bi-x-octagon-fill',          'red'],
        'expiring_soon'      => ['bi-alarm-fill',              'amber'],
        'payment_success'    => ['bi-check-circle-fill',       'emerald'],
        'membership_renewal' => ['bi-arrow-repeat',            'cyan'],
        'payment_pending'    => ['bi-exclamation-circle-fill', 'red'],
      ][$n['type']] ?? ['bi-bell-fill', 'brand'];
    ?>
      <div class="list-group-item bg-transparent d-flex gap-3 align-items-start p-3 <?= $n['is_read'] ? '' : 'border-start border-brand border-4 bg-body-tertiary' ?>">
        <span class="panel-hdr-ico <?= $meta[1] ?> mt-1" style="width:42px;height:42px;font-size:1.15rem">
          <i class="bi <?= $meta[0] ?>"></i>
        </span>
        <div class="flex-grow-1">
          <div class="fw-bold fs-6"><?= e($n['title']) ?></div>
          <div class="text-muted small mt-1"><?= e($n['message']) ?></div>
        </div>
        <div class="text-end small text-muted text-nowrap">
          <i class="bi bi-clock me-1"></i><?= fmt_dt($n['created_at']) ?>
          <?php if ($n['customer_id']):
            $nWaUrl = '';
            if (!empty($n['customer_phone'])) {
              $nMode = ($n['type'] === 'expiring_soon') ? '5day' : 'expired';
              $nMsg  = build_expiry_customer_message([
                'full_name'     => $n['customer_name'] ?: 'Macmiil',
                'customer_code' => $n['customer_code'] ?: '',
                'plan_name'     => $n['ms_plan_name'] ?: 'Membership',
                'end_date'      => $n['ms_end_date'] ?: date('Y-m-d'),
              ], $nMode);
              $nWaUrl = whatsapp_url($n['customer_phone'], $nMsg);
            }
          ?>
            <div class="mt-2 d-flex gap-1 justify-content-end">
              <?php if ($nWaUrl): ?>
                <a class="btn btn-sm btn-whatsapp py-0 px-2" target="_blank" href="<?= e($nWaUrl) ?>" title="Send Automatic Somali Expiry / 5-Day Message via WhatsApp">
                  <i class="bi bi-whatsapp"></i> Dir Fariinta
                </a>
              <?php endif; ?>
              <a class="btn btn-sm btn-outline-brand py-0 px-2" href="<?= url('customer_view', ['id' => $n['customer_id']]) ?>">
                Profile &rarr;
              </a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; if (!$rows): ?>
      <div class="p-5 text-muted text-center">
        <i class="bi bi-bell-slash fs-1 d-block mb-2 text-secondary opacity-50"></i>
        <h5>No notifications found</h5>
        <p class="small mb-0">You're completely up to date.</p>
      </div>
    <?php endif; ?>
  </div>
  <div class="card-footer bg-transparent py-3"><?= pager($pg) ?></div>
</div>
