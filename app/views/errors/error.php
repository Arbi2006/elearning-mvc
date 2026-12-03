<?php require ROOT_PATH . '/app/views/layouts/header.php'; ?>
<div class="text-center" style="margin-top:10vh">
  <h1 class="display-3 fw-bold text-danger"><?= e($code) ?></h1>
  <h4><?= e($heading) ?></h4>
  <p class="text-muted"><?= e($message) ?></p>
  <a href="<?= BASEURL ?>" class="btn btn-success">Kembali ke Dashboard</a>
</div>
<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>