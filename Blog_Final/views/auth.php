<form class="box" method="post" action="/<?= $reg ? 'register' : 'login' ?>">
  <h1><?= $reg ? 'Join Pulse' : 'Welcome back' ?></h1>
  <?= csrf_field() ?>
  <?php if ($reg): ?><label>Name<input name="name" value="<?= e($old['name'] ?? '') ?>" required></label><?php if (isset($errors['name'])): ?><em><?= e($errors['name']) ?></em><?php endif; endif; ?>
  <label>Email<input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" required></label>
  <?php if (isset($errors['email'])): ?><em><?= e($errors['email']) ?></em><?php endif; ?>
  <label>Password<input type="password" name="password" required></label>
  <?php if (isset($errors['password'])): ?><em><?= e($errors['password']) ?></em><?php endif; ?>
  <button class="btn big"><?= $reg ? 'Create account' : 'Log in' ?></button>
  <p><?= $reg ? 'Have an account? <a href="/login">Log in</a>' : 'New here? <a href="/register">Join</a>' ?></p>
</form>
