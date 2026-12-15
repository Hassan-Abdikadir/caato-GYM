<?php
$branches = Auth::canManageBranches() ? DB::all('SELECT id, name FROM branches ORDER BY id') : [];
$defaultMethodId = (int) ($v['method_id'] ?? ($methods[0]['id'] ?? 0));
$defaultGender = $v['gender'] ?? 'male';
$defaultShift = $v['shift'] ?? 'Subax';
$defaultEnd = $v['date_end'] ?? date('Y-m-d', strtotime('+30 days'));
?>
<div class="row justify-content-center">
  <div class="col-12 col-md-9 col-lg-7 col-xl-6">
    <div class="card card-bento-panel shadow-lg border-0 overflow-hidden" style="background: linear-gradient(145deg, rgba(15,23,42,0.96), rgba(19,27,46,0.98)); border: 1px solid rgba(255,87,34,0.22) !important;">
      <i class="bi bi-person-plus-fill panel-watermark"></i>

      <!-- Header Bar in CAATO OS Brand Style -->
      <div class="card-header d-flex align-items-center justify-content-between py-3 px-4" style="background: linear-gradient(90deg, rgba(255,87,34,0.16), rgba(225,29,72,0.08), transparent); border-bottom: 1px solid rgba(255,255,255,0.08);">
        <div class="d-flex align-items-center gap-3">
          <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:42px;height:42px;background:linear-gradient(135deg,#ff5722,#e11d48);box-shadow:0 6px 16px rgba(255,87,34,0.35);">
            <i class="bi bi-person-plus-fill text-white fs-5"></i>
          </div>
          <div>
            <h5 class="mb-0 fw-bold text-white" style="font-family:'Barlow Condensed',sans-serif;letter-spacing:0.5px;font-size:1.35rem;">
              Registration <span style="color:#ff5722;">Modal</span>
            </h5>
            <div class="small text-muted">6-Branch Unified Member &amp; Biometric Enrollment</div>
          </div>
        </div>
        <a href="<?= url('customers') ?>" class="btn btn-sm btn-outline-secondary rounded-circle" style="width:32px;height:32px;padding:0;display:grid;place-items:center;" title="Close">
          <i class="bi bi-x-lg"></i>
        </a>
      </div>

      <form method="post" class="card-body p-4">
        <?= csrf_field() ?>

        <?php if (Auth::canManageBranches()): ?>
          <div class="mb-3">
            <label class="form-label small fw-semibold text-uppercase text-muted mb-1">Home Branch</label>
            <select name="branch_id" class="form-select bg-dark text-white border-secondary border-opacity-50">
              <?php foreach ($branches as $b): ?>
                <option value="<?= $b['id'] ?>" <?= (int) ($v['branch_id'] ?? Auth::branchId()) === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <!-- 1. ID -->
        <div class="mb-3">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label small fw-semibold text-white mb-0">
              ID: <span class="text-info fw-normal ms-1">(Member / Fingerprint ID)</span>
            </label>
            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25" id="regFpBadge">
              <i class="bi bi-broadcast me-1"></i>Waiting for ZKTeco Touch…
            </span>
          </div>
          <div class="input-group">
            <span class="input-group-text bg-dark border-secondary border-opacity-50 text-warning"><i class="bi bi-fingerprint"></i></span>
            <input type="text" name="fingerprint_id" id="regFpInput" class="form-control bg-dark text-white border-secondary border-opacity-50 fw-semibold font-monospace"
                   value="<?= e($v['fingerprint_id'] ?? '') ?>" placeholder="Touch ZKTeco device or scan finger…">
          </div>
        </div>

        <!-- 2. Name -->
        <div class="mb-3">
          <label class="form-label small fw-semibold text-white mb-1">Name: <span class="text-danger">*</span></label>
          <input type="text" name="full_name" required autofocus
                 class="form-control bg-dark text-white border-secondary border-opacity-50"
                 value="<?= e($v['full_name'] ?? '') ?>" placeholder="Full Name">
        </div>

        <!-- 3. Phone -->
        <div class="mb-3">
          <label class="form-label small fw-semibold text-white mb-1">Phone: <span class="text-danger">*</span></label>
          <input type="text" name="phone" required
                 class="form-control bg-dark text-white border-secondary border-opacity-50"
                 value="<?= e($v['phone'] ?? '') ?>" placeholder="e.g. 614893896">
        </div>

        <!-- 4. Amount & Payment Method -->
        <div class="row g-2 mb-3">
          <div class="col-sm-7">
            <label class="form-label small fw-semibold text-white mb-1">Amount:</label>
            <div class="input-group">
              <span class="input-group-text bg-dark border-secondary border-opacity-50 text-success fw-bold">$</span>
              <input type="number" step="0.01" min="0" name="amount" id="regAmount"
                     class="form-control bg-dark text-white border-secondary border-opacity-50 fw-semibold"
                     value="<?= e($v['amount'] ?? '0') ?>">
            </div>
          </div>
          <div class="col-sm-5">
            <label class="form-label small fw-semibold text-white mb-1">Method:</label>
            <select name="method_id" class="form-select bg-dark text-white border-secondary border-opacity-50">
              <?php foreach ($methods as $m): ?>
                <option value="<?= $m['id'] ?>" <?= $defaultMethodId === (int) $m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- 5. Gender (Rag / Dumar) -->
        <div class="mb-3">
          <label class="form-label small fw-semibold text-white mb-1">Gender:</label>
          <select name="gender" required class="form-select bg-dark text-white border-secondary border-opacity-50">
            <option value="male" <?= $defaultGender === 'male' ? 'selected' : '' ?>>Rag (Male)</option>
            <option value="female" <?= $defaultGender === 'female' ? 'selected' : '' ?>>Dumar (Female)</option>
          </select>
        </div>

        <!-- 6. Shift -->
        <div class="mb-3">
          <label class="form-label small fw-semibold text-white mb-1">Shift:</label>
          <select name="shift" class="form-select bg-dark text-white border-secondary border-opacity-50">
            <?php foreach (['Subax' => 'Subax (Morning)', 'Galab' => 'Galab (Afternoon)', 'Habeen' => 'Habeen (Evening)', 'All Shifts' => 'All Shifts (Full Day)'] as $sv => $sl): ?>
              <option value="<?= $sv ?>" <?= $defaultShift === $sv ? 'selected' : '' ?>><?= $sl ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- 7. Date_end -->
        <div class="mb-3">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label small fw-semibold text-white mb-0">Date_end:</label>
            <div class="d-flex gap-1">
              <?php if (!empty($plans)): foreach (array_slice($plans, 0, 3) as $pl): ?>
                <button type="button" class="btn btn-xs px-2 py-0 quick-dur-btn"
                        data-days="<?= (int) $pl['duration_days'] ?>"
                        data-price="<?= (float) $pl['price'] ?>"
                        data-plan="<?= (int) $pl['id'] ?>"
                        style="font-size:0.7rem;background:rgba(6,182,212,0.14);color:#22d3ee;border:1px solid rgba(6,182,212,0.3);border-radius:6px;">
                  <?= e($pl['name']) ?> ($<?= number_format((float) $pl['price'], 0) ?>)
                </button>
              <?php endforeach; endif; ?>
            </div>
          </div>
          <input type="hidden" name="plan_id" id="regPlanId" value="<?= (int) ($v['plan_id'] ?? ($plans[0]['id'] ?? 0)) ?>">
          <input type="date" name="date_end" id="regDateEnd" min="<?= date('Y-m-d') ?>"
                 class="form-control bg-dark text-white border-secondary border-opacity-50"
                 value="<?= e($defaultEnd) ?>">
        </div>

        <!-- 8. Information -->
        <div class="mb-4">
          <label class="form-label small fw-semibold text-white mb-1">Information:</label>
          <input type="text" name="information"
                 class="form-control bg-dark text-white border-secondary border-opacity-50"
                 value="<?= e($v['information'] ?? 'No Information') ?>" placeholder="No Information">
        </div>

        <!-- Actions: Close & Insert -->
        <div class="d-flex justify-content-end gap-2 pt-2 border-top border-secondary border-opacity-25">
          <a href="<?= url('customers') ?>" class="btn px-4 py-2 fw-semibold"
             style="background:rgba(225,29,72,0.16);color:#fb7185;border:1px solid rgba(225,29,72,0.35);">
            <i class="bi bi-x-circle me-1"></i> Close
          </a>
          <button type="submit" class="btn btn-brand px-4 py-2 fw-bold shadow">
            <i class="bi bi-check2-circle me-1"></i> Insert
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.quick-dur-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const days = Math.max(1, parseInt(btn.dataset.days || '30', 10) - 1);
    const price = parseFloat(btn.dataset.price || '0');
    const planId = btn.dataset.plan || '';
    const d = new Date();
    d.setDate(d.getDate() + days);
    const yyyy = d.getFullYear();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    document.getElementById('regDateEnd').value = `${yyyy}-${mm}-${dd}`;
    if (price > 0) document.getElementById('regAmount').value = price;
    if (planId) document.getElementById('regPlanId').value = planId;
  });
});

// Live ZKTeco Fingerprint Capture (auto-fills ID when customer touches ZKTeco device)
let regFpLastId = 0;
async function pollRegFingerprint() {
  try {
    const brSel = document.querySelector('select[name="branch_id"]');
    const br = brSel ? brSel.value : '';
    const res = await fetch(`${CAATO.api}&action=live_fp_capture&last_id=${regFpLastId}&branch_id=${encodeURIComponent(br)}`);
    const j = await res.json();
    if (!j.ok) return;
    const wasInit = (regFpLastId === 0);
    regFpLastId = j.latest_id || regFpLastId;
    if (wasInit || !j.captured) return;

    const inp = document.getElementById('regFpInput');
    const badge = document.getElementById('regFpBadge');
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
pollRegFingerprint();
setInterval(pollRegFingerprint, 1500);
</script>
