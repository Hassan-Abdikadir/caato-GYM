<?php
$todayAllVisits = array_sum(array_map(fn($x) => (int) $x['attendance_today'], $stats));
page_banner(
  'UNIVERSAL 6-BRANCH GATE · LIVE BIOMETRIC & QR',
  'Biometric & QR',
  'Door Console',
  'Fingerprint Biometric Terminal, Optical Camera QR Scanner & Instant Cross-Branch Member Verification.',
  '<button type="button" class="btn btn-sm px-3 py-2" id="soundToggleBtn" onclick="toggleAudio()" style="background:rgba(255,255,255,0.12);color:#fff;border:1px solid rgba(255,255,255,0.2)"><i class="bi bi-volume-up-fill text-success"></i> Door Audio: ON</button>'
  . '<button type="button" class="btn btn-brand btn-sm px-3 py-2" onclick="toggleKiosk()"><i class="bi bi-arrows-fullscreen"></i> Fullscreen Kiosk</button>',
  [
    [$todayAllVisits, 'Today Visits', 'success'],
    [count($stats), 'Active Gates', 'info'],
    ['1 / Day', 'Gate Rule', 'warning'],
  ]
);
?>

<!-- 6-Branch Today's Attendance 3D Bento Telemetry Bar -->
<div class="row g-3 mb-4">
<?php
$bColors = ['brand', 'cyan', 'emerald', 'violet', 'amber', 'green'];
foreach ($stats as $idx => $s):
  $col = $bColors[$idx % count($bColors)];
  $pct = $todayAllVisits > 0 ? (int) round(((int) $s['attendance_today'] / $todayAllVisits) * 100) : 0;
?>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="card stat stat-pro <?= $col ?> h-100">
      <div class="stat-glow-orb"></div>
      <i class="bi bi-fingerprint stat-watermark"></i>
      <div class="stat-top">
        <div class="ico" style="width:44px;height:44px;font-size:1.35rem!important"><i class="bi bi-door-open-fill"></i></div>
        <span class="stat-pill"><span class="stat-dot"></span><?= e($s['code']) ?></span>
      </div>
      <div class="stat-body">
        <div class="num"><?= (int) $s['attendance_today'] ?></div>
        <div class="stat-title text-truncate"><?= e(short_branch($s['name'])) ?></div>
      </div>
      <div class="stat-foot">
        <span class="stat-sub"><?= (int) $s['attendance_month'] ?> visits this mo</span>
        <div class="stat-spark"><span class="stat-spark-fill" style="width:<?= max(15, $pct) ?>%"></span></div>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>

<?php if ($canCheckin): ?>
<!-- Real-Time Live Biometric Door Monitor -->
<div id="liveDoorBanner" class="card border-0 mb-3 shadow-sm overflow-hidden" style="background: linear-gradient(90deg, rgba(15,23,42,0.96), rgba(19,27,46,0.98)); border: 1px solid rgba(16,185,129,0.28) !important; border-radius: 16px;">
  <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2" id="liveDoorInner">
    <div class="d-flex align-items-center gap-3">
      <span class="rounded-circle d-inline-flex align-items-center justify-content-center" id="liveDoorIco" style="width:40px;height:40px;background:rgba(16,185,129,0.16);color:#10b981;border:1px solid rgba(16,185,129,0.35);">
        <i class="bi bi-fingerprint fs-5"></i>
      </span>
      <div>
        <div class="fw-bold text-white d-flex align-items-center gap-2" id="liveDoorTitle">
          <span class="pulse-dot" style="background:#10b981;"></span>
          <span>LIVE BIOMETRIC DOOR MONITOR · REAL-TIME ACTIVE</span>
        </div>
        <div class="small text-muted" id="liveDoorSub">Waiting for customer fingerprint scan at ZKTeco / Biometric door terminal…</div>
      </div>
    </div>
    <span class="badge rounded-pill px-3 py-2 text-bg-secondary" id="liveDoorBadge">
      <i class="bi bi-lock-fill me-1"></i> DOOR: STANDBY
    </span>
  </div>
</div>

