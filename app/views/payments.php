<?php
$payActs = Auth::can('reports.view')
  ? '<a href="' . url('export', ['type' => 'daily_payments', 'branch' => $br, 'date_from' => $df, 'date_to' => $dt, 'format' => 'xlsx']) . '" class="btn btn-sm px-3 py-2" style="background:rgba(255,255,255,0.12);color:#fff;border:1px solid rgba(255,255,255,0.2)"><i class="bi bi-file-earmark-excel-fill text-success"></i> Export Excel</a>'
  : '';
page_banner(
  'MULTI-BRANCH REVENUE · EVC PLUS / SALAAM BANK / E-DAHAB',
  'Financial &amp;',
  'Payment Console',
  'Track verified membership payments, collect outstanding balances, and issue 80mm thermal or PDF receipts.',
  $payActs,
  $tab === 'pending'
    ? [[money($outstanding), 'Outstanding Due', 'danger'], [count($rows), 'Unpaid Accounts', 'warning']]
    : [[money($sum), 'Filtered Total', 'success'], [(int) ($pg['total'] ?? 0), 'Verified Txns', 'info']]
);
?>

<!-- 3D Holographic KPI Summary Strip -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card stat stat-pro <?= $tab === 'pending' ? 'red' : 'emerald' ?>">
      <div class="stat-glow-orb"></div>
      <i class="bi <?= $tab === 'pending' ? 'bi-exclamation-octagon-fill' : 'bi-cash-stack' ?> stat-watermark"></i>
      <div class="stat-top">
        <div class="ico"><i class="bi <?= $tab === 'pending' ? 'bi-exclamation-octagon-fill' : 'bi-cash-stack' ?>"></i></div>
        <div class="stat-meta-right">
          <span class="stat-pill"><span class="stat-dot"></span> <?= $tab === 'pending' ? 'Receivables' : 'Verified Ledger' ?></span>
        </div>
      </div>
      <div class="stat-body">
        <div class="num"><?= $tab === 'pending' ? money($outstanding) : money($sum) ?></div>
        <div class="stat-title"><?= $tab === 'pending' ? 'OUTSTANDING BALANCE DUE' : 'FILTERED VERIFIED REVENUE' ?></div>
      </div>
      <div class="stat-foot">
        <span class="stat-sub"><i class="bi bi-shield-check"></i> Zero-cash electronic gateway ledger</span>
        <div class="stat-spark"><div class="stat-spark-fill" style="width:90%"></div></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card stat stat-pro <?= $tab === 'pending' ? 'amber' : 'cyan' ?>">
      <div class="stat-glow-orb"></div>
      <i class="bi bi-receipt-cutoff stat-watermark"></i>
      <div class="stat-top">
        <div class="ico"><i class="bi bi-receipt-cutoff"></i></div>
        <div class="stat-meta-right">
          <span class="stat-pill"><span class="stat-dot"></span> Audit Count</span>
        </div>
      </div>
      <div class="stat-body">
        <div class="num"><?= $tab === 'pending' ? count($rows) : (int) ($pg['total'] ?? count($rows)) ?></div>
        <div class="stat-title"><?= $tab === 'pending' ? 'ACCOUNTS WITH BALANCE' : 'VERIFIED TRANSACTIONS' ?></div>
      </div>
      <div class="stat-foot">
        <span class="stat-sub"><i class="bi bi-printer-fill"></i> Thermal 80mm &amp; PDF receipts ready</span>
        <div class="stat-spark"><div class="stat-spark-fill" style="width:82%"></div></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card stat stat-pro brand">
      <div class="stat-glow-orb"></div>
      <i class="bi bi-phone-vibrate-fill stat-watermark"></i>
      <div class="stat-top">
        <div class="ico"><i class="bi bi-phone-vibrate-fill"></i></div>
        <div class="stat-meta-right">
          <span class="stat-pill"><span class="stat-dot"></span> Channels</span>
        </div>
      </div>
      <div class="stat-body">
        <div class="num"><?= count($methods) ?> Gateways</div>
        <div class="stat-title">EVC PLUS · SALAAM · E-DAHAB</div>
      </div>
      <div class="stat-foot">
        <span class="stat-sub"><i class="bi bi-building-check"></i> Synchronized across all 6 branches</span>
        <div class="stat-spark"><div class="stat-spark-fill" style="width:100%"></div></div>
      </div>
    </div>
  </div>
