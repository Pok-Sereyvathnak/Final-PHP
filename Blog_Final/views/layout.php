<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="<?= csrf() ?>">
<title>Pulse — share your moment</title>
<link rel="stylesheet" href="/assets/style.css">
</head><body>
<header class="top">
  <a class="logo" href="/">pulse<span>●</span></a>
  <input id="search" type="search" placeholder="Search posts…" value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off">
  <nav>
    <?php if ($user): ?>
      <a class="btn" href="/post/new">＋ Post</a>
      <?php if ($user['role'] === 'admin'): ?><a href="/admin">Admin</a><?php endif; ?>
      <a href="/u/<?= (int) $user['id'] ?>"><?= e($user['name']) ?></a>
      <form method="post" action="/logout"><?= csrf_field() ?><button class="link">Logout</button></form>
    <?php else: ?>
      <a href="/login">Log in</a><a class="btn" href="/register">Join</a>
    <?php endif; ?>
  </nav>
</header>
<main><?= $content ?></main>
<nav class="tabbar">
  <a href="/">🏠</a><a href="/post/new">＋</a><a href="<?= $user ? '/u/' . (int) $user['id'] : '/login' ?>">👤</a>
</nav>
<script src="/assets/app.js"></script>
</body></html>