<div class="card card-bento-panel mb-4 shadow-md" id="kioskContainer">
  <i class="bi bi-qr-code-scan panel-watermark"></i>
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 pb-0 border-bottom-0 position-relative" style="z-index:2">
    <ul class="nav nav-tabs border-bottom-0" role="tablist">
      <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabSearch" type="button">
          <i class="bi bi-upc-scan text-brand me-1"></i> Instant Search &amp; USB Scanner
        </button>
      </li>
      <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabBiometric" type="button" onclick="setTimeout(()=>document.getElementById('fpInput').focus(),150)">
          <i class="bi bi-fingerprint text-success me-1"></i> Biometric Fingerprint Door Terminal
        </button>
      </li>
      <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabCameraQr" type="button">
          <i class="bi bi-camera-video-fill text-info me-1"></i> Live Camera QR Scanner
        </button>
      </li>
      <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabZkAdms" type="button">
          <i class="bi bi-hdd-network-fill text-warning me-1"></i> ZKTeco ADMS Cloud Push (<?= count($devices ?? []) ?>)
        </button>
      </li>
    </ul>

    <div class="d-flex align-items-center gap-2 pb-2">
      <span class="small text-muted fw-bold text-uppercase" style="font-size:0.72rem"><i class="bi bi-geo-alt-fill text-danger"></i> Active Gate:</span>
      <?php if (Auth::isSuper()): ?>
        <select id="branchSel" class="form-select form-select-sm fw-bold" style="min-width:210px"><?= opts($branches, '', 'id', 'name') ?></select>
      <?php else: ?>
        <input type="hidden" id="branchSel" value="<?= (int) Auth::branchId() ?>">
        <span class="badge text-bg-dark py-2 px-3"><span class="pulse-dot me-1"></span> <?= e(short_branch(Auth::user()['branch_name'] ?? 'Branch')) ?></span>
      <?php endif; ?>
    </div>
  </div>

  <div class="card-body p-4 border-top position-relative" style="z-index:2">
    <div class="tab-content">
      <!-- TAB 1: Instant Member Search & USB Barcode/QR Reader -->
      <div class="tab-pane fade show active" id="tabSearch">
        <label for="q" class="form-label fw-bold text-uppercase small text-muted" style="letter-spacing:0.06em">
          <i class="bi bi-qr-code-scan me-1 text-brand"></i> Scan Member QR Card or Type Name, Phone, Member ID (CF-...) or Fingerprint Token
        </label>
        <div class="input-group input-group-lg shadow-sm">
          <span class="input-group-text bg-body-tertiary border-end-0">
            <i class="bi bi-search text-brand fs-4"></i>
          </span>
          <input id="q" class="form-control border-start-0 ps-1 fs-5" autocomplete="off" autofocus placeholder="Scan card or type member name / phone / CF-000001…" value="<?= e($initialQ) ?>">
          <button class="btn btn-outline-secondary" type="button" aria-label="Clear search" onclick="qEl.value='';box.innerHTML='';qEl.focus()"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        </div>
        <div id="results" class="row g-3 mt-2"></div>
      </div>

      <!-- TAB 2: Biometric Fingerprint Door Hardware Terminal & Simulator -->
      <div class="tab-pane fade" id="tabBiometric">
        <div class="row g-4 align-items-center">
          <div class="col-lg-5 text-center border-end-lg">
            <div class="fp-scanner-pod mx-auto mb-3" id="fpPod">
              <i class="bi bi-fingerprint" id="fpIcon"></i>
            </div>
            <h4 class="fw-bold mb-1" id="fpStatusTitle">BIOMETRIC TERMINAL READY</h4>
            <p class="text-muted small mb-3" id="fpStatusSub">Place enrolled finger on reader or scan member token / ID below to trigger electromagnetic door lock.</p>

            <form id="fpForm" onsubmit="triggerBiometricDoor(event)" class="mx-auto" style="max-width:360px">
              <div class="input-group input-group-lg mb-2 shadow-sm">
                <span class="input-group-text"><i class="bi bi-fingerprint text-brand"></i></span>
                <input id="fpInput" class="form-control font-monospace" placeholder="FP Token, CF-ID or Phone…" autocomplete="off">
                <button class="btn btn-brand" type="submit"><i class="bi bi-unlock-fill"></i> Verify</button>
              </div>
              <small class="text-muted d-block">Supports USB/Serial HID Biometric Readers &amp; RFID/QR Tokens</small>
            </form>
          </div>

          <div class="col-lg-7">
            <div id="fpResultHud" class="p-4 rounded-4 border bg-body-tertiary text-center">
              <i class="bi bi-shield-lock fs-1 text-muted d-block mb-2"></i>
              <div class="fw-bold text-muted">DOOR LOCK STATUS: <span class="badge text-bg-secondary">LOCKED (STANDBY)</span></div>
              <small class="text-muted">Awaiting member fingerprint verification…</small>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 3: Live Optical Camera QR Code Scanner -->
      <div class="tab-pane fade" id="tabCameraQr">
        <div class="row g-4 align-items-center">
          <div class="col-lg-5 text-center">
            <div class="position-relative mx-auto rounded-4 overflow-hidden border border-2 border-brand shadow-md" style="max-width:340px;height:255px;background:#090d16">
              <video id="qrVideo" autoplay playsinline muted style="width:100%;height:100%;object-fit:cover"></video>
              <canvas id="qrCanvas" class="d-none"></canvas>
              <div id="qrOverlay" class="position-absolute inset-0 d-flex flex-column align-items-center justify-content-center text-white p-3" style="inset:0;background:rgba(9,13,22,0.75)">
                <i class="bi bi-qr-code-scan display-4 text-brand mb-2"></i>
                <span class="small fw-semibold">Hold Member Digital/Printed QR Card in front of camera</span>
              </div>
            </div>
            <div class="d-flex justify-content-center gap-2 mt-3">
              <button type="button" class="btn btn-brand btn-sm" id="btnStartQrCam" onclick="startQrCamera()">
                <i class="bi bi-camera-video-fill"></i> Start Optical QR Camera
              </button>
              <button type="button" class="btn btn-outline-danger btn-sm d-none" id="btnStopQrCam" onclick="stopQrCamera()">
                <i class="bi bi-stop-circle-fill"></i> Stop Camera
              </button>
            </div>
          </div>
          <div class="col-lg-7">
            <div id="qrScanHud" class="p-4 rounded-4 border bg-body-tertiary">
              <h5 class="fw-bold mb-1"><i class="bi bi-cpu text-brand me-1"></i> Optical QR Verification Feed</h5>
              <p class="text-muted small mb-0">Start the camera and point it at any CAATO Membership Card QR code. The door will automatically verify payment &amp; expiry and unlock on valid match.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 4: ZKTeco ADMS / iClock Cloud Push Terminals -->
      <div class="tab-pane fade" id="tabZkAdms">
        <div class="row g-3 align-items-start">
          <div class="col-lg-7">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
              <div>
                <h6 class="fw-bold mb-0"><i class="bi bi-hdd-network-fill text-warning me-1"></i> Connected ZKTeco ADMS Door Terminals</h6>
                <small class="text-muted">Cloud Push URL: <code>https://<?= e($_SERVER['HTTP_HOST'] ?? 'caato-gym.vercel.app') ?>/iclock/cdata</code> (Port 443)</small>
              </div>
              <?php if (Auth::canManageBranches()): ?>
              <form method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="sync_all_devices">
                <button class="btn btn-sm btn-outline-brand"><i class="bi bi-arrow-repeat"></i> Sync All 6 Branches Now</button>
              </form>
              <?php endif; ?>
            </div>
            <div class="table-responsive border rounded-3">
              <table class="table table-sm table-hover align-middle mb-0">
                <thead><tr><th>Branch</th><th>Serial (SN)</th><th>Terminal</th><th>Last Seen</th><th class="text-end">Gate</th></tr></thead>
                <tbody>
                <?php foreach (($devices ?? []) as $dv):
                  $online = !empty($dv['last_seen']) && (time() - strtotime($dv['last_seen'])) < 180;
                ?>
                  <tr>
                    <td><span class="badge text-bg-dark font-monospace"><?= e($dv['branch_code']) ?></span></td>
                    <td class="font-monospace fw-bold">
                      <?= e($dv['sn']) ?>
                      <?php if (!empty($dv['ip_address'])): ?>
                        <small class="text-muted d-block fw-normal" style="font-size:0.68rem"><?= e($dv['ip_address']) ?>:4370</small>
                      <?php endif; ?>
                    </td>
                    <td class="small"><?= e($dv['name']) ?></td>
                    <td>
                      <span class="badge text-bg-<?= $online ? 'success' : 'secondary' ?>"><?= $online ? 'Online' : 'Standby' ?></span>
                      <small class="text-muted d-block" style="font-size:0.68rem"><?= $dv['last_seen'] ? fmt_dt($dv['last_seen']) : 'Waiting push' ?></small>
                    </td>
                    <td class="text-end text-nowrap">
                      <a href="<?= url('api', ['action' => 'download_zkteco_bridge', 'sn' => $dv['sn'], 'ip' => $dv['ip_address'] ?: '192.168.100.252']) ?>" class="btn btn-sm btn-outline-info py-0 px-2" title="Download 1-Click PC Auto-Bridge (.bat)"><i class="bi bi-download"></i> Bridge</a>
                      <form method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="unlock_device">
                        <input type="hidden" name="sn" value="<?= e($dv['sn']) ?>">
                        <button class="btn btn-sm btn-outline-success py-0 px-2" title="Remote Unlock Door"><i class="bi bi-unlock-fill"></i> Unlock</button>
                      </form>
                      <form method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_device">
                        <input type="hidden" name="id" value="<?= (int) $dv['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger py-0 px-1" data-confirm="Remove ZKTeco terminal <?= e($dv['sn']) ?>?" title="Remove Terminal"><i class="bi bi-trash3"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; if (empty($devices)): ?>
                  <tr><td colspan="5" class="text-center text-muted py-4 small">No ZKTeco terminals registered yet. Register a device SN on the right to enable 6-branch auto-sync.</td></tr>
                <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <?php if ($canCheckin): ?>
          <div class="col-lg-5">
            <form method="post" class="p-3 rounded-4 border bg-body-tertiary">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="save_device">
              <h6 class="fw-bold mb-2"><i class="bi bi-plus-circle-fill text-brand me-1"></i> Register ZKTeco Device (ADMS)</h6>
              <div class="mb-2">
                <label class="form-label small fw-semibold mb-1">Device Serial Number (SN) *</label>
                <input name="sn" class="form-control form-control-sm font-monospace" required placeholder="e.g. CEXJ221060123">
              </div>
              <div class="mb-2">
                <label class="form-label small fw-semibold mb-1">Terminal Name *</label>
                <input name="name" class="form-control form-control-sm" required placeholder="e.g. Branch 1 Main Turnstile">
              </div>
              <div class="mb-3">
                <label class="form-label small fw-semibold mb-1">Assign Facility Branch *</label>
                <?php if (Auth::canManageBranches()): ?>
                  <select name="branch_id" class="form-select form-select-sm" required><?= opts($branches, Auth::branchId(), 'id', 'name') ?></select>
                <?php else: ?>
                  <input type="hidden" name="branch_id" value="<?= (int) Auth::branchId() ?>">
                  <div class="form-control form-control-sm bg-body-secondary fw-semibold"><?= e(Auth::user()['branch_name'] ?? 'Assigned Branch') ?></div>
                <?php endif; ?>
              </div>
              <button class="btn btn-brand btn-sm w-100"><i class="bi bi-check2-circle"></i> Link Terminal to Cloud Push</button>
              <div class="mt-2 p-2 rounded-3 border bg-dark bg-opacity-25" style="font-size:0.72rem">
                <div class="fw-bold text-warning mb-1"><i class="bi bi-router-fill me-1"></i> ZKTeco Device Settings (Menu &rarr; Comm &rarr; Cloud Server):</div>
                <div><strong>1) Direct HTTPS:</strong> Server: <code><?= e($_SERVER['HTTP_HOST'] ?? 'caato-gym.vercel.app') ?></code> &middot; Port: <code>443</code> &middot; HTTPS: <code>ON</code> &middot; Domain: <code>ON</code></div>
                <div class="mt-1"><strong>2) HTTP Bridge (Haddii HTTPS diido):</strong> Fur <code>tools\Start-ZKTeco-Bridge.bat</code> &rarr; Server: <code>&lt;PC IP&gt;</code> &middot; Port: <code>8080</code> &middot; HTTPS: <code>OFF</code></div>
              </div>
            </form>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Attendance History & Live Door Log -->
