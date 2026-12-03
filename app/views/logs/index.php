<?php require ROOT_PATH . '/app/views/layouts/header.php';
$q = ['action' => $action, 'from' => $from, 'to' => $to, 'limit' => $currentLimit]; ?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <h3 class="fw-bold mb-0">Audit Log</h3>
  <span class="text-muted small">Hanya dapat dilihat admin</span>
</div>
<div class="card border-0 shadow-sm"><div class="card-body">
  <form method="get" action="<?= BASEURL ?>/logs" class="row g-2 mb-3">
    <div class="col-md-3">
      <select name="action" class="form-select" aria-label="Filter aksi">
        <option value="">- Semua aksi -</option>
        <?php foreach ($actions as $a): ?>
          <option value="<?= e($a) ?>" <?= $action === $a ? 'selected' : '' ?>><?= e($a) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2"><input type="date" name="from" class="form-control" value="<?= e($from) ?>" aria-label="Dari tanggal"></div>
    <div class="col-md-2"><input type="date" name="to" class="form-control" value="<?= e($to) ?>" aria-label="Sampai tanggal"></div>
    <input type="hidden" name="limit" value="<?= e($currentLimit) ?>">
    <div class="col-auto">
      <button class="btn btn-outline-success">Terapkan</button>
      <?php if ($action !== '' || $from !== '' || $to !== ''): ?><a href="<?= BASEURL ?>/logs" class="btn btn-outline-secondary">Reset</a><?php endif; ?>
    </div>
  </form>
  <div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Rincian</th><th>IP</th></tr></thead>
    <tbody>
    <?php if (empty($logs['data'])): ?>
      <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada catatan.</td></tr>
    <?php endif; ?>
    <?php foreach ($logs['data'] as $l):
      $bad = in_array($l['action'], ['LOGIN_GAGAL', 'DELETE', 'USER_DEACTIVATE'], true); ?>
      <tr>
        <td class="text-nowrap"><?= e(tgl($l['created_at'], 'd/m/Y H:i:s')) ?></td>
        <td><?= e($l['username'] ?? '-') ?></td>
        <td><span class="badge bg-<?= $bad ? 'warning text-dark' : 'secondary' ?>"><?= e($l['action']) ?></span></td>
        <td><?= e($l['detail'] ?? '') ?></td>
        <td class="text-muted small"><?= e($l['ip_address'] ?? '-') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($logs['total_pages'] > 1): ?>
  <nav class="mt-3"><ul class="pagination pagination-sm mb-0">
    <li class="page-item <?= $logs['current_page'] <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="?<?= http_build_query($q + ['page' => $logs['current_page'] - 1]) ?>">Sebelumnya</a></li>
    <?php for ($i = max(1, $logs['current_page'] - 3); $i <= min($logs['total_pages'], $logs['current_page'] + 3); $i++): ?>
      <li class="page-item <?= $i === $logs['current_page'] ? 'active' : '' ?>"><a class="page-link" href="?<?= http_build_query($q + ['page' => $i]) ?>"><?= $i ?></a></li>
    <?php endfor; ?>
    <li class="page-item <?= $logs['current_page'] >= $logs['total_pages'] ? 'disabled' : '' ?>"><a class="page-link" href="?<?= http_build_query($q + ['page' => $logs['current_page'] + 1]) ?>">Berikutnya</a></li>
  </ul></nav>
  <?php endif; ?>
  <div class="text-muted small mt-2">Total <?= e($logs['total_data']) ?> catatan</div>
</div></div>
<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>