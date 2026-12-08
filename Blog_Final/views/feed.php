<div class="chips">
  <a class="<?= !$cat && !$tag ? 'on' : '' ?>" href="/">All</a>
  <?php foreach ($cats as $c): ?><a class="<?= $cat === (int) $c['id'] ? 'on' : '' ?>" href="/?cat=<?= (int) $c['id'] ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
  <?php if ($tag): ?><a class="on" href="/">#<?= e($tag) ?> ✕</a><?php endif; ?>
</div>
<section id="feed"><?= partial('_cards', compact('posts', 'user')) ?></section>
