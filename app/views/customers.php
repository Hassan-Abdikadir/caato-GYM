<?php
$custActs = '';
if (Auth::can('customers.create')) {
  $custActs .= '<button type="button" class="btn btn-brand btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#quickRegModal"><i class="bi bi-person-plus-fill"></i> Register New Member</button>';
}
if (Auth::can('reports.view')) {
  $custActs .= '<a href="' . url('export', ['type' => 'customers', 'branch' => $br, 'format' => 'xlsx']) . '" class="btn btn-sm px-3 py-2" style="background:rgba(255,255,255,0.12);color:#fff;border:1px solid rgba(255,255,255,0.2)"><i class="bi bi-file-earmark-excel-fill text-success"></i> Export Excel</a>';
}
page_banner(
  '6 BRANCHES UNIFIED · CENTRALIZED PROFILE DATABASE',
  'Customer',
  'Directory',
  'Search, filter, and manage every member across all six CAATO FITNESS GYM branches from one unified cloud directory.',
  $custActs,
  [
    [(int) ($counts['total'] ?? 0), 'Total Members', 'info'],
    [(int) ($counts['active'] ?? 0), 'Active Passes', 'success'],
    [(int) ($counts['biometric'] ?? 0), 'Biometric IDs', 'warning'],
  ]
);
?>

<!-- 3D Bento KPI Strip -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card stat stat-pro brand h-100">
      <div class="stat-glow-orb"></div>
      <i class="bi bi-people-fill stat-watermark"></i>
      <div class="stat-top">
        <div class="ico"><i class="bi bi-people-fill"></i></div>
        <span class="stat-pill"><span class="stat-dot"></span>DIRECTORY</span>
      </div>
      <div class="stat-body">
        <div class="num"><?= (int) ($counts['total'] ?? 0) ?></div>
        <div class="stat-title">Registered Athletes</div>
      </div>
      <div class="stat-foot">
        <span class="stat-sub">Shared 6-Branch Profiles</span>
        <div class="stat-spark"><span class="stat-spark-fill"></span></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card stat stat-pro green h-100">
      <div class="stat-glow-orb"></div>
      <i class="bi bi-patch-check-fill stat-watermark"></i>
      <div class="stat-top">
        <div class="ico"><i class="bi bi-patch-check-fill"></i></div>
        <span class="stat-pill"><span class="stat-dot"></span>ACTIVE PASSES</span>
      </div>
      <div class="stat-body">
        <div class="num"><?= (int) ($counts['active'] ?? 0) ?></div>
        <div class="stat-title">Active Subscriptions</div>
      </div>
      <div class="stat-foot">
        <span class="stat-sub">Cleared for Biometric Gate</span>
        <div class="stat-spark"><span class="stat-spark-fill"></span></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card stat stat-pro cyan h-100">
      <div class="stat-glow-orb"></div>
      <i class="bi bi-fingerprint stat-watermark"></i>
      <div class="stat-top">
        <div class="ico"><i class="bi bi-fingerprint"></i></div>
        <span class="stat-pill"><span class="stat-dot"></span>BIOMETRIC ID</span>
      </div>
      <div class="stat-body">
        <div class="num"><?= (int) ($counts['biometric'] ?? 0) ?></div>
        <div class="stat-title">Biometric Door Enrolled</div>
      </div>
      <div class="stat-foot">
        <span class="stat-sub">Instant Turnstile Access</span>
        <div class="stat-spark"><span class="stat-spark-fill"></span></div>
      </div>
    </div>
  </div>
</div>

