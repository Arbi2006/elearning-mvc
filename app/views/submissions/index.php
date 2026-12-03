<?php require ROOT_PATH . '/app/views/layouts/header.php';
$canGrade = Middleware::can('submissions.grade');
$fmtScore = fn($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ','); ?>
<div class="text-muted small">
  <a href="<?= BASEURL ?>/courses/show/<?= e($a['course_id']) ?>?tab=tugas"><?= e($a['course_code']) ?> · <?= e($a['course_name']) ?></a>
</div>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h3 class="fw-bold mb-0">Pengumpulan: <?= e($a['title']) ?></h3>
    <small class="text-muted">Tenggat <?= e(tgl($a['due_at'])) ?> · Nilai maks <?= e($a['max_score']) ?></small>
  </div>
  <a href="<?= BASEURL ?>/assignments/show/<?= e($a['id']) ?>" class="btn btn-outline-secondary btn-sm">Detail Tugas</a>
</div>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead class="table-light"><tr><th>Mahasiswa</th><th>Pengumpulan</th><th>Berkas</th><th style="min-width:340px"><?= $canGrade ? 'Nilai dan umpan balik' : 'Nilai' ?></th></tr></thead>
  <tbody>
  <?php if (empty($rows)): ?>
    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada peserta di kuliah ini.</td></tr>
  <?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><strong><?= e($r['full_name']) ?></strong><div class="text-muted small"><?= e($r['identity_no'] ?? '-') ?></div></td>
      <?php if (!$r['submission_id']): ?>
        <td colspan="3"><span class="badge bg-warning text-dark">Belum mengumpulkan</span></td>
      <?php else: ?>
        <td><?= e(tgl($r['submitted_at'])) ?>
          <?php if (strtotime($r['submitted_at']) > strtotime($a['due_at'])): ?><span class="badge bg-warning text-dark">Terlambat</span><?php endif; ?></td>
        <td><a href="<?= BASEURL ?>/files/submission/<?= e($r['submission_id']) ?>"><?= e($r['original_name']) ?></a>
            <div class="text-muted small"><?= e(format_size($r['size'])) ?></div></td>
        <td>
          <?php if ($canGrade): ?>
          <form method="post" action="<?= BASEURL ?>/submissions/grade" class="d-flex gap-2">
            <?= csrf_field() ?>
            <input type="hidden" name="submission_id" value="<?= e($r['submission_id']) ?>">
            <input type="number" name="score" class="form-control form-control-sm" style="width:90px" aria-label="Nilai <?= e($r['full_name']) ?>"
                   min="0" max="<?= e($a['max_score']) ?>" step="0.01" required
                   value="<?= $r['score'] !== null ? e($fmtScore($r['score'])) : '' ?>">
            <input type="text" name="feedback" class="form-control form-control-sm" aria-label="Umpan balik <?= e($r['full_name']) ?>"
                   maxlength="2000" placeholder="Umpan balik" value="<?= e($r['feedback'] ?? '') ?>">
            <button class="btn btn-sm btn-success">Simpan</button>
          </form>
          <?php else: ?>
            <?= $r['score'] !== null ? e($fmtScore($r['score'])) . ' / ' . e($a['max_score']) : '<span class="text-muted">Belum dinilai</span>' ?>
          <?php endif; ?>
        </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div></div>
<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>