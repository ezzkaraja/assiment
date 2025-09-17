<?php

session_start();


function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}


$categories = ['Electronics', 'Books', 'Clothing', 'Home', 'Sports', 'Other'];
if (!isset($_SESSION['products'])) {
    $_SESSION['products'] = [
        [
            'id' => 1,
            'name' => 'USB-C Charger 45W',
            'description' => 'Fast charger compatible with most USB-C devices.',
            'price' => 19.99,
            'category' => 'Electronics',
            'image' => 'https://via.placeholder.com/80x60?text=Charger'
        ],
        [
            'id' => 2,
            'name' => 'Running T-Shirt',
            'description' => 'Lightweight breathable sports t-shirt.',
            'price' => 14.50,
            'category' => 'Sports',
            'image' => 'https://via.placeholder.com/80x60?text=Tee'
        ],
    ];
}


function next_id() {
    $max = 0;
    foreach ($_SESSION['products'] as $p) $max = max($max, (int)$p['id']);
    return $max + 1;
}
function find_product_index($id) {
    foreach ($_SESSION['products'] as $i => $p) {
        if ((string)$p['id'] === (string)$id) return $i;
    }
    return -1;
}


$errors = [];                
$submittedData = [];      
$mode = 'create';           
$editProduct = null;
$edit_id = isset($_GET['edit_id']) ? trim($_GET['edit_id']) : '';


if ($edit_id !== '') {
    $idx = find_product_index($edit_id);
    if ($idx >= 0) {
        $mode = 'edit';
        $editProduct = $_SESSION['products'][$idx];
        $submittedData = $editProduct; 
    } else {
        set_flash('danger', 'Product to edit not found.');
        header("Location: index.php");
        exit;
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';

    if ($action === 'delete') {
        $del_id = $_POST['id'] ?? '';
        $idx = find_product_index($del_id);
        if ($idx >= 0) {
            array_splice($_SESSION['products'], $idx, 1);
            set_flash('success', 'Product deleted successfully.');
        } else {
            set_flash('danger', 'Product not found for deletion.');
        }
        header("Location: index.php");
        exit;
    }

   
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $image = trim($_POST['image'] ?? ''); 

    
    $submittedData = [
        'name' => $name,
        'description' => $description,
        'price' => $price,
        'category' => $category,
        'image' => $image,
    ];

    
    if ($name === '' || mb_strlen($name) < 3) {
        $errors['name'] = 'Name is required (min 3 chars).';
    }
    if ($description === '' || mb_strlen($description) < 10) {
        $errors['description'] = 'Description is required (min 10 chars).';
    }
    if ($price === '' || !is_numeric($price) || (float)$price <= 0) {
        $errors['price'] = 'Price must be a positive number.';
    }
    if ($category === '' || !in_array($category, $categories, true)) {
        $errors['category'] = 'Please choose a valid category.';
    }
    if ($image !== '' && !filter_var($image, FILTER_VALIDATE_URL)) {
        $errors['image'] = 'Image must be a valid URL (or leave empty).';
    }

    
    if (!empty($errors)) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_data'] = $submittedData;
        set_flash('danger', 'Please fix the errors below and resubmit.');
        
        $redirect = 'index.php';
        if ($action === 'update' && isset($_POST['id'])) {
            $redirect .= '?edit_id=' . urlencode($_POST['id']);
        }
        header("Location: $redirect");
        exit;
    }


    if ($action === 'add') {
        $new = [
            'id' => next_id(),
            'name' => $name,
            'description' => $description,
            'price' => (float)$price,
            'category' => $category,
            'image' => $image !== '' ? $image : 'https://via.placeholder.com/80x60?text=Item',
        ];
        $_SESSION['products'][] = $new;
        set_flash('success', 'Product added successfully.');
    } elseif ($action === 'update') {
        $upd_id = $_POST['id'] ?? '';
        $idx = find_product_index($upd_id);
        if ($idx >= 0) {
            $_SESSION['products'][$idx]['name'] = $name;
            $_SESSION['products'][$idx]['description'] = $description;
            $_SESSION['products'][$idx]['price'] = (float)$price;
            $_SESSION['products'][$idx]['category'] = $category;
            $_SESSION['products'][$idx]['image'] = $image !== '' ? $image : $_SESSION['products'][$idx]['image'];
            set_flash('success', 'Product updated successfully.');
        } else {
            set_flash('danger', 'Product not found for update.');
        }
    }

    unset($_SESSION['form_errors'], $_SESSION['form_data']);

  
    header("Location: index.php");
    exit;
}


if (isset($_SESSION['form_errors'])) {
    $errors = $_SESSION['form_errors'];
    unset($_SESSION['form_errors']);
}
if (isset($_SESSION['form_data'])) {
    $submittedData = $_SESSION['form_data'];
    unset($_SESSION['form_data']);
}


function old($key, $default = '') {
    global $submittedData;
    $val = $submittedData[$key] ?? $default;
    return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8');
}
function h($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }

