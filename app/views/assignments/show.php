<?php require ROOT_PATH . '/app/views/layouts/header.php';
$overdue = time() > strtotime($a['due_at']);
$fmtScore = fn($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ','); ?>
<div class="text-muted small">
  <a href="<?= BASEURL ?>/courses/show/<?= e($a['course_id']) ?>?tab=tugas"><?= e($a['course_code']) ?> · <?= e($a['course_name']) ?></a>
</div>
<div class="d-flex justify-content-between align-items-start mb-4">
  <div>
    <h3 class="fw-bold mb-1"><?= e($a['title']) ?></h3>
    <span class="badge bg-<?= $overdue ? 'secondary' : 'warning text-dark' ?>">Tenggat <?= e(tgl($a['due_at'])) ?></span>
    <span class="text-muted small ms-2">Nilai maks <?= e($a['max_score']) ?><?= (int) $a['allow_late'] ? ' · terlambat diizinkan' : '' ?></span>
  </div>
  <?php if ($canManage): ?>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-success btn-sm" href="<?= BASEURL ?>/submissions/index/<?= e($a['id']) ?>">Lihat Pengumpulan</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= BASEURL ?>/assignments/edit/<?= e($a['id']) ?>">Edit</a>
    <form method="post" action="<?= BASEURL ?>/assignments/delete/<?= e($a['id']) ?>" onsubmit="return confirm('Hapus tugas ini?')">
      <?= csrf_field() ?><button class="btn btn-outline-danger btn-sm">Hapus</button>
    </form>
  </div>
  <?php endif; ?>
</div>

<div class="row g-3">
  <div class="col-lg-7"><div class="card border-0 shadow-sm"><div class="card-body">
    <h5>Instruksi</h5>
    <p class="mb-0" style="white-space:pre-line"><?= e($a['description'] ?: 'Tidak ada instruksi.') ?></p>
  </div></div></div>

  <?php if ($user['role'] === 'student'): ?>
  <div class="col-lg-5"><div class="card border-0 shadow-sm"><div class="card-body">
    <h5>Pengumpulan Anda</h5>
    <?php if ($submission): ?>
      <div class="border rounded p-3 mb-3 bg-light">
        <a href="<?= BASEURL ?>/files/submission/<?= e($submission['id']) ?>"><strong><?= e($submission['original_name']) ?></strong></a>
        <div class="text-muted small"><?= e(format_size($submission['size'])) ?> · dikirim <?= e(tgl($submission['submitted_at'])) ?>
          <?php if (strtotime($submission['submitted_at']) > strtotime($a['due_at'])): ?><span class="badge bg-warning text-dark">Terlambat</span><?php endif; ?></div>
      </div>
      <?php if ($submission['score'] !== null): ?>
        <div class="alert alert-success mb-3">
          <div class="fw-bold fs-5">Nilai: <?= e($fmtScore($submission['score'])) ?> / <?= e($a['max_score']) ?></div>
          <?php if ($submission['feedback']): ?><div style="white-space:pre-line"><?= e($submission['feedback']) ?></div><?php endif; ?>
        </div>
      <?php else: ?>
        <span class="badge bg-info text-dark mb-3">Menunggu penilaian</span>
      <?php endif; ?>
    <?php else: ?>
      <p class="text-muted">Belum ada berkas dikumpulkan.</p>
    <?php endif; ?>

    <?php if ($canSubmit): ?>
      <form method="post" action="<?= BASEURL ?>/submissions/store" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="assignment_id" value="<?= e($a['id']) ?>">
        <label class="form-label" for="file"><?= $submission ? 'Ganti berkas' : 'Berkas tugas' ?></label>
        <input id="file" type="file" name="file" class="form-control mb-2" required accept=".pdf,.docx,.zip,.png,.jpg,.jpeg">
        <div class="form-text mb-3">PDF, DOCX, ZIP, PNG, JPG · maks <?= round(UPLOAD_MAX_SUBMISSION / 1048576) ?> MB</div>
        <button class="btn btn-success"><?= $submission ? 'Kirim Ulang' : 'Kumpulkan' ?></button>
      </form>
    <?php elseif ($submission && $submission['score'] !== null): ?>
      <div class="text-muted small">Tugas sudah dinilai, berkas tidak dapat diganti.</div>
    <?php elseif (!$submission): ?>
      <div class="alert alert-secondary mb-0">Tenggat sudah lewat. Pengumpulan ditutup.</div>
    <?php endif; ?>
  </div></div></div>
  <?php endif; ?>
</div>
<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>