</div>

<ul class="nav nav-tabs mb-4">
  <li class="nav-item">
    <a class="nav-link <?= $tab === 'all' ? 'active' : '' ?>" href="<?= url('payments') ?>">
      <i class="bi bi-clock-history me-1"></i> Verified Payment History
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= $tab === 'pending' ? 'active' : '' ?>" href="<?= url('payments', ['tab' => 'pending']) ?>">
      <i class="bi bi-exclamation-octagon-fill text-warning me-1"></i> Outstanding Balances &amp; Unpaid
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= $tab === 'reconcile' ? 'active' : '' ?>" href="<?= url('payments', ['tab' => 'reconcile']) ?>">
      <i class="bi bi-safe2-fill text-success me-1"></i> Cashier Audit &amp; Shift Closing
    </a>
  </li>
</ul>

<?php if ($tab === 'reconcile'): ?>
<div class="card card-bento-panel mb-4 shadow-sm">
  <i class="bi bi-safe2-fill panel-watermark"></i>
  <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between gap-3 position-relative" style="z-index:1">
    <div>
      <div class="fw-bold fs-6"><i class="bi bi-shield-lock-fill text-success me-1"></i> Daily Cashier Audit &amp; Shift Reconciliation (<?= fmt_date($shiftDate) ?>)</div>
      <small class="text-muted">Inspect every receptionist/cashier's exact collections per branch and lock the day to prevent any edits or voids.</small>
    </div>
    <form method="get" class="d-flex flex-wrap gap-2 align-items-center">
      <input type="hidden" name="page" value="payments">
      <input type="hidden" name="tab" value="reconcile">
      <input type="date" name="shift_date" value="<?= e($shiftDate) ?>" class="form-control form-control-sm" style="width:auto">
      <?php if (Auth::canManageBranches()): ?>
        <select name="branch" class="form-select form-select-sm" style="width:auto">
          <?= opts(branch_list(false), $br, 'id', 'name', 'All Branches') ?>
        </select>
      <?php endif; ?>
      <button class="btn btn-sm btn-brand"><i class="bi bi-funnel-fill"></i> Load Shift</button>
    </form>
  </div>
</div>

