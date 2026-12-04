<div class="form-box form-wide">
  <h2><?= e($formTitle) ?></h2>
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" data-validate="recipe" novalidate>
    <?= csrfField() ?>
    <label>Title</label><input type="text" name="title" maxlength="150" value="<?= e($v['title']) ?>"><span class="error"></span>
    <label>Category</label>
    <select name="category_id">
      <option value="">-- Select --</option>
      <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $v['category_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select><span class="error"></span>
    <label>Description</label><textarea name="description"><?= e($v['description']) ?></textarea>
    <label>Ingredients (one per line)</label><textarea name="ingredients"><?= e($v['ingredients']) ?></textarea><span class="error"></span>
    <label>Instructions (one step per line)</label><textarea name="instructions"><?= e($v['instructions']) ?></textarea><span class="error"></span>
    <label>Image (JPG/PNG, max 2MB)<?= $current ? ' — leave empty to keep current' : '' ?></label>
    <?php if ($current): ?><p><img src="assets/uploads/<?= e($current) ?>" alt="" style="max-width:160px;border-radius:8px"></p><?php endif; ?>
    <input type="file" name="image" accept=".jpg,.jpeg,.png,image/jpeg,image/png"><span class="error"></span>
    <p><button class="btn"><?= e($btnText) ?></button> <a class="btn btn-outline" href="recipes.php">Cancel</a></p>
  </form>
</div>
