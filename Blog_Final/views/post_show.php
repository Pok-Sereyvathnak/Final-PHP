<?= partial('_cards', ['posts' => [$post], 'user' => $user]) ?>
<?php if (Policy::canEdit($user, $post)): ?>
<div class="row">
  <a class="btn ghost" href="/post/<?= (int) $post['id'] ?>/edit">Edit</a>
  <form method="post" action="/post/<?= (int) $post['id'] ?>/delete" onsubmit="return confirm('Delete this post?')"><?= csrf_field() ?><button class="btn danger">Delete</button></form>
</div>
<?php endif; ?>
<section class="card"><h3>Comments (<span id="ccount"><?= count($comments) ?></span>)</h3>
  <ul id="comments"><?php foreach ($comments as $c): ?><li><b><?= e($c['name']) ?></b> <?= e($c['body']) ?></li><?php endforeach; ?></ul>
  <?php if ($user): ?>
  <form id="cform" data-id="<?= (int) $post['id'] ?>"><input name="body" maxlength="500" placeholder="Add a comment…" required><button class="btn">Send</button></form>
  <small id="cerr"></small>
  <?php else: ?><p><a href="/login">Log in</a> to comment.</p><?php endif; ?>
</section>