<div class="card card-bento-panel shadow-sm">
  <i class="bi bi-person-check-fill panel-watermark"></i>
  <div class="card-header d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center gap-2">
      <span class="panel-hdr-ico emerald"><i class="bi bi-person-check-fill"></i></span>
      <span>Cashier Breakdown — <?= fmt_date($shiftDate) ?></span>
    </div>
    <span class="badge text-bg-success fs-6">Day Total: <?= money($sum) ?> (<?= (int) ($totTx ?? 0) ?> txns)</span>
  </div>
  <div class="table-responsive position-relative" style="z-index:2">
    <table class="table table-hover table-pro-matrix align-middle mb-0">
      <thead>
        <tr>
          <th class="ps-3">Cashier / Staff</th>
          <th>Branch</th>
          <th>Memberships</th>
          <th>POS Bar</th>
          <th>Total Collected</th>
          <th>Txns</th>
          <th>Shift Status</th>
          <th class="pe-3 text-end">Reconcile &amp; Lock</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach (($cashiers ?? []) as $cs):
        $cTot = (float) $cs['ms_amt'] + (float) $cs['pos_amt'];
        $cTx  = (int) $cs['ms_cnt'] + (int) $cs['pos_cnt'];
        $isClosed = ($cs['shift_status'] ?? '') === 'closed';
      ?>
        <tr>
          <td class="ps-3">
            <div class="fw-bold"><?= e($cs['full_name']) ?></div>
            <small class="text-muted font-monospace"><?= e($cs['username']) ?> · <?= e($cs['role_label']) ?></small>
          </td>
          <td><span class="badge text-bg-dark font-monospace"><?= e($cs['branch_code']) ?></span> <small><?= e(short_branch($cs['branch_name'])) ?></small></td>
          <td><?= money($cs['ms_amt']) ?> <small class="text-muted">(<?= (int) $cs['ms_cnt'] ?>)</small></td>
          <td><?= money($cs['pos_amt']) ?> <small class="text-muted">(<?= (int) $cs['pos_cnt'] ?>)</small></td>
          <td><strong class="text-success fs-6"><?= money($cTot) ?></strong></td>
          <td><span class="badge text-bg-light border"><?= $cTx ?></span></td>
          <td>
            <?php if ($isClosed): ?>
              <span class="badge text-bg-success"><i class="bi bi-lock-fill me-1"></i>Closed &amp; Locked</span>
              <small class="d-block text-muted" style="font-size:0.68rem">by <?= e($cs['closed_by_name'] ?: 'Manager') ?></small>
            <?php else: ?>
              <span class="badge text-bg-warning"><i class="bi bi-unlock-fill me-1"></i>Open Shift</span>
            <?php endif; ?>
          </td>
          <td class="pe-3 text-end">
            <?php if (!$isClosed && (Auth::canManageBranches() || Auth::role() === 'accountant')): ?>
              <form method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="close_shift">
                <input type="hidden" name="user_id" value="<?= (int) $cs['user_id'] ?>">
                <input type="hidden" name="branch_id" value="<?= (int) $cs['branch_id'] ?>">
                <input type="hidden" name="shift_date" value="<?= e($shiftDate) ?>">
                <button class="btn btn-sm btn-brand" data-confirm="Close and LOCK <?= e($cs['full_name']) ?>'s shift for <?= e($shiftDate) ?> (<?= e(money($cTot)) ?>)? Once locked, no payments or POS sales can be altered for this shift.">
                  <i class="bi bi-lock-fill"></i> Close &amp; Lock Shift
                </button>
              </form>
            <?php elseif ($isClosed): ?>
              <span class="text-muted small"><i class="bi bi-shield-check text-success"></i> Reconciled</span>
            <?php else: ?>
              <span class="text-muted small">Manager Only</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; if (empty($cashiers)): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">No cashier transactions found for <?= fmt_date($shiftDate) ?>.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php elseif ($tab === 'pending'): ?>
<div class="card card-bento-panel mb-4 shadow-sm">
  <i class="bi bi-exclamation-triangle-fill panel-watermark"></i>
  <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between gap-3 position-relative" style="z-index:1">
    <div class="d-flex align-items-center gap-3">
      <span class="panel-hdr-ico amber" style="width:42px;height:42px;font-size:1.2rem"><i class="bi bi-exclamation-triangle-fill"></i></span>
      <div>
        Total outstanding balance across all listed memberships: <strong class="fs-5 text-danger"><?= money($outstanding) ?></strong>.
        <div class="small text-muted">Members with pending balances are blocked at the biometric door gate across all 6 branches until settled.</div>
      </div>
    </div>
    <form method="get" class="d-flex gap-2">
      <input type="hidden" name="page" value="payments">
      <input type="hidden" name="tab" value="pending">
      <input name="q" value="<?= e($q) ?>" class="form-control form-control-sm" placeholder="Search member or ID…">
      <?php if (Auth::isSuper()): ?>
        <select name="branch" class="form-select form-select-sm">
          <?= opts(branch_list(false), $br, 'id', 'name', 'All Branches') ?>
        </select>
      <?php endif; ?>
      <button class="btn btn-sm btn-brand"><i class="bi bi-search"></i></button>
    </form>
  </div>
</div>

