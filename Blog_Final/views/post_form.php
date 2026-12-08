<form class="box" method="post" enctype="multipart/form-data" action="<?= $editing ? '/post/' . (int) $id . '/edit' : '/post/new' ?>">
  <h1><?= $editing ? 'Edit post' : 'New post' ?></h1>
  <?= csrf_field() ?>
  <label>Title<input name="title" maxlength="120" value="<?= e($post['title'] ?? '') ?>" required></label>
  <?php if (isset($errors['title'])): ?><em><?= e($errors['title']) ?></em><?php endif; ?>
  <label>What's on your mind? Use #hashtags<textarea name="body" rows="5" maxlength="2000" required><?= e($post['body'] ?? '') ?></textarea></label>
  <?php if (isset($errors['body'])): ?><em><?= e($errors['body']) ?></em><?php endif; ?>
  <label>Category<select name="category_id"><?php foreach ($cats as $c): ?>
    <option value="<?= (int) $c['id'] ?>" <?= (int) ($post['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
  <?php if (isset($errors['category_id'])): ?><em><?= e($errors['category_id']) ?></em><?php endif; ?>
  <label>Photo (JPG/PNG/WEBP, max 2 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
  <?php if (isset($errors['image'])): ?><em><?= e($errors['image']) ?></em><?php endif; ?>
  <label class="row"><input type="checkbox" name="draft" <?= ($post['status'] ?? '') === 'draft' || isset($post['draft']) ? 'checked' : '' ?>> Save as draft</label>
  <button class="btn big"><?= $editing ? 'Save' : 'Publish' ?></button>
</form>
