<?php require ROOT_PATH . '/app/views/layouts/header.php'; ?>
<div class="text-muted small"><?= e($course['code']) ?> / Materi</div>
<h3 class="fw-bold mb-4">Unggah Materi</h3>
<div class="card border-0 shadow-sm" style="max-width:720px"><div class="card-body">
  <form method="post" action="<?= BASEURL ?>/materials/store" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="course_id" value="<?= e($course['id']) ?>">
    <div class="mb-3">
      <label class="form-label" for="title">Judul materi *</label>
      <input id="title" name="title" class="form-control" maxlength="150" required>
    </div>
    <div class="mb-3">
      <label class="form-label" for="description">Deskripsi (opsional)</label>
      <textarea id="description" name="description" rows="3" class="form-control"></textarea>
    </div>
    <div class="mb-2">
      <label class="form-label" for="file">Berkas *</label>
      <input id="file" type="file" name="file" class="form-control" required
             accept=".pdf,.docx,.pptx,.xlsx,.zip,.png,.jpg,.jpeg">
    </div>
    <div class="form-text mb-4">PDF, DOCX, PPTX, XLSX, ZIP, PNG, JPG · maks <?= round(UPLOAD_MAX_MATERIAL / 1048576) ?> MB. Jenis berkas diperiksa dari isinya, bukan dari namanya.</div>
    <button class="btn btn-success">Unggah</button>
    <a href="<?= BASEURL ?>/courses/show/<?= e($course['id']) ?>?tab=materi" class="btn btn-light">Batal</a>
  </form>
</div></div>
<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>