<div class="card card-bento-panel shadow-sm">
  <i class="bi bi-exclamation-octagon-fill panel-watermark"></i>
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2">
      <span class="panel-hdr-ico red"><i class="bi bi-exclamation-octagon-fill"></i></span>
      <span>Pending &amp; Partial Balances Matrix</span>
    </div>
    <span class="stat-pill"><span class="stat-dot"></span> <?= count($rows) ?> Pending Accounts</span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover table-pro-matrix align-middle mb-0">
      <thead>
        <tr>
          <th>Customer</th>
          <th>Plan</th>
          <th>Registered Facility</th>
          <th>Total Price</th>
          <th>Paid</th>
          <th>Outstanding Balance</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r):
        $bal = round($r['price'] - $r['amount_paid'], 2);
        $waText = "Asc {$r['full_name']} ({$r['customer_code']}), waxaan ku xasuusinaynaa baaqiga lacagta xubinnimadaada CAATO FITNESS GYM ({$r['plan_name']}) oo ah " . money($bal) . ". Fadlan bixi si kaadhkaagu u shaqeeyo. Mahadsanid!";
      ?>
        <tr>
          <td>
            <a class="fw-bold" href="<?= url('customer_view', ['id' => $r['cid']]) ?>"><?= e($r['full_name']) ?></a>
            <small class="text-muted d-block"><i class="bi bi-upc-scan me-1"></i><?= e($r['customer_code']) ?> · <i class="bi bi-telephone me-1"></i><?= e($r['phone']) ?></small>
          </td>
          <td><span class="badge text-bg-light border"><?= e($r['plan_name']) ?></span></td>
          <td><span class="gate-visit-pill"><i class="bi bi-geo-alt-fill text-danger"></i> <?= e(short_branch($r['branch_name'])) ?></span></td>
          <td><?= money($r['price']) ?></td>
          <td class="text-success fw-semibold"><?= money($r['amount_paid']) ?></td>
          <td class="fw-bold text-danger fs-6"><?= money($bal) ?></td>
          <td class="text-end text-nowrap">
            <a href="<?= e(whatsapp_url($r['phone'], $waText)) ?>" target="_blank" class="btn btn-sm btn-whatsapp" title="Send WhatsApp Balance Reminder">
              <i class="bi bi-whatsapp"></i> Remind
            </a>
            <?php if (Auth::can('payments.create')): ?>
              <button class="btn btn-sm btn-brand" data-pay="<?= $r['id'] ?>" data-balance="<?= $bal ?>" data-who="<?= e($r['full_name']) ?>">
                <i class="bi bi-cash-coin"></i> Collect Payment
              </button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; if (!$rows): ?>
        <tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-check2-circle fs-2 text-success d-block mb-2"></i>No outstanding balances found. All accounts up to date!</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (Auth::can('payments.create')) include ROOT . '/app/views/partials/pay_modal.php'; ?>

<?php else: ?>

<!-- Quick Method Filter Pills -->
<div class="d-flex flex-wrap gap-2 mb-3">
  <a href="<?= url('payments', array_filter(['q' => $q, 'date_from' => $df, 'date_to' => $dt, 'branch' => $br])) ?>" class="btn btn-sm <?= !$mt ? 'btn-brand' : 'btn-outline-secondary' ?>">
    <i class="bi bi-wallet2"></i> All Channels
  </a>
  <?php foreach ($methods as $m): ?>
    <a href="<?= url('payments', array_filter(['q' => $q, 'date_from' => $df, 'date_to' => $dt, 'branch' => $br, 'method' => $m['id']])) ?>" class="btn btn-sm <?= $mt == $m['id'] ? 'btn-brand' : 'btn-outline-secondary' ?>">
      <i class="bi bi-phone-flip"></i> <?= e($m['name']) ?>
    </a>
  <?php endforeach; ?>
</div>