<!-- Quick Status Filter Pills -->
<div class="d-flex flex-wrap gap-2 mb-3">
  <?php foreach ([
    '' => ['All Members', 'bi-people-fill'],
    'active' => ['Active Passes', 'bi-patch-check-fill text-success'],
    'expired' => ['Expired', 'bi-hourglass-bottom text-danger'],
    'pending' => ['Unpaid / Pending', 'bi-exclamation-circle-fill text-warning'],
    'suspended' => ['Suspended', 'bi-pause-circle-fill text-secondary'],
    'none' => ['No Plan', 'bi-dash-circle text-muted']
  ] as $k => [$lbl, $ic]): ?>
    <a href="<?= url('customers', array_filter(['q' => $q, 'branch' => $br, 'status' => $k])) ?>" class="btn btn-sm <?= $st === $k ? 'btn-brand' : 'btn-outline-secondary' ?>">
      <i class="bi <?= $ic ?>"></i> <?= $lbl ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="card card-bento-panel shadow-sm">
  <i class="bi bi-people-fill panel-watermark"></i>
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2">
      <span class="panel-hdr-ico brand"><i class="bi bi-people-fill"></i></span>
      <div>
        <div class="lh-1">Unified Athlete Directory</div>
        <small class="text-muted fw-normal" style="font-size:0.71rem;font-family:'Outfit'">360° Profiles, Biometric Tokens, WhatsApp Reminders &amp; PVC Cards</small>
      </div>
    </div>
    <span class="badge text-bg-secondary"><?= (int) $pg['total'] ?> Record(s)</span>
  </div>

  <div class="card-body p-3 bg-body-tertiary border-bottom position-relative" style="z-index:2">
    <form class="row g-2 align-items-center" method="get">
      <input type="hidden" name="page" value="customers">
      <div class="col-md-5">
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input name="q" value="<?= e($q) ?>" class="form-control" placeholder="Search member name, phone, ID (CF-...) or fingerprint token…">
        </div>
      </div>
      <?php if (Auth::canManageBranches()): ?>
      <div class="col-md-3">
        <select name="branch" class="form-select">
          <?= opts($allBranches, $br, 'id', 'name', 'Home Facility: All Branches') ?>
        </select>
      </div>
      <?php else: ?>
      <div class="col-md-3">
        <div class="form-control bg-body-secondary fw-semibold text-truncate">
          <i class="bi bi-geo-alt-fill text-danger me-1"></i> <?= e(short_branch(Auth::user()['branch_name'] ?? '')) ?>
        </div>
      </div>
      <?php endif; ?>
      <div class="col-md-2">
        <select name="status" class="form-select">
          <option value="">Status: Any</option>
          <?php foreach (['active', 'expired', 'pending', 'suspended', 'cancelled', 'none'] as $s): ?>
            <option value="<?= $s ?>" <?= $st === $s ? 'selected' : '' ?>><?= $s === 'none' ? 'No membership' : ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-grid">
        <button class="btn btn-brand"><i class="bi bi-funnel-fill"></i> Filter</button>
      </div>
    </form>
  </div>

  <div class="table-responsive position-relative" style="z-index:2">
    <table class="table table-hover table-pro-matrix align-middle mb-0">
      <thead>
        <tr>
          <th class="ps-4" style="width:58px">Photo</th>
          <th>Member Identity</th>
          <th>Contact &amp; Goal</th>
          <th>Home Facility</th>
          <th>Subscription</th>
          <th>Status</th>
          <th>Expiry &amp; Visits</th>
          <th class="pe-4 text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="ps-4"><img width="38" height="38" class="avatar" src="<?= photo_url($r['profile_picture']) ?>" alt=""></td>
          <td>
            <a class="branch-node-title d-block text-decoration-none" href="<?= url('customer_view', ['id' => $r['id']]) ?>"><?= e($r['full_name']) ?></a>
            <small class="text-muted font-monospace">
              <?= e($r['customer_code']) ?>
              <?php if (!empty($r['fingerprint_id'])): ?>
                <span class="badge text-bg-success ms-1" title="Biometric Door Enrolled: <?= e($r['fingerprint_id']) ?>"><i class="bi bi-fingerprint"></i> <?= e($r['fingerprint_id']) ?></span>
              <?php endif; ?>
            </small>
          </td>
          <td>
            <div class="text-nowrap small fw-semibold"><i class="bi bi-telephone me-1 text-muted"></i><?= e($r['phone']) ?></div>
            <small class="text-muted d-block text-truncate" style="max-width:190px"><i class="bi bi-clock text-info me-1"></i><?= e($r['shift'] ?? 'All Shifts') ?></small>
          </td>
          <td>
            <span class="small fw-semibold"><i class="bi bi-geo-alt-fill text-danger me-1"></i><?= e(short_branch($r['reg_branch'])) ?></span>
            <?php if (!empty($r['trainer_name'])): ?>
              <small class="text-muted d-block"><i class="bi bi-trophy-fill text-warning me-1"></i><?= e($r['trainer_name']) ?></small>
            <?php endif; ?>
          </td>
          <td><span class="badge text-bg-light border"><?= e($r['plan_name'] ?: '—') ?></span></td>
          <td>
            <?= badge($r['eff_status']) ?>
            <?= $r['ms_id'] && $r['payment_status'] !== 'paid' ? badge($r['payment_status']) : '' ?>
          </td>
          <td>
            <div class="small fw-bold"><?= fmt_date($r['end_date']) ?></div>
            <small class="text-muted"><?= (int) ($r['total_visits'] ?? 0) ?> visits</small>
          </td>
          <td class="pe-4 text-end text-nowrap">
            <?php
              $cDaysLeft = !empty($r['end_date']) ? (int) floor((strtotime($r['end_date']) - strtotime(date('Y-m-d'))) / 86400) : 999;
              if ($r['eff_status'] === 'expired'):
                $cWaMsg = build_expiry_customer_message($r, 'expired');
                $cWaTitle = 'Dir Fariinta WhatsApp (Lacagtii way ka dhamaatay — Dib isku diiwaan geli)';
                $cWaLbl = 'Expired WA';
              elseif ($r['eff_status'] === 'active' && $cDaysLeft <= (int) setting('expiry_warning_days', '5')):
                $cWaMsg = build_expiry_customer_message($r, '5day');
                $cWaTitle = 'Dir Fariinta WhatsApp (5-Maalmood Digniin)';
                $cWaLbl = '5-Day WA';
              else:
                $cWaMsg = "Asc {$r['full_name']} ({$r['customer_code']}), fariin ka socota Manager-ka CAATO FITNESS GYM!";
                $cWaTitle = 'U dir WhatsApp lambarka ' . $r['phone'];
                $cWaLbl = '';
              endif;
            ?>
            <a class="btn btn-sm btn-whatsapp py-1 px-2" target="_blank" href="<?= e(whatsapp_url($r['phone'], $cWaMsg)) ?>" onclick="return sendManagerWhatsApp(event, <?= (int) $r['id'] ?>, '<?= $r['eff_status'] === 'expired' ? 'expired' : ($cDaysLeft <= 5 ? '5day' : 'welcome') ?>', this.href)" title="<?= e($cWaTitle) ?>">
              <i class="bi bi-whatsapp"></i><?= $cWaLbl ? ' <span class="small">' . e($cWaLbl) . '</span>' : '' ?>
            </a>
            <a class="btn btn-sm btn-outline-secondary py-1 px-2" target="_blank" href="<?= url('customer_card', ['id' => $r['id']]) ?>" title="Digital PVC ID Card">
              <i class="bi bi-person-vcard-fill"></i>
            </a>
            <a class="btn btn-sm btn-outline-brand py-1 px-2" href="<?= url('customer_view', ['id' => $r['id']]) ?>">
              <i class="bi bi-person-bounding-box"></i> 360°
            </a>
            <?php if (Auth::isSuper() || Auth::role() === 'branch_manager'): ?>
            <form method="post" action="<?= url('customer_delete') ?>" class="d-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $r['id'] ?>">
              <button class="btn btn-sm btn-outline-danger py-1 px-2" data-confirm="DELETE customer <?= e($r['full_name']) ?>? This action cannot be undone!">
                <i class="bi bi-trash3-fill"></i>
              </button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; if (!$rows): ?>
        <tr>
          <td colspan="8" class="text-center text-muted py-5">
            <i class="bi bi-people fs-2 d-block mb-2"></i>
            No customers match your search criteria.
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer bg-transparent py-3 position-relative" style="z-index:2"><?= pager($pg) ?></div>
</div>