<div class="card card-bento-panel shadow-sm">
  <i class="bi bi-clock-history panel-watermark"></i>
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2">
      <span class="panel-hdr-ico cyan"><i class="bi bi-clock-history"></i></span>
      <div>
        <div class="lh-1">Verified Cross-Branch Door Access Log</div>
        <small class="text-muted fw-normal" style="font-size:0.71rem;font-family:'Outfit'">Anti-Passback Biometric &amp; QR Turnstile History</small>
      </div>
    </div>
    <span class="badge text-bg-success"><span class="pulse-dot me-1"></span> 1 Check-in / Member / Day Rule Active</span>
  </div>
  <div class="card-body border-bottom bg-body-tertiary p-3 position-relative" style="z-index:2">
    <form class="row g-2 align-items-center" method="get">
      <input type="hidden" name="page" value="attendance">
      <div class="col-md-3">
        <div class="input-group input-group-sm">
          <span class="input-group-text"><i class="bi bi-person"></i></span>
          <input name="hq" value="<?= e($hq) ?>" class="form-control" placeholder="Search member name, ID or FP token">
        </div>
      </div>
      <div class="col-md-2">
        <div class="input-group input-group-sm">
          <span class="input-group-text"><i class="bi bi-calendar-event"></i></span>
          <input type="date" name="date_from" value="<?= e($df) ?>" class="form-control">
        </div>
      </div>
      <div class="col-md-2">
        <div class="input-group input-group-sm">
          <span class="input-group-text"><i class="bi bi-calendar-check"></i></span>
          <input type="date" name="date_to" value="<?= e($dt) ?>" class="form-control">
        </div>
      </div>
      <?php if (Auth::isSuper()): ?>
      <div class="col-md-3">
        <select name="branch" class="form-select form-select-sm">
          <?= opts(branch_list(false), $br, 'id', 'name', 'All 6 Branches (Unified)') ?>
        </select>
      </div>
      <?php else: ?>
      <div class="col-md-3">
        <div class="form-control form-control-sm bg-body-secondary fw-semibold text-truncate">
          <i class="bi bi-geo-alt-fill text-danger me-1"></i> <?= e(short_branch(Auth::user()['branch_name'] ?? '')) ?>
        </div>
      </div>
      <?php endif; ?>
      <div class="col-md-2 d-grid">
        <button class="btn btn-sm btn-brand"><i class="bi bi-funnel-fill"></i> Filter Log</button>
      </div>
    </form>
  </div>
  <div class="table-responsive position-relative" style="z-index:2">
    <table class="table table-hover table-pro-matrix align-middle mb-0">
      <thead>
        <tr>
          <th class="ps-4">Check-in Time</th>
          <th>Member Profile</th>
          <th>Verification Method</th>
          <th>Checked In Facility</th>
          <th>Home Facility</th>
          <?php if ($canCheckin): ?><th class="pe-4 text-end">Action</th><?php endif; ?>
        </tr>
      </thead>
      <tbody id="liveAccessTbody">
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="ps-4"><span class="badge text-bg-secondary"><i class="bi bi-clock"></i> <?= fmt_dt($r['check_in_at']) ?></span></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <img width="40" height="40" alt="" src="<?= photo_url($r['profile_picture']) ?>" class="avatar" style="width:40px;height:40px">
              <div>
                <a class="fw-bold text-ink" href="<?= url('customer_view', ['id' => $r['cid']]) ?>"><?= e($r['full_name']) ?></a>
                <small class="text-muted d-block font-monospace"><?= e($r['customer_code']) ?><?= $r['fingerprint_id'] ? ' · <i class="bi bi-fingerprint text-success"></i> ' . e($r['fingerprint_id']) : '' ?></small>
              </div>
            </div>
          </td>
          <td>
            <?php if (($r['checkin_method'] ?? '') === 'zkteco_adms'): ?>
              <span class="badge text-bg-success"><i class="bi bi-fingerprint"></i> ZKTeco Fingerprint</span>
            <?php elseif (($r['checkin_method'] ?? '') === 'fingerprint_door'): ?>
              <span class="badge text-bg-success"><i class="bi bi-fingerprint"></i> Biometric Door</span>
            <?php else: ?>
              <span class="badge text-bg-info"><i class="bi bi-qr-code-scan"></i> QR / Reception</span>
            <?php endif; ?>
          </td>
          <td><span class="fw-semibold"><i class="bi bi-geo-alt-fill text-danger me-1"></i> <?= e(short_branch($r['visit_branch'])) ?></span></td>
          <td>
            <?= e(short_branch($r['reg_branch'])) ?>
            <?= $r['branch_id'] != $r['registered_branch_id'] ? '<span class="badge text-bg-info ms-1"><i class="bi bi-airplane-engines"></i> Cross-Branch Guest</span>' : '' ?>
          </td>
          <?php if ($canCheckin): ?>
          <td class="pe-4 text-end">
            <form method="post" class="d-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_log">
              <input type="hidden" name="id" value="<?= $r['id'] ?>">
              <button class="btn btn-sm btn-outline-danger py-1 px-2" data-confirm="Delete this check-in record?">
                <i class="bi bi-trash3"></i>
              </button>
            </form>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; if (!$rows): ?>
        <tr><td colspan="6" class="text-center text-muted py-5"><i class="bi bi-inbox fs-2 d-block mb-2"></i>No attendance logs found in this period.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer bg-transparent py-3 position-relative" style="z-index:2"><?= pager($pg) ?></div>
