<form class="card auth-card" method="post" action="/admin/login">
  <h1>Admin login</h1>
  <?php if ($error): ?><p class="alert alert-err" role="alert"><?= e($error) ?></p><?php endif; ?>
  <?= csrf_field() ?>
  <label>Email<input type="email" name="email" required autocomplete="username" autofocus></label>
  <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
  <button class="btn btn-primary btn-block" type="submit">Log in</button>
</form>
