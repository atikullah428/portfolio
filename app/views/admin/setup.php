<form class="card auth-card" method="post" action="/admin/setup">
  <h1>Create admin account</h1>
  <p class="muted">This page only works once. After the first account is created it redirects to the login page.</p>
  <?php if ($error): ?><p class="alert alert-err" role="alert"><?= e($error) ?></p><?php endif; ?>
  <?= csrf_field() ?>
  <label>Your name<input name="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
  <label>Email<input type="email" name="email" required autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>"></label>
  <label>Password <small>(10+ characters)</small><input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
  <label>Confirm password<input type="password" name="password_confirm" required minlength="10" autocomplete="new-password"></label>
  <button class="btn btn-primary btn-block" type="submit">Create account</button>
</form>