</div>

<?php if ($canCheckin): ?>
<script>
const qEl = document.getElementById('q'), box = document.getElementById('results'), bSel = document.getElementById('branchSel');
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
const badge = {active: 'success', paid: 'success', pending: 'warning', partial: 'warning', expired: 'danger', unpaid: 'danger', suspended: 'secondary', cancelled: 'danger', none: 'secondary'};
let timer, last = [], audioEnabled = true;

function playSound(type) {
  if (audioEnabled && window.caatoAudio) window.caatoAudio.play(type);
}

function toggleAudio() {
  audioEnabled = !audioEnabled;
  const btn = document.getElementById('soundToggleBtn');
  btn.innerHTML = audioEnabled
    ? '<i class="bi bi-volume-up-fill text-success"></i> Door Audio: ON'
    : '<i class="bi bi-volume-mute-fill text-muted"></i> Door Audio: MUTED';
}

function toggleKiosk() {
  const el = document.getElementById('kioskContainer');
  if (!document.fullscreenElement) {
    el.requestFullscreen && el.requestFullscreen();
  } else {
    document.exitFullscreen && document.exitFullscreen();
  }
}

function card(r) {
  return `<div class="col-lg-6"><div class="card result-card shadow-sm h-100"><div class="card-body p-3">
   <div class="d-flex gap-3 align-items-center">
     <div style="position:relative">
       <img width="96" height="96" alt="" class="avatar-lg" src="${esc(r.photo)}" style="width:96px;height:96px;border:3px solid ${r.allowed ? '#10b981' : '#f43f5e'}">
     </div>
     <div class="flex-grow-1 overflow-hidden">
       <div class="d-flex align-items-center justify-content-between">
         <h5 class="mb-0 fw-bold text-truncate"><a href="${esc(r.profile)}" class="text-decoration-none">${esc(r.name)}</a></h5>
         ${r.fingerprint_id ? `<span class="badge text-bg-success"><i class="bi bi-fingerprint"></i> ${esc(r.fingerprint_id)}</span>` : ''}
       </div>
       <div class="text-muted small mb-1"><i class="bi bi-upc-scan me-1"></i>${esc(r.code)} · <i class="bi bi-telephone me-1 ms-1"></i>${esc(r.phone)}</div>
       <div class="small text-muted"><i class="bi bi-geo-alt me-1 text-danger"></i>Home Branch: <strong>${esc(r.reg_branch)}</strong></div>
       <div class="small mt-1 d-flex flex-wrap gap-1 align-items-center">
         <span class="badge text-bg-info"><i class="bi bi-tag-fill me-1"></i>${esc(r.plan)}</span>
         <span class="badge text-bg-${badge[r.payment] || 'secondary'}">${esc(r.payment)}</span>
         <span class="badge text-bg-${badge[r.status] || 'secondary'}">${esc(r.status === 'none' ? 'no membership' : r.status)}</span>
       </div>
       <div class="small text-muted mt-1" style="font-size:0.78rem"><i class="bi bi-calendar-range me-1"></i>${esc(r.start)} &rarr; ${esc(r.end)} · Last visit: ${esc(r.last)}</div>
     </div>
   </div>
   <div class="access-box ${esc(r.level)} mt-3 py-2 fw-semibold" id="msg-${r.id}">${esc(r.message)}</div>
   <div class="d-flex gap-2 mt-2">
     <button class="btn ${r.allowed ? 'btn-brand' : 'btn-secondary'} btn-lg flex-grow-1 py-2" ${r.allowed ? '' : 'disabled'} onclick="checkin(${r.id}, this, 'qr_scan')">
       <i class="bi bi-door-open-fill"></i> Unlock Door &amp; Check In
     </button>
     <a href="${esc(r.profile)}" class="btn btn-outline-secondary btn-lg py-2" title="Open Member Profile"><i class="bi bi-person-lines-fill"></i></a>
   </div>
  </div></div></div>`;
}

