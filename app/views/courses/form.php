<?php require ROOT_PATH . '/app/views/layouts/header.php'; $editing = !empty($course); ?>
<h3 class="fw-bold mb-4"><?= $editing ? 'Edit Kuliah' : 'Tambah Kuliah' ?></h3>
<div class="card border-0 shadow-sm"><div class="card-body">
  <form method="post" action="<?= BASEURL ?>/courses/<?= $editing ? 'update' : 'store' ?>">
    <?= csrf_field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= e($course['id']) ?>"><?php endif; ?>
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label" for="code">Kode Kuliah *</label>
        <input id="code" name="code" class="form-control" maxlength="20" required value="<?= e($course['code'] ?? '') ?>">
      </div>
      <div class="col-md-8">
        <label class="form-label" for="name">Nama Kuliah *</label>
        <input id="name" name="name" class="form-control" maxlength="150" required value="<?= e($course['name'] ?? '') ?>">
      </div>
      <?php if (!empty($teachers)): ?>
      <div class="col-md-6">
        <label class="form-label" for="teacher_id">Dosen Pengampu *</label>
        <select id="teacher_id" name="teacher_id" class="form-select" required>
          <option value="">- Pilih dosen -</option>
          <?php foreach ($teachers as $t): ?>
            <option value="<?= e($t['id']) ?>" <?= (string) ($course['teacher_id'] ?? '') === (string) $t['id'] ? 'selected' : '' ?>><?= e($t['full_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
      <div class="col-12">
        <label class="form-label" for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="3" class="form-control"><?= e($course['description'] ?? '') ?></textarea>
      </div>
    </div>
    <div class="mt-4">
      <button class="btn btn-success"><?= $editing ? 'Update' : 'Simpan' ?></button>
      <a href="<?= BASEURL ?>/courses" class="btn btn-light">Batal</a>
    </div>
  </form>
</div></div>
<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>