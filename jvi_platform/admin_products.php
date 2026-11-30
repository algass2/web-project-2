<?php
require_once 'includes/auth.php';
require_admin();

$me = current_user();
$errors = [];
$imgDir = __DIR__ . '/uploads/products/';
$editing = isset($_GET['edit']) ? row('SELECT * FROM products WHERE id = ?', [(int)$_GET['edit']]) : null;
$form = $editing ?: ['name' => '', 'category' => array_key_first(PRODUCT_CATEGORIES), 'description' => '', 'price' => '', 'stock' => 0, 'is_featured' => 0, 'image' => null];

if (check_post()) {
    $action = $_POST['action'] ?? 'save';
    if ($action === 'delete') {
        $old = row('SELECT image FROM products WHERE id = ?', [(int)$_POST['id']]);
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([(int)$_POST['id']]);
        if ($old && $old['image'] && is_file($imgDir . $old['image'])) unlink($imgDir . $old['image']);
        set_flash('Product deleted.');
        redirect('admin_products.php');
    }
    if ($action === 'stock') {
        $pdo->prepare('UPDATE products SET stock = ? WHERE id = ?')->execute([max(0, (int)$_POST['stock']), (int)$_POST['id']]);
        set_flash('Stock updated.');
        redirect('admin_products.php');
    }

    $form = [
        'name'        => trim($_POST['name'] ?? ''),
        'category'    => $_POST['category'] ?? '',
        'description' => trim($_POST['description'] ?? ''),
        'price'       => trim($_POST['price'] ?? ''),
        'stock'       => (int)($_POST['stock'] ?? 0),
        'is_featured' => empty($_POST['is_featured']) ? 0 : 1,
        'image'       => $editing['image'] ?? null,
    ];
    if ($form['name'] === '' || mb_strlen($form['name']) > 150) $errors[] = 'Enter a product name (up to 150 characters).';
    if (!isset(PRODUCT_CATEGORIES[$form['category']])) $errors[] = 'Choose a category.';
    if ($form['description'] === '') $errors[] = 'Enter a description.';
    if (!is_numeric($form['price']) || $form['price'] < 0) $errors[] = 'Enter a valid price (numbers only, e.g. 3500).';
    if ($form['stock'] < 0) $errors[] = 'Stock cannot be negative.';

    // Optional product photo
    $newImage = null;
    if (!empty($_FILES['image']['name'])) {
        $f = $_FILES['image'];
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The photo could not be uploaded. Try a smaller file.';
        } elseif ($f['size'] > 3 * 1024 * 1024) {
            $errors[] = 'Product photos must be 3 MB or smaller.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if (!isset($allowed[$mime]) || !@getimagesize($f['tmp_name'])) {
                $errors[] = 'Upload a JPG, PNG or WEBP photo.';
            } else {
                $newImage = 'p_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
            }
        }
    }

    if (!$errors && $newImage) {
        if (!is_dir($imgDir)) mkdir($imgDir, 0775, true);
        if (move_uploaded_file($_FILES['image']['tmp_name'], $imgDir . $newImage)) {
            if ($form['image'] && is_file($imgDir . $form['image'])) unlink($imgDir . $form['image']);
            $form['image'] = $newImage;
        } else {
            $errors[] = 'Could not save the photo on the server.';
        }
    }
    if (!$errors && $editing && !empty($_POST['remove_image']) && !$newImage) {
        if ($form['image'] && is_file($imgDir . $form['image'])) unlink($imgDir . $form['image']);
        $form['image'] = null;
    }

    if (!$errors) {
        $vals = [$form['name'], $form['category'], $form['description'], round((float)$form['price'], 2), $form['stock'], $form['is_featured'], $form['image']];
        if ($editing) {
            $pdo->prepare('UPDATE products SET name=?, category=?, description=?, price=?, stock=?, is_featured=?, image=? WHERE id=?')->execute(array_merge($vals, [$editing['id']]));
            set_flash('Product updated.');
        } else {
            $pdo->prepare('INSERT INTO products (name, category, description, price, stock, is_featured, image, created_by, created_at) VALUES (?,?,?,?,?,?,?,?,?)')->execute(array_merge($vals, [$me['id'], now()]));
            set_flash('Product added to the catalogue.');
        }
        redirect('admin_products.php');
    }
}

