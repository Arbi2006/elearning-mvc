<?php require ROOT_PATH . '/app/views/layouts/header.php'; $editing = !empty($a); ?>
<div class="text-muted small"><?= e($course['code']) ?> / Tugas</div>
<h3 class="fw-bold mb-4"><?= $editing ? 'Edit Tugas' : 'Buat Tugas' ?></h3>
<div class="card border-0 shadow-sm" style="max-width:720px"><div class="card-body">
  <form method="post" action="<?= BASEURL ?>/assignments/<?= $editing ? 'update' : 'store' ?>">
    <?= csrf_field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= e($a['id']) ?>">
    <?php else: ?><input type="hidden" name="course_id" value="<?= e($course['id']) ?>"><?php endif; ?>
    <div class="mb-3">
      <label class="form-label" for="title">Judul tugas *</label>
      <input id="title" name="title" class="form-control" maxlength="150" required value="<?= e($a['title'] ?? '') ?>">
    </div>
    <div class="mb-3">
      <label class="form-label" for="description">Instruksi</label>
      <textarea id="description" name="description" rows="5" class="form-control"><?= e($a['description'] ?? '') ?></textarea>
    </div>
    <div class="row g-3 mb-3">
      <div class="col-md-7">
        <label class="form-label" for="due_at">Tenggat *</label>
        <input id="due_at" type="datetime-local" name="due_at" class="form-control" required
               value="<?= e($editing ? date('Y-m-d\TH:i', strtotime($a['due_at'])) : date('Y-m-d\T23:59', strtotime('+7 days'))) ?>">
      </div>
      <div class="col-md-5">
        <label class="form-label" for="max_score">Nilai maksimum *</label>
        <input id="max_score" type="number" name="max_score" class="form-control" min="1" max="1000" required
               value="<?= e($a['max_score'] ?? 100) ?>">
      </div>
    </div>
    <div class="form-check mb-4">
      <input class="form-check-input" type="checkbox" id="allow_late" name="allow_late" value="1"
             <?= !empty($a['allow_late']) ? 'checked' : '' ?>>
      <label class="form-check-label" for="allow_late">Izinkan pengumpulan terlambat</label>
    </div>
    <button class="btn btn-success"><?= $editing ? 'Update' : 'Simpan' ?></button>
    <a href="<?= BASEURL ?>/courses/show/<?= e($course['id']) ?>?tab=tugas" class="btn btn-light">Batal</a>
  </form>
</div></div>
<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>