<?php if (Auth::can('customers.create')):
  $qPlans = DB::cacheGet('ms_plans_active', 120);
  if (!is_array($qPlans)) {
    $qPlans = DB::all("SELECT * FROM membership_plans WHERE status='active' ORDER BY duration_days");
    DB::cacheSet('ms_plans_active', $qPlans);
  }
  $qMethods = DB::cacheGet('pay_methods_active', 120);
  if (!is_array($qMethods)) {
    $qMethods = DB::all("SELECT * FROM payment_methods WHERE status='active' ORDER BY id");
    DB::cacheSet('pay_methods_active', $qMethods);
  }
  $qMaxCid = (int) DB::val('SELECT COALESCE(MAX(id), 0) FROM customers');
  $qMaxFp  = (int) DB::val("SELECT COALESCE(MAX(CAST(fingerprint_id AS UNSIGNED)), 0) FROM customers WHERE fingerprint_id REGEXP '^[0-9]+$'");
  $qNextId = (string) (max($qMaxCid, $qMaxFp) + 1);
  $qBranches = $allBranches ?? (Auth::canManageBranches() ? DB::all('SELECT id, name FROM branches ORDER BY id') : []);
?>
<div class="modal fade" id="quickRegModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg overflow-hidden" style="background: linear-gradient(145deg, rgba(15,23,42,0.98), rgba(19,27,46,0.99)); border: 1px solid rgba(255,87,34,0.28) !important; border-radius: 18px;">
      <div class="modal-header border-0 py-3 px-4" style="background: linear-gradient(90deg, rgba(255,87,34,0.18), rgba(225,29,72,0.08), transparent); border-bottom: 1px solid rgba(255,255,255,0.08) !important;">
        <div class="d-flex align-items-center gap-2">
          <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:36px;height:36px;background:linear-gradient(135deg,#ff5722,#e11d48);">
            <i class="bi bi-person-plus-fill text-white"></i>
          </div>
          <h5 class="modal-title fw-bold text-white mb-0" style="font-family:'Barlow Condensed',sans-serif;font-size:1.3rem;">
            Registration <span style="color:#ff5722;">Modal</span>
          </h5>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="post" action="<?= url('customer_register') ?>" class="modal-body p-4">
        <?= csrf_field() ?>
        <?php if (Auth::canManageBranches()): ?>
          <div class="mb-2">
            <label class="form-label small fw-semibold text-muted mb-1">Home Branch</label>
            <select name="branch_id" class="form-select form-select-sm bg-dark text-white border-secondary border-opacity-50">
              <?php foreach ($qBranches as $qb): ?>
                <option value="<?= $qb['id'] ?>" <?= (int) Auth::branchId() === (int) $qb['id'] ? 'selected' : '' ?>><?= e($qb['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>
        <div class="mb-2">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label small fw-semibold text-white mb-0">ID (Fingerprint):</label>
            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25" id="modalFpBadge" style="font-size:0.68rem">
              <i class="bi bi-broadcast me-1"></i>Waiting for ZKTeco…
            </span>
          </div>
          <input type="text" name="fingerprint_id" id="modalFpInput" class="form-control bg-dark text-white border-secondary border-opacity-50 fw-semibold font-monospace" value="" placeholder="Touch ZKTeco device or scan finger…">
        </div>
        <div class="mb-2">
          <label class="form-label small fw-semibold text-white mb-1">Name: <span class="text-danger">*</span></label>
          <input type="text" name="full_name" required class="form-control bg-dark text-white border-secondary border-opacity-50" placeholder="Full Name">
        </div>
        <div class="mb-2">
          <label class="form-label small fw-semibold text-white mb-1">Phone: <span class="text-danger">*</span></label>
          <input type="text" name="phone" required class="form-control bg-dark text-white border-secondary border-opacity-50" placeholder="e.g. 614893896">
        </div>
        <div class="row g-2 mb-2">
          <div class="col-7">
            <label class="form-label small fw-semibold text-white mb-1">Amount:</label>
            <div class="input-group">
              <span class="input-group-text bg-dark border-secondary border-opacity-50 text-success fw-bold">$</span>
              <input type="number" step="0.01" min="0" name="amount" id="modalRegAmount" class="form-control bg-dark text-white border-secondary border-opacity-50 fw-semibold" value="0">
            </div>
          </div>
          <div class="col-5">
            <label class="form-label small fw-semibold text-white mb-1">Method:</label>
            <select name="method_id" class="form-select bg-dark text-white border-secondary border-opacity-50">
              <?php foreach ($qMethods as $qm): ?>
                <option value="<?= $qm['id'] ?>"><?= e($qm['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-semibold text-white mb-1">Gender:</label>
          <select name="gender" required class="form-select bg-dark text-white border-secondary border-opacity-50">
            <option value="male">Rag (Male)</option>
            <option value="female">Dumar (Female)</option>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-semibold text-white mb-1">Shift:</label>
          <select name="shift" class="form-select bg-dark text-white border-secondary border-opacity-50">
            <option value="Subax">Subax (Morning)</option>
            <option value="Galab">Galab (Afternoon)</option>
            <option value="Habeen">Habeen (Evening)</option>
            <option value="All Shifts">All Shifts</option>
          </select>
        </div>
        <div class="mb-2">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label small fw-semibold text-white mb-0">Date_end:</label>
            <div class="d-flex gap-1">
              <?php foreach (array_slice($qPlans, 0, 3) as $qpl): ?>
                <button type="button" class="btn btn-xs px-2 py-0 modal-quick-dur"
                        data-days="<?= (int) $qpl['duration_days'] ?>"
                        data-price="<?= (float) $qpl['price'] ?>"
                        data-plan="<?= (int) $qpl['id'] ?>"
                        style="font-size:0.68rem;background:rgba(6,182,212,0.14);color:#22d3ee;border:1px solid rgba(6,182,212,0.3);border-radius:6px;">
                  <?= e($qpl['name']) ?> ($<?= number_format((float) $qpl['price'], 0) ?>)
                </button>
              <?php endforeach; ?>
            </div>
          </div>
          <input type="hidden" name="plan_id" id="modalRegPlanId" value="<?= (int) ($qPlans[0]['id'] ?? 0) ?>">
          <input type="date" name="date_end" id="modalRegDateEnd" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" class="form-control bg-dark text-white border-secondary border-opacity-50">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold text-white mb-1">Information:</label>
          <input type="text" name="information" class="form-control bg-dark text-white border-secondary border-opacity-50" value="No Information">
        </div>
        <div class="d-flex justify-content-end gap-2 pt-2 border-top border-secondary border-opacity-25">
          <button type="button" class="btn px-4 py-2 fw-semibold" data-bs-dismiss="modal" style="background:rgba(225,29,72,0.16);color:#fb7185;border:1px solid rgba(225,29,72,0.35);">
            Close
          </button>
          <button type="submit" class="btn btn-brand px-4 py-2 fw-bold shadow">
            Insert
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
document.querySelectorAll('.modal-quick-dur').forEach(btn => {
  btn.addEventListener('click', () => {
    const days = Math.max(1, parseInt(btn.dataset.days || '30', 10) - 1);
    const price = parseFloat(btn.dataset.price || '0');
    const planId = btn.dataset.plan || '';
    const d = new Date();
    d.setDate(d.getDate() + days);
    const yyyy = d.getFullYear();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    document.getElementById('modalRegDateEnd').value = `${yyyy}-${mm}-${dd}`;
    if (price > 0) document.getElementById('modalRegAmount').value = price;
    if (planId) document.getElementById('modalRegPlanId').value = planId;
  });
});

let modalFpLastId = 0, modalFpTimer = null;
async function pollModalFingerprint() {
  try {
    const brSel = document.querySelector('#quickRegModal select[name="branch_id"]');
    const br = brSel ? brSel.value : '';
    const res = await fetch(`${CAATO.api}&action=live_fp_capture&last_id=${modalFpLastId}&branch_id=${encodeURIComponent(br)}`);
    const j = await res.json();
    if (!j.ok) return;
    const wasInit = (modalFpLastId === 0);
    modalFpLastId = j.latest_id || modalFpLastId;
    if (wasInit || !j.captured) return;

    const inp = document.getElementById('modalFpInput');
    const badge = document.getElementById('modalFpBadge');
    if (j.duplicate) {
      badge.className = 'badge bg-danger bg-opacity-25 text-danger border border-danger';
      badge.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-1"></i>FP #${j.pin} belongs to ${j.owner}`;
      inp.style.borderColor = '#f43f5e';
    } else {
      inp.value = j.pin;
      inp.style.borderColor = '#10b981';
      badge.className = 'badge bg-success bg-opacity-25 text-success border border-success';
      badge.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i>Captured ZKTeco FP #${j.pin}`;
    }
  } catch (e) {}
}
const qModalEl = document.getElementById('quickRegModal');
if (qModalEl) {
  qModalEl.addEventListener('shown.bs.modal', () => {
    modalFpLastId = 0;
    pollModalFingerprint();
    modalFpTimer = setInterval(pollModalFingerprint, 1500);
  });
  qModalEl.addEventListener('hidden.bs.modal', () => {
    if (modalFpTimer) { clearInterval(modalFpTimer); modalFpTimer = null; }
  });
}
</script>
<?php endif; ?>