$products = rows('SELECT * FROM products ORDER BY category, name');
$stockValue = 0; $lowStock = 0;
foreach ($products as $p) { $stockValue += $p['price'] * $p['stock']; if ($p['stock'] <= 5) $lowStock++; }

$pageTitle = 'Manage products';
$activeNav = 'admin';
$adminTab = 'products';
require 'includes/header.php';
require 'includes/admin_nav.php';
?>
<section class="stat-row">
  <div class="stat"><strong><?= count($products) ?></strong><span>products</span></div>
  <div class="stat"><strong><?= $lowStock ?></strong><span>low or out of stock</span></div>
  <div class="stat"><strong><?= e(money($stockValue)) ?></strong><span>stock value</span></div>
</section>

<div class="admin-split">
  <section class="panel">
    <h2><?= $editing ? 'Edit product' : 'Add a product' ?></h2>
    <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <label for="name">Product name</label><input type="text" id="name" name="name" maxlength="150" value="<?= e($form['name']) ?>" required>
      <div class="form-grid form-grid-3">
        <div><label for="category">Category</label><select id="category" name="category"><?php foreach (PRODUCT_CATEGORIES as $c => $img): ?><option <?= $form['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
        <div><label for="price">Price (<?= CURRENCY ?>)</label><input type="number" id="price" name="price" min="0" step="0.01" value="<?= e($form['price']) ?>" required></div>
        <div><label for="stock">In stock</label><input type="number" id="stock" name="stock" min="0" value="<?= (int)$form['stock'] ?>" required></div>
      </div>
      <label for="description">Description</label><textarea id="description" name="description" rows="4" required><?= e($form['description']) ?></textarea>
      <label for="image">Photo <span class="muted">(optional, JPG/PNG/WEBP up to 3 MB — without one, the category picture is shown)</span></label>
      <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
      <?php if ($editing && $editing['image']): ?>
        <p><img src="<?= e(product_image($editing)) ?>" alt="" class="thumb"> <label class="check"><input type="checkbox" name="remove_image" value="1"> Remove photo</label></p>
      <?php endif; ?>
      <label class="check"><input type="checkbox" name="is_featured" value="1" <?= $form['is_featured'] ? 'checked' : '' ?>> Feature on the home page</label>
      <button class="btn"><?= $editing ? 'Save changes' : 'Add product' ?></button>
      <?php if ($editing): ?><a href="admin_products.php" class="btn btn-outline">Cancel</a><?php endif; ?>
    </form>
  </section>
  <section>
    <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Product</th><th>Price</th><th>Stock</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($products as $p): ?>
        <tr>
          <td class="cell-user"><img src="<?= e(product_image($p)) ?>" alt="" class="thumb"> <div><a href="product.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a><?= $p['is_featured'] ? ' ' . badge('Featured', 'badge-match') : '' ?><br><span class="muted small"><?= e($p['category']) ?></span></div></td>
          <td><?= e(money($p['price'])) ?></td>
          <td>
            <form method="post" class="inline-form stock-form"><?= csrf_field() ?><input type="hidden" name="action" value="stock"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <label class="sr-only" for="s<?= (int)$p['id'] ?>">Stock for <?= e($p['name']) ?></label>
              <input type="number" id="s<?= (int)$p['id'] ?>" name="stock" min="0" value="<?= (int)$p['stock'] ?>"><button class="link-btn">Save</button></form>
            <?= stock_badge($p['stock']) ?>
          </td>
          <td class="cell-actions">
            <a href="admin_products.php?edit=<?= (int)$p['id'] ?>">Edit</a>
            <form method="post" class="inline-form" data-confirm="Delete this product?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="link-btn danger">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php if (!$products): ?><p class="muted">No products yet. Add the first one.</p><?php endif; ?>
  </section>
</div>
<?php require 'includes/footer.php'; ?>