async function search() {
  const v = qEl.value.trim();
  if (v.length < 2) { box.innerHTML = ''; last = []; return; }
  const res = await fetch(CAATO.api + '&action=search&q=' + encodeURIComponent(v));
  const j = await res.json();
  last = j.results || [];
  box.innerHTML = last.length ? last.map(card).join('') : '<div class="col-12 text-center text-muted py-4"><i class="bi bi-person-x fs-2 d-block mb-1"></i>No member found. Check spelling or <a href="<?= url('customer_register') ?>" class="fw-bold">register a new customer</a>.</div>';
  return last;
}

async function checkin(id, btn, method = 'qr_scan') {
  if (btn) btn.disabled = true;
  const body = new URLSearchParams({customer_id: id, branch_id: bSel.value, method});
  const res = await fetch(CAATO.api + '&action=checkin', {
    method: 'POST',
    headers: {'X-CSRF-Token': CAATO.csrf, 'Content-Type': 'application/x-www-form-urlencoded'},
    body
  });
  const j = await res.json();
  playSound(j.ok ? 'unlock' : 'denied');
  const m = document.getElementById('msg-' + id);
  if (m) {
    m.className = 'access-box mt-3 py-2 fw-semibold ' + (j.level || (j.ok ? 'success' : 'danger'));
    m.innerHTML = (j.ok ? '<i class="bi bi-unlock-fill me-1"></i> ' : '<i class="bi bi-lock-fill me-1"></i> ') + esc(j.message);
  }
  if (j.ok && btn) {
    btn.innerHTML = '<i class="bi bi-check2-circle"></i> Door Unlocked — Checked In!';
    setTimeout(() => location.reload(), 1600);
  }
  return j;
}

