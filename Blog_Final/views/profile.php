<div class="card"><h1><?= e($profile['name']) ?></h1><small>Member since <?= e(substr($profile['created_at'], 0, 10)) ?> · <?= count($posts) ?> posts</small></div>
<section id="feed"><?= partial('_cards', compact('posts', 'user')) ?></section>
