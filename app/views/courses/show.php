<?php require ROOT_PATH . '/app/views/layouts/header.php'; $base = BASEURL . '/courses/show/' . $course['id']; ?>
<div class="d-flex justify-content-between align-items-start mb-2">
  <div>
    <div class="text-muted small"><?= e($course['code']) ?> · <?= e($course['teacher_name']) ?></div>
    <h3 class="fw-bold mb-0"><?= e($course['name']) ?></h3>
  </div>
  <?php if ($canManage): ?>
  <div class="text-end">
    <div class="small text-muted">Kode gabung</div>
    <strong class="fs-5" style="letter-spacing:2px"><?= e($course['join_code']) ?></strong>
    <div class="mt-2 d-flex gap-2 justify-content-end">
      <a href="<?= BASEURL ?>/courses/edit/<?= e($course['id']) ?>" class="btn btn-outline-secondary btn-sm">Edit</a>
      <form method="post" action="<?= BASEURL ?>/courses/delete/<?= e($course['id']) ?>" onsubmit="return confirm('Hapus kuliah ini?')">
        <?= csrf_field() ?><button class="btn btn-outline-danger btn-sm">Hapus</button>
      </form>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php if ($course['description']): ?><p class="text-muted"><?= e($course['description']) ?></p><?php endif; ?>

<ul class="nav nav-tabs my-3">
  <li class="nav-item"><a class="nav-link <?= $tab === 'materi' ? 'active' : '' ?>" href="<?= $base ?>?tab=materi">Materi</a></li>
  <li class="nav-item"><a class="nav-link <?= $tab === 'tugas' ? 'active' : '' ?>" href="<?= $base ?>?tab=tugas">Tugas</a></li>
  <?php if ($canManage): ?>
  <li class="nav-item"><a class="nav-link <?= $tab === 'peserta' ? 'active' : '' ?>" href="<?= $base ?>?tab=peserta">Peserta (<?= count($students) ?>)</a></li>
  <?php endif; ?>
</ul>

<div class="card border-0 shadow-sm"><div class="card-body">
<?php if ($tab === 'peserta'): ?>
  <table class="table align-middle mb-0">
    <thead class="table-light"><tr><th>Nama</th><th>Username</th><th>NIM</th><th>Bergabung</th><th></th></tr></thead>
    <tbody>
    <?php if (empty($students)): ?>
      <tr><td colspan="5" class="text-center text-muted py-4">Belum ada peserta.</td></tr>
    <?php endif; ?>
    <?php foreach ($students as $s): ?>
      <tr>
        <td><?= e($s['full_name']) ?></td><td><code><?= e($s['username']) ?></code></td>
        <td><?= e($s['identity_no'] ?? '-') ?></td><td><?= e(tgl($s['created_at'], 'd/m/Y')) ?></td>
        <td class="text-end">
          <form method="post" action="<?= BASEURL ?>/enrollments/remove" onsubmit="return confirm('Keluarkan peserta ini?')">
            <?= csrf_field() ?>
            <input type="hidden" name="course_id" value="<?= e($course['id']) ?>">
            <input type="hidden" name="student_id" value="<?= e($s['id']) ?>">
            <button class="btn btn-sm btn-outline-danger">Keluarkan</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

<?php elseif ($tab === 'tugas'): $isStudent = $user['role'] === 'student'; ?>
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Tugas</h5>
    <?php if ($canManage): ?>
      <a class="btn btn-success btn-sm" href="<?= BASEURL ?>/assignments/create/<?= e($course['id']) ?>">Buat Tugas</a>
    <?php endif; ?>
  </div>
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead class="table-light"><tr>
      <th>Tugas</th><th>Tenggat</th><th><?= $isStudent ? 'Status' : 'Terkumpul' ?></th><th></th>
    </tr></thead>
    <tbody>
    <?php if (empty($assignments)): ?>
      <tr><td colspan="4" class="text-center text-muted py-4">Belum ada tugas.</td></tr>
    <?php endif; ?>
    <?php foreach ($assignments as $t): $overdue = time() > strtotime($t['due_at']); ?>
      <tr>
        <td><strong><?= e($t['title']) ?></strong></td>
        <td><?= e(tgl($t['due_at'])) ?>
            <?php if ($overdue): ?><span class="badge bg-secondary">Lewat</span><?php endif; ?></td>
        <td>
          <?php if ($isStudent): ?>
            <?php if ($t['score'] !== null): ?>
              <span class="badge bg-success">Nilai: <?= e(rtrim(rtrim(number_format((float) $t['score'], 2, ',', ''), '0'), ',')) ?></span>
            <?php elseif ($t['submission_id']): ?>
              <span class="badge bg-info text-dark">Dikumpulkan</span>
            <?php else: ?>
              <span class="badge bg-warning text-dark">Belum</span>
            <?php endif; ?>
          <?php else: ?>
            <?= e($t['submitted_count']) ?> mahasiswa
          <?php endif; ?>
        </td>
        <td class="text-end text-nowrap">
          <a class="btn btn-sm btn-outline-success" href="<?= BASEURL ?>/assignments/show/<?= e($t['id']) ?>">Buka</a>
          <?php if ($canManage): ?>
            <a class="btn btn-sm btn-outline-secondary" href="<?= BASEURL ?>/submissions/index/<?= e($t['id']) ?>">Pengumpulan</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>

<?php else: ?>
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Materi Kuliah</h5>
    <?php if ($canManage): ?>
      <a class="btn btn-success btn-sm" href="<?= BASEURL ?>/materials/create/<?= e($course['id']) ?>">Unggah Materi</a>
    <?php endif; ?>
  </div>
  <div class="table-responsive"><table class="table align-middle mb-0">
    <thead class="table-light"><tr><th>Judul</th><th>Berkas</th><th>Ukuran</th><th>Diunggah</th><th></th></tr></thead>
    <tbody>
    <?php if (empty($materials)): ?>
      <tr><td colspan="5" class="text-center text-muted py-4">Belum ada materi.</td></tr>
    <?php endif; ?>
    <?php foreach ($materials as $m): ?>
      <tr>
        <td><strong><?= e($m['title']) ?></strong>
            <?php if ($m['description']): ?><div class="text-muted small"><?= e($m['description']) ?></div><?php endif; ?></td>
        <td><span class="badge bg-secondary"><?= e(strtoupper(pathinfo($m['stored_name'], PATHINFO_EXTENSION))) ?></span>
            <div class="text-muted small"><?= e($m['original_name']) ?></div></td>
        <td><?= e(format_size($m['size'])) ?></td>
        <td><?= e(tgl($m['created_at'], 'd/m/Y')) ?></td>
        <td class="text-end text-nowrap">
          <a class="btn btn-sm btn-outline-success" href="<?= BASEURL ?>/files/material/<?= e($m['id']) ?>">Unduh</a>
          <?php if ($canManage): ?>
          <form method="post" action="<?= BASEURL ?>/materials/delete/<?= e($m['id']) ?>" class="d-inline"
                onsubmit="return confirm('Hapus materi ini?')">
            <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Hapus</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</div></div>
<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>