async function triggerBiometricDoor(e) {
  if (e) e.preventDefault();
  const inp = document.getElementById('fpInput');
  const token = inp.value.trim();
  if (!token) return;
  const pod = document.getElementById('fpPod');
  const hud = document.getElementById('fpResultHud');
  const title = document.getElementById('fpStatusTitle');

  const body = new URLSearchParams({fingerprint_token: token, branch_id: bSel.value});
  const res = await fetch(CAATO.api + '&action=door_fingerprint', {
    method: 'POST',
    headers: {'X-CSRF-Token': CAATO.csrf, 'Content-Type': 'application/x-www-form-urlencoded'},
    body
  });
  const j = await res.json();
  playSound(j.ok ? 'unlock' : 'denied');
  inp.value = '';
  inp.focus();

  pod.className = 'fp-scanner-pod mx-auto mb-3 ' + (j.ok ? 'unlocked' : 'denied');
  title.textContent = j.ok ? 'DOOR UNLOCKED · ACCESS GRANTED' : 'DOOR LOCKED · ACCESS DENIED';
  title.className = 'fw-bold mb-1 text-' + (j.ok ? 'success' : 'danger');

  const c = j.customer;
  hud.innerHTML = `
    <div class="d-flex flex-column flex-md-row align-items-center gap-3 text-start">
      ${c ? `<img width="92" height="92" alt="" src="${esc(c.photo)}" class="avatar-lg" style="width:92px;height:92px;border-color:${j.ok ? '#10b981' : '#f43f5e'}">` : `<div class="p-3 rounded-circle bg-danger bg-opacity-10 text-danger"><i class="bi bi-shield-x fs-1"></i></div>`}
      <div class="flex-grow-1">
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="badge text-bg-${j.ok ? 'success' : 'danger'} fs-6"><i class="bi bi-${j.ok ? 'unlock-fill' : 'lock-fill'}"></i> ${j.ok ? 'ALBAABKA WAA LA FURAY' : 'ALBAABKA WAA XIRAN YAHAY'}</span>
        </div>
        ${c ? `<h4 class="fw-bold mb-0">${esc(c.name)} <small class="text-muted font-monospace">(${esc(c.code)})</small></h4>
               <div class="small text-muted">Plan: <strong>${esc(c.plan || '—')}</strong> · Expires: <strong>${esc(c.end_date || '—')}</strong></div>` : ''}
        <div class="access-box ${esc(j.level || (j.ok ? 'success' : 'danger'))} mt-2 py-2">${esc(j.message)}</div>
        ${j.can_renew && j.renew_url ? `<a href="${esc(j.renew_url)}" class="btn btn-sm btn-brand mt-2"><i class="bi bi-arrow-repeat"></i> Renew / Pay Membership Now</a>` : ''}
      </div>
    </div>
  `;
}

let qrStream = null, qrLoop = null;
async function startQrCamera() {
  const video = document.getElementById('qrVideo');
  const overlay = document.getElementById('qrOverlay');
  const hud = document.getElementById('qrScanHud');
  try {
    qrStream = await navigator.mediaDevices.getUserMedia({video: {facingMode: 'environment'}});
    video.srcObject = qrStream;
    overlay.classList.add('d-none');
    document.getElementById('btnStartQrCam').classList.add('d-none');
    document.getElementById('btnStopQrCam').classList.remove('d-none');

    if ('BarcodeDetector' in window) {
      const detector = new BarcodeDetector({formats: ['qr_code', 'code_128']});
      qrLoop = setInterval(async () => {
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
          try {
            const codes = await detector.detect(video);
            if (codes.length > 0 && codes[0].rawValue) {
              const code = codes[0].rawValue.trim();
              stopQrCamera();
              document.getElementById('fpInput').value = code;
              await triggerBiometricDoor();
              hud.innerHTML = document.getElementById('fpResultHud').innerHTML;
            }
          } catch (err) {}
        }
      }, 450);
    } else {
      hud.innerHTML = '<div class="alert alert-info mb-0 small"><i class="bi bi-info-circle me-1"></i> Camera preview active. Your browser uses USB/Keyboard wedge mode for instant QR scan — use the search or biometric box while scanning.</div>';
    }
  } catch (e) {
    hud.innerHTML = `<div class="alert alert-danger mb-0 small"><i class="bi bi-exclamation-triangle me-1"></i> Could not access camera: ${esc(e.message)}</div>`;
  }
}

function stopQrCamera() {
  if (qrLoop) { clearInterval(qrLoop); qrLoop = null; }
  if (qrStream) { qrStream.getTracks().forEach(t => t.stop()); qrStream = null; }
  const overlay = document.getElementById('qrOverlay');
  if (overlay) overlay.classList.remove('d-none');
  document.getElementById('btnStartQrCam').classList.remove('d-none');
  document.getElementById('btnStopQrCam').classList.add('d-none');
}

