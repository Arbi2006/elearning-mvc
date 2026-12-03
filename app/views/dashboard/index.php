<?php require ROOT_PATH . '/app/views/layouts/header.php';
$stat = function (string $label, $value): void { ?>
  <div class="col-md"><div class="card border-0 shadow-sm h-100"><div class="card-body">
    <div class="text-muted small"><?= e($label) ?></div><div class="fs-3 fw-bold"><?= e($value) ?></div>
  </div></div></div>
<?php }; ?>
<h3 class="fw-bold mb-4">Halo, <?= e($user['full_name']) ?></h3>

<?php if ($stats['role'] === 'admin'): ?>
  <div class="row g-3 mb-4">
    <?php $stat('Pengguna', $stats['users']); $stat('Mata kuliah', $stats['courses']);
          $stat('Berkas diunggah', $stats['files']); $stat('Aktivitas hari ini', $stats['today']); ?>
  </div>
  <div class="card border-0 shadow-sm"><div class="card-header bg-white d-flex justify-content-between">
    <strong>Aktivitas terbaru</strong><a href="<?= BASEURL ?>/users" class="btn btn-sm btn-outline-success">Kelola Pengguna</a></div>
    <div class="table-responsive"><table class="table mb-0 align-middle">
      <thead class="table-light"><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Rincian</th></tr></thead><tbody>
      <?php if (empty($stats['recent'])): ?><tr><td colspan="4" class="text-center text-muted py-4">Belum ada aktivitas.</td></tr><?php endif; ?>
      <?php foreach ($stats['recent'] as $l): ?>
        <tr><td><?= e(tgl($l['created_at'], 'd/m H:i')) ?></td><td><?= e($l['username'] ?? '-') ?></td>
            <td><span class="badge bg-secondary"><?= e($l['action']) ?></span></td><td><?= e($l['detail'] ?? '') ?></td></tr>
      <?php endforeach; ?></tbody></table></div></div>

<?php elseif ($stats['role'] === 'teacher'): ?>
  <div class="row g-3 mb-4">
    <?php $stat('Kuliah diampu', $stats['courses']); $stat('Total mahasiswa', $stats['students']);
          $stat('Perlu dinilai', $stats['toGrade']); ?>
  </div>
  <div class="card border-0 shadow-sm"><div class="card-header bg-white"><strong>Pengumpulan perlu dinilai</strong></div>
    <div class="table-responsive"><table class="table mb-0 align-middle">
      <thead class="table-light"><tr><th>Mahasiswa</th><th>Tugas</th><th>Dikumpulkan</th><th></th></tr></thead><tbody>
      <?php if (empty($stats['pending'])): ?><tr><td colspan="4" class="text-center text-muted py-4">Tidak ada yang menunggu penilaian.</td></tr><?php endif; ?>
      <?php foreach ($stats['pending'] as $p): ?>
        <tr><td><?= e($p['full_name']) ?></td><td><?= e($p['title']) ?></td><td><?= e(tgl($p['submitted_at'])) ?></td>
            <td><a class="btn btn-sm btn-outline-success" href="<?= BASEURL ?>/courses/show/<?= e($p['course_id']) ?>?tab=tugas">Buka</a></td></tr>
      <?php endforeach; ?></tbody></table></div></div>

<?php else: ?>
  <div class="row g-3 mb-4">
    <?php $stat('Kuliah diikuti', $stats['courses']);
          $stat('Rata-rata nilai', $stats['avg'] !== null && $stats['avg'] !== false ? number_format((float) $stats['avg'], 1, ',', '.') : '-'); ?>
  </div>
  <div class="card border-0 shadow-sm"><div class="card-header bg-white"><strong>Tugas mendekati tenggat</strong></div>
    <div class="table-responsive"><table class="table mb-0 align-middle">
      <thead class="table-light"><tr><th>Tugas</th><th>Kuliah</th><th>Tenggat</th><th>Status</th></tr></thead><tbody>
      <?php if (empty($stats['upcoming'])): ?><tr><td colspan="4" class="text-center text-muted py-4">Tidak ada tugas aktif.</td></tr><?php endif; ?>
      <?php foreach ($stats['upcoming'] as $t): ?>
        <tr><td><a href="<?= BASEURL ?>/courses/show/<?= e($t['course_id']) ?>?tab=tugas"><?= e($t['title']) ?></a></td>
            <td><?= e($t['course_name']) ?></td><td><?= e(tgl($t['due_at'])) ?></td>
            <td><?= $t['submission_id'] ? '<span class="badge bg-success">Dikumpulkan</span>' : '<span class="badge bg-warning text-dark">Belum</span>' ?></td></tr>
      <?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>
<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>