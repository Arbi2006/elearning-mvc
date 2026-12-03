<?php require ROOT_PATH . '/app/views/layouts/header.php'; ?>
<div class="row justify-content-center" style="margin-top:8vh">
  <div class="col-md-5 col-lg-4">
    <div class="text-center mb-4">
      <h3 class="fw-bold text-success mb-0"><?= e(APP_NAME) ?></h3>
      <small class="text-muted">Platform pembelajaran Pemrograman Web</small>
    </div>
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <h5 class="mb-4 text-center">Masuk ke akun Anda</h5>
        <form method="post" action="<?= BASEURL ?>/auth/authenticate">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label" for="username">Username</label>
            <input type="text" id="username" name="username" class="form-control" required autofocus>
          </div>
          <div class="mb-4">
            <label class="form-label" for="password">Password</label>
            <input type="password" id="password" name="password" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-success w-100">Masuk</button>
        </form>
      </div>
    </div>
    <p class="text-center text-muted small mt-3">Belum punya akun? Hubungi admin.</p>
  </div>
</div>
<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>