?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <title>PHP Product Inventory</title>

   
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
      crossorigin="anonymous">
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
      crossorigin="anonymous"></script>

    <style>
        body { background:#f8f9fa; }
        .page-header { margin: 24px 0; }
        .table img { border-radius: 6px; }
        .required::after { content:" *"; color:#dc3545; }
    </style>
</head>
<body>
<div class="container my-4">
    <div class="page-header d-flex align-items-center justify-content-between">
        <h1 class="h3 mb-0">Product Inventory</h1>
        <span class="text-muted">Arrays + Forms + Bootstrap</span>
    </div>

    <?php if ($flash = get_flash()): ?>
        <div class="alert alert-<?= h($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= h($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">There are errors in your submission. Please review the form below.</div>
    <?php endif; ?>

    <div class="row g-4">
    
        <div class="col-12 col-lg-7">
            <div class="card">
                <div class="card-header bg-white">
                    <strong>Products (<?= count($_SESSION['products']) ?>)</strong>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Image</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($_SESSION['products'])): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">No products yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($_SESSION['products'] as $p): ?>
                                    <tr>
                                        <td><?= h($p['id']) ?></td>
                                        <td>
                                            <?php if (!empty($p['image'])): ?>
                                                <img src="<?= h($p['image']) ?>" alt="<?= h($p['name']) ?>" width="80" height="60">
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= h($p['name']) ?></div>
                                            <div class="text-muted small"><?= h($p['description']) ?></div>
                                        </td>
                                        <td><?= h($p['category']) ?></td>
                                        <td class="text-end">$<?= number_format((float)$p['price'], 2) ?></td>
                                        <td class="text-center">
                                            <a class="btn btn-sm btn-outline-primary" href="?edit_id=<?= urlencode($p['id']) ?>">Edit</a>

                                            <form method="post" class="d-inline"
                                                  onsubmit="return confirm('Delete this product?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= h($p['id']) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer text-muted small">
                    Table uses <code>table</code> + <code>table-striped</code>. Prices are formatted with <code>number_format(2)</code>.
                </div>
            </div>
        </div>

        
        <div class="col-12 col-lg-5">
            <div class="card">
                <div class="card-header bg-white">
                    <strong><?= $mode === 'edit' ? 'Edit Product' : 'Add New Product' ?></strong>
                </div>
                <div class="card-body">
                    <form method="post" novalidate>
                        <?php if ($mode === 'edit' && $editProduct): ?>
                            <input type="hidden" name="id" value="<?= h($editProduct['id']) ?>">
                        <?php endif; ?>
                        <input type="hidden" name="action" value="<?= $mode === 'edit' ? 'update' : 'add' ?>">

                        <div class="mb-3">
                            <label class="form-label required" for="name">Name</label>
                            <input type="text"
                                   class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                                   id="name" name="name" value="<?= old('name') ?>" placeholder="e.g., Wireless Mouse">
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback"><?= h($errors['name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label required" for="description">Description</label>
                            <textarea
                                class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                                id="description" name="description" rows="3"
                                placeholder="Write a short description..."><?= old('description') ?></textarea>
                            <?php if (isset($errors['description'])): ?>
                                <div class="invalid-feedback"><?= h($errors['description']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label required" for="price">Price (USD)</label>
                            <input type="text"
                                   class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                                   id="price" name="price" value="<?= old('price') ?>" placeholder="e.g., 12.99">
                            <?php if (isset($errors['price'])): ?>
                                <div class="invalid-feedback"><?= h($errors['price']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label required" for="category">Category</label>
                            <select
                                class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>"
                                id="category" name="category">
                                <option value="">-- Select --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= h($cat) ?>"
                                        <?= old('category') === $cat ? 'selected' : '' ?>>
                                        <?= h($cat) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['category'])): ?>
                                <div class="invalid-feedback"><?= h($errors['category']) ?></div>
                            <?php endif; ?>
                        </div>

                
                        <div class="mb-3">
                            <label class="form-label" for="image">Image URL (optional)</label>
                            <input type="url"
                                   class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>"
                                   id="image" name="image" value="<?= old('image') ?>" placeholder="https://...">
                            <?php if (isset($errors['image'])): ?>
                                <div class="invalid-feedback"><?= h($errors['image']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-<?= $mode === 'edit' ? 'warning' : 'primary' ?>">
                                <?= $mode === 'edit' ? 'Update' : 'Add' ?>
                            </button>
                            <?php if ($mode === 'edit'): ?>
                                <a class="btn btn-secondary" href="index.php">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
                <div class="card-footer text-muted small">
                    Form uses Bootstrap classes (<code>form-control</code>, <code>is-invalid</code>, <code>invalid-feedback</code>) and preserves inputs on error.
                </div>
            </div>
        </div>
    </div>

    <hr class="my-4">
    <div class="small text-muted">
        <strong>Notes:</strong> Data is stored in <code>$_SESSION['products']</code> for the current session.
        This satisfies the array requirement and lets the app behave like a mini inventory without a database.
    </div>
</div>
</body>
</html>
