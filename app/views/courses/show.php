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
<?php elseif ($tab === 'tugas'): ?>
  <p class="text-muted mb-0">Daftar tugas akan dibuat di Hari 4.</p>
<?php else: ?>
  <p class="text-muted mb-0">Daftar materi akan dibuat di Hari 3.</p>
<?php endif; ?>
</div></div>
<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>