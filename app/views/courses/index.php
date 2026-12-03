<?php require ROOT_PATH . '/app/views/layouts/header.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <h3 class="fw-bold mb-0">Kuliah Saya</h3>
  <?php if (Middleware::can('courses.create')): ?>
    <a href="<?= BASEURL ?>/courses/create" class="btn btn-success">Tambah Kuliah</a>
  <?php endif; ?>
  <?php if (Middleware::can('courses.join')): ?>
    <form action="<?= BASEURL ?>/enrollments/join" method="post" class="d-flex gap-2">
      <?= csrf_field() ?>
      <input name="join_code" class="form-control" placeholder="Kode gabung" maxlength="8" required style="width:170px">
      <button class="btn btn-success">Gabung</button>
    </form>
  <?php endif; ?>
</div>
<div class="row g-3">
  <?php if (empty($courses)): ?>
    <div class="col-12"><div class="card border-0 shadow-sm"><div class="card-body text-center text-muted py-5">Belum ada kuliah.</div></div></div>
  <?php endif; ?>
  <?php foreach ($courses as $c): ?>
    <div class="col-md-4">
      <div class="card border-0 shadow-sm h-100"><div class="card-body">
        <span class="badge bg-success-subtle text-success-emphasis"><?= e($c['code']) ?></span>
        <h5 class="mt-2 mb-1"><?= e($c['name']) ?></h5>
        <div class="text-muted small mb-3"><?= e($c['teacher_name']) ?> · <?= e($c['student_count']) ?> peserta</div>
        <a href="<?= BASEURL ?>/courses/show/<?= e($c['id']) ?>" class="btn btn-outline-success btn-sm">Buka Kuliah</a>
      </div></div>
    </div>
  <?php endforeach; ?>
</div>
<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>