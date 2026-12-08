<div class="card"><h1>Admin</h1><h3>Users</h3>
<table><tr><th>Name</th><th>Email</th><th>Role</th><th>Posts</th></tr>
<?php foreach ($users as $u): ?><tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['role']) ?></td><td><?= (int) $u['n'] ?></td></tr><?php endforeach; ?></table></div>
<h3>All posts (open one to edit/delete)</h3>
<section id="feed"><?= partial('_cards', compact('posts', 'user')) ?></section>
