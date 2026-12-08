<?php if (!$posts): ?><p class="empty">Nothing here yet 🌱</p><?php endif; ?>
<?php foreach ($posts as $p): ?>
<article class="card">
  <div class="who"><a class="avatar" href="/u/<?= (int) $p['user_id'] ?>"><?= e(mb_strtoupper(mb_substr($p['author'], 0, 1))) ?></a>
    <div><a href="/u/<?= (int) $p['user_id'] ?>"><b><?= e($p['author']) ?></b></a><small><?= e(substr($p['created_at'], 0, 10)) ?><?= $p['category'] ? ' · ' . e($p['category']) : '' ?><?= $p['status'] === 'draft' ? ' · 📝 draft' : '' ?></small></div></div>
  <h2><a href="/post/<?= (int) $p['id'] ?>"><?= e($p['title']) ?></a></h2>
  <p><?= format_body(mb_strimwidth($p['body'], 0, 220, '…')) ?></p>
  <?php if ($p['image']): ?><img class="pic" src="/uploads/<?= e($p['image']) ?>" alt="" loading="lazy"><?php endif; ?>
  <div class="acts">
    <button class="like <?= $p['liked'] ? 'on' : '' ?>" data-id="<?= (int) $p['id'] ?>">♥ <span><?= (int) $p['likes'] ?></span></button>
    <a href="/post/<?= (int) $p['id'] ?>">💬 <?= (int) $p['comments'] ?></a>
  </div>
</article>
<?php endforeach; ?>
