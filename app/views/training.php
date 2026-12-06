<?php
$activeVideo = $videos[0];
foreach ($videos as $v) {
    if ($v['id'] === $activeId) { $activeVideo = $v; break; }
}

page_banner(
    'CAATO OS ACADEMY · BUILT-IN VIDEO TRAINING CENTER',
    'Staff Training',
    'Academy',
    'Daawo casharrada muuqaalka ah ee ku hagaya dhammaan qaybaha CAATO FITNESS GYM — toos system-ka dhexdiisa.',
    '<span class="badge rounded-pill px-3 py-2" style="background:rgba(16,185,129,0.2);border:1px solid rgba(16,185,129,0.45);color:#6ee7b7"><i class="bi bi-check2-circle me-1"></i> <span id="trnProgressPill">0 / ' . count($videos) . ' Completed</span></span>',
    [
        [count($videos), 'Video Modules', 'info'],
        ['24:44', 'Total Runtime', 'warning'],
        ['5 Roles', 'Full Coverage', 'success'],
    ]
);
?>

<style>
  .trn-stage-card {
    border-radius: 20px;
    overflow: hidden;
    background: linear-gradient(160deg, rgba(15, 23, 42, 0.96), rgba(9, 13, 22, 0.98));
    border: 1px solid rgba(255, 87, 34, 0.25);
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
  }
  .trn-video-shell {
    position: relative;
    background: #000;
    aspect-ratio: 16 / 9;
    width: 100%;
    overflow: hidden;
  }
  .trn-video-shell video {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
    background: #000;
  }
  .trn-controls-bar {
    background: rgba(15, 23, 42, 0.92);
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    padding: 12px 18px;
  }
  .trn-speed-btn {
    border: 1px solid rgba(255, 255, 255, 0.14);
    background: rgba(255, 255, 255, 0.05);
    color: #cbd5e1;
    font-size: 0.74rem;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 8px;
    transition: all 0.2s ease;
  }
  .trn-speed-btn:hover, .trn-speed-btn.active {
    background: linear-gradient(135deg, #ff5722, #e11d48);
    border-color: transparent;
    color: #fff;
    box-shadow: 0 4px 12px rgba(255, 87, 34, 0.35);
  }
  .trn-ep-card {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    padding: 14px;
    border-radius: 14px;
    border: 1px solid rgba(148, 163, 184, 0.16);
    background: rgba(255, 255, 255, 0.02);
    cursor: pointer;
    transition: all 0.22s ease;
    text-align: left;
    width: 100%;
    color: inherit;
  }
  .trn-ep-card:hover {
    border-color: rgba(255, 87, 34, 0.45);
    background: rgba(255, 87, 34, 0.06);
    transform: translateY(-1px);
  }
  .trn-ep-card.active {
    border-color: #ff5722;
    background: linear-gradient(135deg, rgba(255, 87, 34, 0.16), rgba(225, 29, 72, 0.08));
    box-shadow: 0 10px 26px rgba(255, 87, 34, 0.18);
  }
  .trn-ep-num {
    width: 38px;
    height: 38px;
    border-radius: 11px;
    display: grid;
    place-items: center;
    font-family: 'Barlow Condensed', sans-serif;
    font-weight: 800;
    font-size: 1.05rem;
    flex-shrink: 0;
    background: rgba(148, 163, 184, 0.14);
    color: #94a3b8;
  }
  .trn-ep-card.active .trn-ep-num {
    background: linear-gradient(135deg, #ff5722, #e11d48);
    color: #fff;
  }
  .trn-ep-card.done .trn-ep-num {
    background: rgba(16, 185, 129, 0.2);
    color: #10b981;
    border: 1px solid rgba(16, 185, 129, 0.45);
  }
</style>

<div class="row g-4">
  <!-- LEFT: Cinema Theater Player -->
  <div class="col-xl-8">
    <div class="trn-stage-card">
      <div class="trn-video-shell">
        <video id="caatoPlayer" controls playsinline preload="metadata" controlsList="nodownload">
          <source id="caatoVideoSrc" src="<?= e($activeVideo['url']) ?>" type="video/mp4">
          Your browser does not support HTML5 video playback.
        </video>
      </div>

      <!-- Pro Player Controls Strip -->
      <div class="trn-controls-bar d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-1 flex-wrap">
          <span class="small text-white-50 me-1 fw-semibold"><i class="bi bi-speedometer me-1 text-brand"></i>Speed:</span>
          <?php foreach ([0.75, 1, 1.25, 1.5, 2] as $sp): ?>
            <button type="button" class="trn-speed-btn <?= $sp == 1 ? 'active' : '' ?>" onclick="setPlaySpeed(<?= $sp ?>, this)"><?= $sp ?>x</button>
          <?php endforeach; ?>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <button type="button" class="btn btn-sm btn-outline-light" onclick="prevModule()" id="btnPrevEp">
            <i class="bi bi-skip-backward-fill"></i> Prev
          </button>
          <button type="button" class="btn btn-sm btn-outline-light" onclick="nextModule()" id="btnNextEp">
            Next <i class="bi bi-skip-forward-fill"></i>
          </button>
          <button type="button" class="btn btn-sm btn-outline-info" onclick="togglePiP()" title="Picture-in-Picture Floating Window">
            <i class="bi bi-pip"></i> PiP
          </button>
          <button type="button" class="btn btn-sm btn-success" id="btnMarkDone" onclick="toggleCurrentDone()">
            <i class="bi bi-check2-circle"></i> Mark Completed
          </button>
        </div>
      </div>

      <!-- Active Module Details -->
      <div class="p-4 text-white">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge rounded-pill text-bg-danger px-3 py-1" id="epBadgeNum">MODULE 0<?= (int) $activeVideo['id'] ?></span>
            <span class="badge rounded-pill" style="background:rgba(6,182,212,0.18);color:#67e8f9;border:1px solid rgba(6,182,212,0.35)" id="epRole"><?= e($activeVideo['role']) ?></span>
            <span class="badge rounded-pill" style="background:rgba(245,158,11,0.18);color:#fcd34d;border:1px solid rgba(245,158,11,0.35)" id="epDuration"><i class="bi bi-clock me-1"></i><?= e($activeVideo['duration']) ?></span>
          </div>
          <a id="epDownloadBtn" href="<?= e($activeVideo['url']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary text-white-50">
            <i class="bi bi-cloud-arrow-down me-1"></i> Direct MP4 (<span id="epSize"><?= e($activeVideo['size']) ?></span>)
          </a>
        </div>

        <h3 class="fw-bold mb-1" id="epTitle" style="font-family:'Barlow Condensed',sans-serif;letter-spacing:0.02em"><?= e($activeVideo['title']) ?></h3>
        <div class="text-warning small fw-semibold mb-2" id="epSubtitle"><?= e($activeVideo['subtitle']) ?></div>
        <p class="text-white-50 small mb-0 lh-lg" id="epDesc"><?= e($activeVideo['desc']) ?></p>
      </div>
    </div>
  </div>

  <!-- RIGHT: Interactive Course Playlist -->
  <div class="col-xl-4">
    <div class="card card-bento-panel shadow-sm h-100">
      <i class="bi bi-collection-play-fill panel-watermark"></i>
      <div class="card-header d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
          <span class="panel-hdr-ico brand"><i class="bi bi-collection-play-fill"></i></span>
          <div>
            <div class="lh-1">Course Playlist</div>
            <small class="text-muted fw-normal" style="font-size:0.71rem">5 Step-by-Step Video Guides</small>
          </div>
        </div>
        <span class="badge text-bg-dark font-monospace" id="trnPctBadge">0%</span>
      </div>

      <div class="card-body p-3 d-flex flex-column gap-2 position-relative" style="z-index:2">
        <div class="mb-2">
          <div class="d-flex justify-content-between small text-muted mb-1">
            <span>Your Training Progress</span>
            <strong id="trnProgressText">0 of <?= count($videos) ?> done</strong>
          </div>
          <div class="progress" style="height:8px;border-radius:99px">
            <div class="progress-bar bg-success" id="trnProgressBar" style="width:0%"></div>
          </div>
        </div>

        <div id="trnPlaylist" class="d-flex flex-column gap-2">
          <?php foreach ($videos as $v): ?>
            <button type="button"
              class="trn-ep-card <?= $v['id'] === $activeVideo['id'] ? 'active' : '' ?>"
              data-ep-id="<?= (int) $v['id'] ?>"
              onclick="selectModule(<?= (int) $v['id'] ?>)">
              <div class="trn-ep-num" id="epNumBox-<?= (int) $v['id'] ?>">0<?= (int) $v['id'] ?></div>
              <div class="flex-grow-1 overflow-hidden">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                  <span class="badge text-bg-secondary" style="font-size:0.65rem"><?= e($v['role']) ?></span>
                  <small class="text-muted font-monospace"><i class="bi bi-clock me-1"></i><?= e($v['duration']) ?></small>
                </div>
                <div class="fw-bold small lh-sm mb-1"><?= e($v['title']) ?></div>
                <small class="text-muted d-block text-truncate" style="font-size:0.72rem"><?= e($v['subtitle']) ?></small>
              </div>
            </button>
          <?php endforeach; ?>
        </div>

        <div class="mt-auto pt-3 border-top small text-muted">
          <i class="bi bi-keyboard me-1 text-brand"></i>
          <strong>Shortcuts:</strong> <code>Space</code> Play/Pause · <code>F</code> Fullscreen · <code>&larr;/&rarr;</code> Seek
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const TRN_VIDEOS = <?= json_encode($videos) ?>;
let currentEpId = <?= (int) $activeVideo['id'] ?>;
const STORAGE_KEY = 'caato_training_done_v1';

const getDoneSet = () => {
  try { return new Set(JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]').map(Number)); }
  catch (e) { return new Set(); }
};
const saveDoneSet = s => {
  try { localStorage.setItem(STORAGE_KEY, JSON.stringify(Array.from(s))); } catch (e) {}
};

function syncProgressUI() {
  const done = getDoneSet();
  const total = TRN_VIDEOS.length;
  const pct = Math.round((done.size / total) * 100);
  document.getElementById('trnProgressBar').style.width = pct + '%';
  document.getElementById('trnProgressText').textContent = `${done.size} of ${total} done`;
  document.getElementById('trnProgressPill').textContent = `${done.size} / ${total} Completed`;
  document.getElementById('trnPctBadge').textContent = pct + '%';

  TRN_VIDEOS.forEach(v => {
    const card = document.querySelector(`.trn-ep-card[data-ep-id="${v.id}"]`);
    const numBox = document.getElementById(`epNumBox-${v.id}`);
    if (!card || !numBox) return;
    const isDone = done.has(v.id);
    card.classList.toggle('done', isDone);
    card.classList.toggle('active', v.id === currentEpId);
    numBox.innerHTML = isDone ? '<i class="bi bi-check-lg"></i>' : ('0' + v.id);
  });

  const btnDone = document.getElementById('btnMarkDone');
  if (btnDone) {
    const curDone = done.has(currentEpId);
    btnDone.className = 'btn btn-sm ' + (curDone ? 'btn-outline-success' : 'btn-success');
    btnDone.innerHTML = curDone
      ? '<i class="bi bi-check2-all"></i> Completed'
      : '<i class="bi bi-check2-circle"></i> Mark Completed';
  }
}

function selectModule(id, autoPlay = true) {
  const v = TRN_VIDEOS.find(x => x.id === Number(id));
  if (!v) return;
  currentEpId = v.id;

  const player = document.getElementById('caatoPlayer');
  const src = document.getElementById('caatoVideoSrc');
  src.src = v.url;
  player.load();
  if (autoPlay) player.play().catch(() => {});

  document.getElementById('epBadgeNum').textContent = 'MODULE 0' + v.id;
  document.getElementById('epRole').textContent = v.role;
  document.getElementById('epDuration').innerHTML = '<i class="bi bi-clock me-1"></i>' + v.duration;
  document.getElementById('epTitle').textContent = v.title;
  document.getElementById('epSubtitle').textContent = v.subtitle;
  document.getElementById('epDesc').textContent = v.desc;
  document.getElementById('epSize').textContent = v.size;
  document.getElementById('epDownloadBtn').href = v.url;

  syncProgressUI();
}

function setPlaySpeed(rate, btn) {
  document.getElementById('caatoPlayer').playbackRate = rate;
  document.querySelectorAll('.trn-speed-btn').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
}

function prevModule() {
  const idx = TRN_VIDEOS.findIndex(x => x.id === currentEpId);
  if (idx > 0) selectModule(TRN_VIDEOS[idx - 1].id);
}

function nextModule() {
  const idx = TRN_VIDEOS.findIndex(x => x.id === currentEpId);
  if (idx < TRN_VIDEOS.length - 1) selectModule(TRN_VIDEOS[idx + 1].id);
}

function toggleCurrentDone() {
  const done = getDoneSet();
  if (done.has(currentEpId)) done.delete(currentEpId);
  else done.add(currentEpId);
  saveDoneSet(done);
  syncProgressUI();
}

async function togglePiP() {
  const player = document.getElementById('caatoPlayer');
  try {
    if (document.pictureInPictureElement) await document.exitPictureInPicture();
    else if (player.requestPictureInPicture) await player.requestPictureInPicture();
  } catch (e) {}
}

document.getElementById('caatoPlayer').addEventListener('ended', () => {
  const done = getDoneSet();
  done.add(currentEpId);
  saveDoneSet(done);
  syncProgressUI();
  nextModule();
});

syncProgressUI();
</script>
