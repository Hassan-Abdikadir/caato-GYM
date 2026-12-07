<?php
$daysSinceBackup = $lastBackupAt ? (int) floor((time() - strtotime($lastBackupAt)) / 86400) : 999;
$backupHealthy = $lastBackupAt && $daysSinceBackup <= 7;

page_banner(
    'ZERO-TRUST SECURITY SHIELD · AES-256-GCM DISASTER RECOVERY VAULT',
    'Security &amp; Backup',
    'Vault',
    'Download military-grade AES-256-GCM encrypted backups (.caatobak), full SQL snapshots, verify archive integrity, and monitor live security defenses.',
    '<a href="' . url('settings', ['tab' => 'audit']) . '" class="btn btn-sm px-3 py-2" style="background:rgba(255,255,255,0.12);color:#fff;border:1px solid rgba(255,255,255,0.22)"><i class="bi bi-shield-check text-info me-1"></i> Immutable Audit Log</a>',
    [
        [count($inventory), 'DB Tables', 'info'],
        [number_format($grandTotalRows), 'Live Records', 'success'],
        [$backupHealthy ? 'Protected' : 'Due Now', 'Backup Status', $backupHealthy ? 'success' : 'warning'],
    ]
);
?>

<!-- 3D Security & Backup Telemetry Strip -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card stat stat-pro <?= $backupHealthy ? 'emerald' : 'amber' ?> h-100">
      <div class="stat-glow-orb"></div>
      <i class="bi bi-database-fill-lock stat-watermark"></i>
      <div class="stat-top">
        <div class="ico"><i class="bi bi-database-fill-lock"></i></div>
        <span class="stat-pill"><span class="stat-dot"></span> <?= $backupHealthy ? 'UP TO DATE' : 'ACTION RECOMMENDED' ?></span>
      </div>
      <div class="stat-body">
        <div class="num fs-4"><?= $lastBackupAt ? fmt_dt($lastBackupAt) : 'No Backup Yet' ?></div>
        <div class="stat-title"><?= e($lastBackupType) ?></div>
      </div>
      <div class="stat-foot">
        <span class="stat-sub"><i class="bi bi-clock-history"></i> Recommended: Weekly encrypted `.caatobak`</span>
        <div class="stat-spark"><div class="stat-spark-fill" style="width:<?= $backupHealthy ? 100 : 40 ?>%"></div></div>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card stat stat-pro brand h-100">
      <div class="stat-glow-orb"></div>
      <i class="bi bi-shield-lock-fill stat-watermark"></i>
      <div class="stat-top">
        <div class="ico"><i class="bi bi-shield-lock-fill"></i></div>
        <span class="stat-pill"><span class="stat-dot"></span> AES-256-GCM</span>
      </div>
      <div class="stat-body">
        <div class="num fs-4">Zero-Trust Active</div>
        <div class="stat-title">ENCRYPTED SESSIONS · PBKDF2 VAULT</div>
      </div>
      <div class="stat-foot">
        <span class="stat-sub"><i class="bi bi-fingerprint"></i> User-Agent bound &amp; CSRF protected</span>
        <div class="stat-spark"><div class="stat-spark-fill" style="width:100%"></div></div>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card stat stat-pro cyan h-100">
      <div class="stat-glow-orb"></div>
      <i class="bi bi-radar stat-watermark"></i>
      <div class="stat-top">
        <div class="ico"><i class="bi bi-radar"></i></div>
        <span class="stat-pill"><span class="stat-dot"></span> 24H THREAT MONITOR</span>
      </div>
      <div class="stat-body">
        <div class="num fs-4"><?= (int) $failedLogins24h ?> Failed Attempts</div>
        <div class="stat-title">FROM <?= (int) $blockedIps24h ?> UNIQUE IP(S) IN LAST 24H</div>
      </div>
      <div class="stat-foot">
        <span class="stat-sub"><i class="bi bi-ban"></i> Auto-blocks IP after 8 failed logins / 15m</span>
        <div class="stat-spark"><div class="stat-spark-fill" style="width:94%"></div></div>
      </div>
    </div>
  </div>
</div>