<div class="card card-bento-panel mb-4 shadow-sm">
  <i class="bi bi-funnel-fill panel-watermark"></i>
  <div class="card-body p-3 position-relative" style="z-index:1">
    <form class="row g-2 align-items-center" method="get">
      <input type="hidden" name="page" value="payments">
      <div class="col-md-3">
        <div class="input-group input-group-sm">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input name="q" value="<?= e($q) ?>" class="form-control" placeholder="Receipt #, reference or member name">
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
      <div class="col-md-2">
        <select name="method" class="form-select form-select-sm">
          <?= opts($methods, $mt, 'id', 'name', 'Channel: Any') ?>
        </select>
      </div>
      <?php if (Auth::isSuper()): ?>
      <div class="col-md-2">
        <select name="branch" class="form-select form-select-sm">
          <?= opts(branch_list(false), $br, 'id', 'name', 'Facility: Any') ?>
        </select>
      </div>
      <?php else: ?>
      <div class="col-md-2">
        <div class="form-control form-control-sm bg-body-secondary fw-semibold text-truncate">
          <i class="bi bi-geo-alt-fill text-danger me-1"></i> <?= e(short_branch(Auth::user()['branch_name'] ?? '')) ?>
        </div>
      </div>
      <?php endif; ?>
      <div class="col-md-1 d-grid">
        <button class="btn btn-sm btn-brand"><i class="bi bi-funnel-fill"></i></button>
      </div>
    </form>
  </div>
</div>

<div class="card card-bento-panel shadow-sm">
  <i class="bi bi-receipt-cutoff panel-watermark"></i>
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2">
      <span class="panel-hdr-ico emerald"><i class="bi bi-receipt-cutoff"></i></span>
      <span>Verified Payment Ledger</span>
    </div>
    <span class="badge text-bg-success fs-6"><i class="bi bi-cash-stack me-1"></i> Filtered Total: <?= money($sum) ?></span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover table-pro-matrix align-middle mb-0">
      <thead>
        <tr>
          <th>Receipt #</th>
          <th>Date &amp; Time</th>
          <th>Customer</th>
          <th>Plan</th>
          <th>Received At</th>
          <th>Channel &amp; Ref</th>
          <th>Amount Paid</th>
          <th class="text-end">Receipt</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><a class="fw-bold font-monospace" href="<?= url('receipt', ['id' => $r['id']]) ?>"><i class="bi bi-file-earmark-text me-1"></i><?= e($r['receipt_no']) ?></a></td>
          <td><small class="text-muted"><i class="bi bi-clock me-1"></i><?= fmt_dt($r['payment_date']) ?></small></td>
          <td>
            <a class="fw-semibold" href="<?= url('customer_view', ['id' => $r['customer_id']]) ?>"><?= e($r['full_name']) ?></a>
            <small class="text-muted d-block font-monospace"><?= e($r['customer_code']) ?></small>
          </td>
          <td><span class="badge text-bg-light border"><?= e($r['plan_name']) ?></span></td>
          <td><span class="gate-visit-pill"><i class="bi bi-geo-alt-fill text-danger"></i> <?= e(short_branch($r['branch_name'])) ?></span></td>
          <td>
            <span class="badge text-bg-secondary"><?= e($r['method']) ?></span>
            <?= $r['reference'] ? '<br><small class="text-muted font-monospace">Ref: ' . e($r['reference']) . '</small>' : '' ?>
          </td>
          <td><span class="matrix-rev-month"><?= money($r['amount']) ?></span></td>
          <td class="text-end">
            <a href="<?= url('receipt', ['id' => $r['id']]) ?>" class="btn btn-sm btn-outline-brand py-1 px-2" title="Print / View Receipt">
              <i class="bi bi-printer-fill"></i>
            </a>
            <a href="<?= url('receipt', ['id' => $r['id'], 'format' => 'pdf']) ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Download PDF">
              <i class="bi bi-file-earmark-pdf-fill text-danger"></i>
            </a>
          </td>
        </tr>
      <?php endforeach; if (!$rows): ?>
        <tr><td colspan="8" class="text-center text-muted py-5"><i class="bi bi-receipt fs-2 d-block mb-2"></i>No payment transactions found.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer bg-transparent py-3"><?= pager($pg) ?></div>
</div>
<?php endif; ?>