qEl.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(search, 220); });
qEl.addEventListener('keydown', async e => {
  if (e.key !== 'Enter') return;
  e.preventDefault();
  clearTimeout(timer);
  const r = await search();
  if (r && r.length === 1 && (r[0].code.toLowerCase() === qEl.value.trim().toLowerCase() || (r[0].fingerprint_id && r[0].fingerprint_id.toLowerCase() === qEl.value.trim().toLowerCase())) && r[0].allowed) {
    checkin(r[0].id, box.querySelector('button'), 'qr_scan');
  }
});
if (qEl.value) search();

// Real-Time Live Biometric Door Polling (ZKTeco ADMS + Biometric Terminal)
let liveAttId = 0, liveNotifId = 0, liveResetTimer = null;

function speakDoor(text) {
  if (!soundOn || !('speechSynthesis' in window)) return;
  try {
    window.speechSynthesis.cancel();
    const u = new SpeechSynthesisUtterance(text);
    u.rate = 1.05;
    window.speechSynthesis.speak(u);
  } catch (e) {}
}

function showLiveDoorEvent(ok, evOrMsg) {
  const banner = document.getElementById('liveDoorBanner');
  const ico = document.getElementById('liveDoorIco');
  const title = document.getElementById('liveDoorTitle');
  const sub = document.getElementById('liveDoorSub');
  const badge = document.getElementById('liveDoorBadge');
  if (!banner) return;

  clearTimeout(liveResetTimer);
  playSound(ok ? 'unlock' : 'denied');
  speakDoor(ok ? 'Door unlocked' : 'Access denied');

  const pod = document.getElementById('fpPod');
  const hud = document.getElementById('fpResultHud');
  const fpTitle = document.getElementById('fpStatusTitle');
  const fpInp = document.getElementById('fpInput');

  if (ok) {
    const ev = evOrMsg;
    const fpRef = ev.fingerprint_id || ev.customer_code || '';
    if (fpInp && fpRef) fpInp.value = fpRef;
    banner.style.borderColor = '#10b981';
    banner.style.background = 'linear-gradient(90deg, rgba(16,185,129,0.28), rgba(15,23,42,0.96))';
    ico.style.background = '#10b981';
    ico.style.color = '#fff';
    ico.innerHTML = '<i class="bi bi-unlock-fill fs-5"></i>';
    title.innerHTML = `<span class="text-success fw-extrabold">UNLOCK · ACCESS GRANTED</span> <span class="text-white">— ${esc(ev.full_name)}</span>`;
    sub.innerHTML = `<span class="text-light">${esc(ev.customer_code)}${ev.fingerprint_id ? ' · FP Ref #' + esc(ev.fingerprint_id) : ''}${ev.plan_name ? ' · ' + esc(ev.plan_name) : ''}${ev.end_fmt ? ' (Valid until ' + esc(ev.end_fmt) + ')' : ''} · ${esc(ev.visit_short || '')}</span>`;
    badge.className = 'badge rounded-pill px-3 py-2 text-bg-success fs-6';
    badge.innerHTML = '<i class="bi bi-unlock-fill me-1"></i> UNLOCKED';

    if (pod) pod.className = 'fp-scanner-pod mx-auto mb-3 unlocked';
    if (fpTitle) {
      fpTitle.textContent = 'DOOR UNLOCKED · ACCESS GRANTED';
      fpTitle.className = 'fw-bold mb-1 text-success';
    }
    if (hud) {
      hud.innerHTML = `
        <div class="d-flex flex-column flex-md-row align-items-center gap-3 text-start">
          <img width="92" height="92" alt="" src="${esc(ev.photo)}" class="avatar-lg" style="width:92px;height:92px;border-color:#10b981">
          <div class="flex-grow-1">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
              <span class="badge text-bg-success fs-6"><i class="bi bi-unlock-fill"></i> ALBAABKA WAA LA FURAY (UNLOCKED)</span>
              ${fpRef ? `<span class="badge text-bg-dark border border-success font-monospace"><i class="bi bi-fingerprint text-success me-1"></i>FP Ref: ${esc(fpRef)}</span>` : ''}
            </div>
            <h5 class="fw-bold mb-0">${esc(ev.full_name)}</h5>
            <div class="small text-muted font-monospace mb-1">${esc(ev.customer_code)}${ev.plan_name ? ' · ' + esc(ev.plan_name) : ''}${ev.end_fmt ? ' · Valid until ' + esc(ev.end_fmt) : ''}</div>
            <div class="small text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>ZKTeco Biometric Verified at ${esc(ev.visit_short || '')} (${esc(ev.time_fmt || '')})</div>
          </div>
        </div>`;
    }
  } else {
    const mFp = String(evOrMsg).match(/\[FP #([^\]]+)\]/);
    if (fpInp && mFp && mFp[1]) fpInp.value = mFp[1];
    banner.style.borderColor = '#f43f5e';
    banner.style.background = 'linear-gradient(90deg, rgba(244,63,94,0.28), rgba(15,23,42,0.96))';
    ico.style.background = '#f43f5e';
    ico.style.color = '#fff';
    ico.innerHTML = '<i class="bi bi-lock-fill fs-5"></i>';
    title.innerHTML = `<span class="text-danger fw-extrabold">DOOR LOCKED · ACCESS DENIED</span>`;
    sub.innerHTML = `<span class="text-warning">${esc(evOrMsg)}</span>`;
    badge.className = 'badge rounded-pill px-3 py-2 text-bg-danger fs-6';
    badge.innerHTML = '<i class="bi bi-lock-fill me-1"></i> LOCKED';

    if (pod) pod.className = 'fp-scanner-pod mx-auto mb-3 denied';
    if (fpTitle) {
      fpTitle.textContent = 'DOOR LOCKED · ACCESS DENIED';
      fpTitle.className = 'fw-bold mb-1 text-danger';
    }
    if (hud) {
      hud.innerHTML = `
        <div class="d-flex flex-column flex-md-row align-items-center gap-3 text-start">
          <div class="p-3 rounded-circle bg-danger bg-opacity-10 text-danger"><i class="bi bi-shield-x fs-1"></i></div>
          <div class="flex-grow-1">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
              <span class="badge text-bg-danger fs-6"><i class="bi bi-lock-fill"></i> ALBAABKA WAA XIRAN YAHAY</span>
              ${mFp && mFp[1] ? `<span class="badge text-bg-dark border border-danger font-monospace"><i class="bi bi-fingerprint text-danger me-1"></i>FP Ref: ${esc(mFp[1])}</span>` : ''}
            </div>
            <div class="small text-danger fw-semibold">${esc(evOrMsg)}</div>
          </div>
        </div>`;
    }
  }

  liveResetTimer = setTimeout(() => {
    banner.style.borderColor = 'rgba(16,185,129,0.28)';
    banner.style.background = 'linear-gradient(90deg, rgba(15,23,42,0.96), rgba(19,27,46,0.98))';
    ico.style.background = 'rgba(16,185,129,0.16)';
    ico.style.color = '#10b981';
    ico.innerHTML = '<i class="bi bi-fingerprint fs-5"></i>';
    title.innerHTML = '<span class="pulse-dot" style="background:#10b981;"></span><span>LIVE BIOMETRIC DOOR MONITOR · REAL-TIME ACTIVE</span>';
    sub.textContent = 'Waiting for customer fingerprint scan at ZKTeco / Biometric door terminal…';
    badge.className = 'badge rounded-pill px-3 py-2 text-bg-secondary';
    badge.innerHTML = '<i class="bi bi-lock-fill me-1"></i> DOOR: STANDBY';
  }, 6500);
}

function prependLiveRow(ev) {
  const tbody = document.getElementById('liveAccessTbody');
  if (!tbody) return;
  const methodBadge = (ev.checkin_method === 'zkteco_adms')
    ? '<span class="badge text-bg-success"><i class="bi bi-fingerprint"></i> ZKTeco Fingerprint</span>'
    : (ev.checkin_method === 'fingerprint_door')
      ? '<span class="badge text-bg-success"><i class="bi bi-fingerprint"></i> Biometric Door</span>'
      : '<span class="badge text-bg-info"><i class="bi bi-qr-code-scan"></i> QR / Reception</span>';
  const tr = document.createElement('tr');
  tr.style.background = 'rgba(16,185,129,0.12)';
  tr.innerHTML = `
    <td class="ps-4"><span class="badge text-bg-secondary"><i class="bi bi-clock"></i> ${esc(ev.time_fmt)}</span></td>
    <td>
      <div class="d-flex align-items-center gap-2">
        <img width="40" height="40" alt="" src="${esc(ev.photo)}" class="avatar" style="width:40px;height:40px">
        <div>
          <a class="fw-bold text-ink" href="${esc(ev.profile_url)}">${esc(ev.full_name)}</a>
          <small class="text-muted d-block font-monospace">${esc(ev.customer_code)}${ev.fingerprint_id ? ' · <i class="bi bi-fingerprint text-success"></i> ' + esc(ev.fingerprint_id) : ''}</small>
        </div>
      </div>
    </td>
    <td>${methodBadge}</td>
    <td><span class="fw-semibold"><i class="bi bi-geo-alt-fill text-danger me-1"></i> ${esc(ev.visit_short)}</span></td>
    <td>${esc(ev.reg_short)}${ev.branch_id != ev.registered_branch_id ? ' <span class="badge text-bg-info ms-1">Cross-Branch Guest</span>' : ''}</td>
    <td class="pe-4 text-end"><span class="badge text-bg-success">LIVE UNLOCK</span></td>
  `;
  tbody.prepend(tr);
}

async function pollLiveDoorFeed() {
  try {
    const br = bSel ? bSel.value : '';
    const url = `${CAATO.api}&action=live_door_feed&last_att_id=${liveAttId}&last_notif_id=${liveNotifId}&branch_id=${encodeURIComponent(br)}`;
    const res = await fetch(url);
    const j = await res.json();
    if (!j.ok) return;
    const wasInit = (liveAttId === 0);
    liveAttId = j.latest_att_id || liveAttId;
    liveNotifId = j.latest_notif_id || liveNotifId;
    if (wasInit) return;
    if (j.events && j.events.length) {
      j.events.forEach(ev => {
        prependLiveRow(ev);
        showLiveDoorEvent(true, ev);
      });
    } else if (j.denied && j.denied.length) {
      j.denied.forEach(dn => showLiveDoorEvent(false, dn.message));
    }
  } catch (e) {}
}
pollLiveDoorFeed();
setInterval(pollLiveDoorFeed, 2500);
</script>
<?php endif; ?>