<?php if ($verifyResult): ?>
<div class="alert alert-success border-success shadow-sm mb-4 p-4">
  <div class="d-flex align-items-center gap-2 mb-2">
    <i class="bi bi-patch-check-fill fs-3 text-success"></i>
    <div>
      <h5 class="mb-0 fw-bold">Encrypted Backup Integrity Verified (100% Authentic &amp; Untampered)</h5>
      <small>Created: <strong><?= e($verifyResult['created_at']) ?></strong> by <strong><?= e($verifyResult['created_by']) ?></strong> · Gym: <strong><?= e($verifyResult['gym_name']) ?></strong> · Engine: <strong><?= e($verifyResult['version']) ?></strong></small>
    </div>
  </div>
  <div class="d-flex flex-wrap gap-2 mt-2">
    <?php foreach ($verifyResult['tables'] as $vt => $vc): ?>
      <span class="badge text-bg-dark font-monospace"><?= e($vt) ?>: <?= (int) $vc ?></span>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="row g-4 mb-4">
  <!-- 1. Download Encrypted Vault Backup (.caatobak) -->
  <div class="col-lg-6">
    <div class="card card-bento-panel shadow-sm h-100">
      <i class="bi bi-file-earmark-lock2-fill panel-watermark"></i>
      <div class="card-header d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
          <span class="panel-hdr-ico brand"><i class="bi bi-file-earmark-lock2-fill"></i></span>
          <div>
            <div class="lh-1">1. AES-256-GCM Encrypted Vault Backup</div>
            <small class="text-muted fw-normal" style="font-size:0.71rem">Unreadable by anyone without your secret encryption passphrase</small>
          </div>
        </div>
        <span class="badge text-bg-success">RECOMMENDED</span>
      </div>
      <div class="card-body p-4 position-relative" style="z-index:2">
        <form method="post" data-no-turbo="1">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="download_encrypted">
          <p class="small text-muted mb-3">
            Creates a compressed, military-grade <strong>AES-256-GCM + PBKDF2 (100,000 iterations)</strong> encrypted file (<code>.caatobak</code>) containing all <?= count($inventory) ?> tables, members, photos, payments &amp; settings. Safe to store on USB, email, or cloud drive.
          </p>
          <div class="mb-3">
            <label class="form-label small fw-semibold"><i class="bi bi-key-fill text-warning me-1"></i> Backup Encryption Passphrase (min 8 chars) *</label>
            <input type="password" name="vault_passphrase" minlength="8" class="form-control font-monospace" required autocomplete="new-password" placeholder="Create a secret passphrase to lock this backup file">
            <small class="text-muted" style="font-size:0.72rem">Remember this passphrase — nobody can decrypt the file without it.</small>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold"><i class="bi bi-shield-lock text-brand me-1"></i> Confirm Your Current Admin Password *</label>
            <input type="password" name="admin_password" class="form-control" required autocomplete="current-password" placeholder="Re-enter your Admin login password">
          </div>
          <button type="submit" class="btn btn-brand w-100 py-2 fw-bold">
            <i class="bi bi-cloud-arrow-down-fill me-1"></i> Generate &amp; Download Encrypted Vault (.caatobak)
          </button>
        </form>

        <hr class="my-4 opacity-25">

        <!-- Standard Full SQL Dump Option -->
        <form method="post" data-no-turbo="1">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="download_sql">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <strong class="small"><i class="bi bi-filetype-sql text-info me-1"></i> Standard MySQL / TiDB Dump (<code>.sql</code>)</strong>
            <span class="badge text-bg-secondary">Raw SQL</span>
          </div>
          <div class="input-group input-group-sm">
            <input type="password" name="admin_password" class="form-control" required autocomplete="current-password" placeholder="Confirm Admin password for .sql export">
            <button type="submit" class="btn btn-outline-info fw-semibold">
              <i class="bi bi-download me-1"></i> Download .SQL
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- 2. Verify or Restore Encrypted Backup (.caatobak) -->
  <div class="col-lg-6">
    <div class="card card-bento-panel shadow-sm h-100">
      <i class="bi bi-arrow-counterclockwise panel-watermark"></i>
      <div class="card-header d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
          <span class="panel-hdr-ico cyan"><i class="bi bi-arrow-counterclockwise"></i></span>
          <div>
            <div class="lh-1">2. Verify Integrity or Restore Encrypted Vault</div>
            <small class="text-muted fw-normal" style="font-size:0.71rem">Test-decrypt a backup safely or perform full disaster recovery</small>
          </div>
        </div>
        <span class="badge text-bg-info">RECOVERY</span>
      </div>
      <div class="card-body p-4 position-relative" style="z-index:2">
        <form method="post" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="verify_or_restore">

          <div class="mb-3">
            <label class="form-label small fw-semibold">Select Encrypted Vault File (<code>.caatobak</code>) *</label>
            <input type="file" name="backup_file" accept=".caatobak" class="form-control" required>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Backup Encryption Passphrase *</label>
            <input type="password" name="vault_passphrase" class="form-control font-monospace" required autocomplete="off" placeholder="Enter the passphrase used when encrypting">
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Operation Mode *</label>
            <select name="restore_mode" id="restoreModeSel" class="form-select" onchange="document.getElementById('restoreConfirmBox').classList.toggle('d-none', this.value !== 'restore')">
              <option value="verify">🔍 Verify &amp; Inspect Only (Safe — touches zero live data)</option>
              <option value="restore">⚠️ Full Disaster-Recovery Restore (Replaces live database)</option>
            </select>
          </div>

          <div id="restoreConfirmBox" class="mb-3 p-3 rounded-3 border border-danger bg-danger bg-opacity-10 d-none">
            <label class="form-label small fw-bold text-danger mb-1">Type <code>RESTORE_DATABASE</code> to confirm overwriting live tables:</label>
            <input type="text" name="confirm_word" class="form-control form-control-sm font-monospace border-danger" placeholder="RESTORE_DATABASE" autocomplete="off">
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Confirm Your Current Admin Password *</label>
            <input type="password" name="admin_password" class="form-control" required autocomplete="current-password" placeholder="Re-enter your Admin login password">
          </div>

          <button type="submit" class="btn btn-outline-brand w-100 py-2 fw-bold">
            <i class="bi bi-shield-check me-1"></i> Execute Vault Verification / Restore
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- 3. Active Zero-Trust Security Architecture Matrix & Live Table Inventory -->
<div class="row g-4">
  <div class="col-lg-5">
    <div class="card card-bento-panel shadow-sm h-100">
      <i class="bi bi-shield-shaded panel-watermark"></i>
      <div class="card-header d-flex align-items-center gap-2">
        <span class="panel-hdr-ico emerald"><i class="bi bi-shield-shaded"></i></span>
        <span>Active Security Controls Checklist</span>
      </div>
      <div class="list-group list-group-flush position-relative" style="z-index:2">
        <?php foreach ([
          ['AES-256-GCM Encrypted Auth Cookies', 'Session payload is encrypted & opaque; zero user/role data readable in browser cookies.'],
          ['Session Browser & Password Binding', 'Stolen cookies fail User-Agent verification; password changes revoke all other sessions.'],
          ['IP & Account Brute-Force Shield', 'Locks account after 5 bad passwords & blocks attacker IP after 8 failed attempts / 15m.'],
          ['Strict Branch IDOR Isolation', 'Receipts, attendance deletions & member records enforce branch-level RBAC boundaries.'],
          ['Immutable Security Audit Logs', 'Deleting records never erases audit_logs; every login, payment & export is logged with IP.'],
          ['CSP, HSTS & No-Store Cache Headers', 'Blocks clickjacking, hides PHP version & prevents Back-button data exposure after logout.'],
          ['TLS Encrypted Frankfurt Cloud DB', 'All database queries travel over encrypted TLS to TiDB Cloud (eu-central-1).'],
        ] as [$stTitle, $stDesc]): ?>
          <div class="list-group-item bg-transparent d-flex gap-3 align-items-start py-3">
            <i class="bi bi-check-circle-fill text-success fs-5 mt-1"></i>
            <div>
              <div class="fw-bold small"><?= e($stTitle) ?></div>
              <small class="text-muted"><?= e($stDesc) ?></small>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card card-bento-panel shadow-sm h-100">
      <i class="bi bi-table panel-watermark"></i>
      <div class="card-header d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
          <span class="panel-hdr-ico violet"><i class="bi bi-table"></i></span>
          <span>Live Cloud Database Table Inventory (Frankfurt `eu-central-1`)</span>
        </div>
        <span class="badge text-bg-dark font-monospace"><?= number_format($grandTotalRows) ?> Total Rows</span>
      </div>
      <div class="table-responsive position-relative" style="z-index:2;max-height:430px;overflow-y:auto">
        <table class="table table-sm table-hover table-pro-matrix align-middle mb-0">
          <thead>
            <tr><th class="ps-3">Table Name</th><th>Live Records</th><th class="pe-3 text-end">Vault Coverage</th></tr>
          </thead>
          <tbody>
          <?php foreach ($inventory as $inv): ?>
            <tr>
              <td class="ps-3 font-monospace fw-semibold"><i class="bi bi-hdd-stack text-brand me-2"></i><?= e($inv['table']) ?></td>
              <td><span class="fw-bold"><?= number_format($inv['rows']) ?></span> <small class="text-muted">rows</small></td>
              <td class="pe-3 text-end"><span class="badge text-bg-success"><i class="bi bi-lock-fill me-1"></i>Included</span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
