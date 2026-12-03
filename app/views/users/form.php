<?php require ROOT_PATH . '/app/views/layouts/header.php'; $editing = !empty($u); ?>
<h3 class="fw-bold mb-4"><?= $editing ? 'Edit Pengguna' : 'Tambah Pengguna' ?></h3>
<div class="card border-0 shadow-sm"><div class="card-body">
  <form method="post" action="<?= BASEURL ?>/users/<?= $editing ? 'update' : 'store' ?>" autocomplete="off">
    <?= csrf_field() ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= e($u['id']) ?>"><?php endif; ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="username">Username *</label>
        <input id="username" name="username" class="form-control" maxlength="30" required
               value="<?= e($u['username'] ?? '') ?>" <?= $editing ? 'readonly' : '' ?>>
        <?php if (!$editing): ?><div class="form-text">Huruf kecil, angka, titik, garis bawah.</div><?php endif; ?>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="full_name">Nama Lengkap *</label>
        <input id="full_name" name="full_name" class="form-control" maxlength="100" required value="<?= e($u['full_name'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label" for="identity_no">NIM / NIDN</label>
        <input id="identity_no" name="identity_no" class="form-control" maxlength="30" value="<?= e($u['identity_no'] ?? '') ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label" for="role">Peran *</label>
        <select id="role" name="role" class="form-select" required>
          <?php foreach (['student' => 'Mahasiswa', 'teacher' => 'Dosen', 'admin' => 'Admin'] as $k => $v): ?>
            <option value="<?= e($k) ?>" <?= ($u['role'] ?? 'student') === $k ? 'selected' : '' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="password"><?= $editing ? 'Password Baru' : 'Password *' ?></label>
        <input id="password" type="password" name="password" class="form-control" minlength="8" <?= $editing ? '' : 'required' ?>>
        <?php if ($editing): ?><div class="form-text">Kosongkan jika tidak diganti.</div><?php endif; ?>
      </div>
    </div>
    <div class="mt-4">
      <button class="btn btn-success"><?= $editing ? 'Update' : 'Simpan' ?></button>
      <a href="<?= BASEURL ?>/users" class="btn btn-light">Batal</a>
    </div>
  </form>
</div></div>
<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>