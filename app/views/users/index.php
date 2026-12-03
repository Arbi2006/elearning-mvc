<?php require ROOT_PATH . '/app/views/layouts/header.php';
$q = ['search' => $search, 'role' => $roleFilter, 'limit' => $currentLimit];
$roleLabel = ['admin' => 'Admin', 'teacher' => 'Dosen', 'student' => 'Mahasiswa']; ?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <h3 class="fw-bold mb-0">Kelola Pengguna</h3>
  <a href="<?= BASEURL ?>/users/create" class="btn btn-success">Tambah Pengguna</a>
</div>
<div class="card border-0 shadow-sm"><div class="card-body">
  <form method="get" action="<?= BASEURL ?>/users" class="row g-2 mb-3">
    <div class="col-md-4"><input name="search" class="form-control" placeholder="Cari nama / username / NIM" value="<?= e($search) ?>" aria-label="Cari"></div>
    <div class="col-md-3">
      <select name="role" class="form-select" aria-label="Filter peran">
        <option value="">- Semua peran -</option>
        <?php foreach ($roleLabel as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= $roleFilter === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <input type="hidden" name="limit" value="<?= e($currentLimit) ?>">
    <div class="col-auto"><button class="btn btn-outline-success">Cari</button>
      <?php if ($search !== '' || $roleFilter !== ''): ?><a href="<?= BASEURL ?>/users" class="btn btn-outline-secondary">Reset</a><?php endif; ?></div>
  </form>
  <div class="table-responsive">
  <table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>Nama</th><th>Username</th><th>NIM / NIDN</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php if (empty($users['data'])): ?>
      <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada pengguna.</td></tr>
    <?php endif; ?>
    <?php foreach ($users['data'] as $row): ?>
      <tr>
        <td class="fw-semibold"><?= e($row['full_name']) ?></td>
        <td><code><?= e($row['username']) ?></code></td>
        <td><?= e($row['identity_no'] ?? '-') ?></td>
        <td><span class="badge bg-secondary"><?= e($roleLabel[$row['role']] ?? $row['role']) ?></span></td>
        <td><?= (int) $row['is_active'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-warning text-dark">Nonaktif</span>' ?></td>
        <td>
          <a href="<?= BASEURL ?>/users/edit/<?= e($row['id']) ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
          <?php if ((int) $row['id'] !== (int) $user['id']): ?>
          <form method="post" action="<?= BASEURL ?>/users/toggle/<?= e($row['id']) ?>" class="d-inline"
                onsubmit="return confirm('Ubah status akun ini?')">
            <?= csrf_field() ?>
            <button class="btn btn-sm <?= (int) $row['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>">
              <?= (int) $row['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($users['total_pages'] > 1): ?>
  <nav class="mt-3"><ul class="pagination pagination-sm mb-0">
    <li class="page-item <?= $users['current_page'] <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="?<?= http_build_query($q + ['page' => $users['current_page'] - 1]) ?>">Sebelumnya</a></li>
    <?php for ($i = 1; $i <= $users['total_pages']; $i++): ?>
      <li class="page-item <?= $i === $users['current_page'] ? 'active' : '' ?>"><a class="page-link" href="?<?= http_build_query($q + ['page' => $i]) ?>"><?= $i ?></a></li>
    <?php endfor; ?>
    <li class="page-item <?= $users['current_page'] >= $users['total_pages'] ? 'disabled' : '' ?>"><a class="page-link" href="?<?= http_build_query($q + ['page' => $users['current_page'] + 1]) ?>">Berikutnya</a></li>
  </ul></nav>
  <?php endif; ?>
  <div class="text-muted small mt-2">Total <?= e($users['total_data']) ?> pengguna</div>
</div></div>
<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>