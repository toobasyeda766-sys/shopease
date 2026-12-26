<?php
require_once __DIR__ . '/_auth.php';

$message = $_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);
$messageType = 'success';
$product = [
    'id' => '',
    'name' => '',
    'category_id' => '',
    'description' => '',
    'price' => '',
    'image' => '',
    'stock' => '0',
];
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($isPost) {
    $actionInput = $_POST['action'] ?? null;
    $action = is_string($actionInput) ? $actionInput : '';
    $token = $_POST['csrf_token'] ?? null;

    if (!admin_csrf_valid($token)) {
        $message = 'Your request could not be verified. Please try again.';
        $messageType = 'danger';
    } elseif ($action === 'delete') {
        $rawId = $_POST['id'] ?? null;
        $id = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;

        if ($id === false || $id === null || $id < 1) {
            $message = 'Invalid product.';
            $messageType = 'danger';
        } else {
            try {
                $stmt = $conn->prepare('DELETE FROM products WHERE id = ?');
                $stmt->execute([$id]);
                if ($stmt->rowCount() > 0) {
                    $_SESSION['admin_notice'] = 'Product deleted.';
                    header('Location: products.php');
                    exit;
                }
                $message = 'Product not found.';
                $messageType = 'danger';
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $message = 'This product is used in a cart or order and cannot be deleted.';
                    $messageType = 'danger';
                } else {
                    error_log('ShopEase admin product delete failed: ' . $e->getMessage());
                    $message = 'The product could not be deleted.';
                    $messageType = 'danger';
                }
            }
        }
    } elseif ($action === 'create' || $action === 'update') {
        $nameInput = $_POST['name'] ?? null;
        $categoryInput = $_POST['category_id'] ?? null;
        $descriptionInput = $_POST['description'] ?? null;
        $priceInput = $_POST['price'] ?? null;
        $imageInput = $_POST['image'] ?? null;
        $stockInput = $_POST['stock'] ?? null;
        $idInput = $_POST['id'] ?? null;

        $product = [
            'id' => is_string($idInput) ? $idInput : '',
            'name' => is_string($nameInput) ? trim($nameInput) : '',
            'category_id' => is_string($categoryInput) ? $categoryInput : '',
            'description' => is_string($descriptionInput) ? trim($descriptionInput) : '',
            'price' => is_string($priceInput) ? trim($priceInput) : '',
            'image' => is_string($imageInput) ? trim($imageInput) : '',
            'stock' => is_string($stockInput) ? $stockInput : '',
        ];
        $categoryId = filter_var($product['category_id'], FILTER_VALIDATE_INT);
        $stock = filter_var($product['stock'], FILTER_VALIDATE_INT);
        $priceValid = preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/', $product['price']) === 1;
        $imageValid = preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\.(?:jpe?g|png|gif|webp)\z/i', $product['image']) === 1;
        $id = filter_var($product['id'], FILTER_VALIDATE_INT);

        if (
            $product['name'] === ''
            || strlen($product['name']) > 150
            || $categoryId === false
            || $categoryId < 1
            || strlen($product['description']) > 60000
            || !$priceValid
            || strlen($product['image']) > 255
            || !$imageValid
            || $stock === false
            || $stock < 0
            || ($action === 'update' && ($id === false || $id < 1))
        ) {
            $message = 'Enter a valid name, category, price, image filename, and stock quantity.';
            $messageType = 'danger';
        } else {
            $categoryStmt = $conn->prepare('SELECT id FROM categories WHERE id = ?');
            $categoryStmt->execute([$categoryId]);

            if (!$categoryStmt->fetchColumn()) {
                $message = 'Choose an existing category.';
                $messageType = 'danger';
            } else {
                try {
                    if ($action === 'create') {
                        $stmt = $conn->prepare(
                            'INSERT INTO products (category_id, name, description, price, image, stock)
                             VALUES (?, ?, ?, ?, ?, ?)'
                        );
                        $stmt->execute([
                            $categoryId,
                            $product['name'],
                            $product['description'],
                            $product['price'],
                            $product['image'],
                            $stock,
                        ]);
                    } else {
                        $stmt = $conn->prepare(
                            'UPDATE products
                             SET category_id = ?, name = ?, description = ?, price = ?, image = ?, stock = ?
                             WHERE id = ?'
                        );
                        $stmt->execute([
                            $categoryId,
                            $product['name'],
                            $product['description'],
                            $product['price'],
                            $product['image'],
                            $stock,
                            $id,
                        ]);
                        if ($stmt->rowCount() === 0) {
                            $existsStmt = $conn->prepare('SELECT id FROM products WHERE id = ?');
                            $existsStmt->execute([$id]);
                            if (!$existsStmt->fetchColumn()) {
                                $message = 'Product not found.';
                                $messageType = 'danger';
                            }
                        }
                    }

                    if ($messageType === 'success') {
                        $_SESSION['admin_notice'] = $action === 'create' ? 'Product added.' : 'Product updated.';
                        header('Location: products.php');
                        exit;
                    }
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $message = 'A product with this name already exists in that category.';
                    } else {
                        error_log('ShopEase admin product save failed: ' . $e->getMessage());
                        $message = 'The product could not be saved.';
                    }
                    $messageType = 'danger';
                }
            }
        }
    } else {
        $message = 'Invalid product action.';
        $messageType = 'danger';
    }
}

$categories = $conn->query('SELECT id, name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);

if (!$isPost) {
    $rawEditId = $_GET['edit'] ?? null;
    $editId = is_string($rawEditId) ? filter_var($rawEditId, FILTER_VALIDATE_INT) : false;
    if ($editId !== false && $editId !== null && $editId > 0) {
        $stmt = $conn->prepare(
            'SELECT id, name, category_id, description, price, image, stock
             FROM products WHERE id = ?'
        );
        $stmt->execute([$editId]);
        $existingProduct = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($existingProduct) {
            $product = $existingProduct;
        } else {
            $message = 'Product not found.';
            $messageType = 'danger';
        }
    }
}

$products = $conn->query(
    'SELECT products.id, products.name, products.price, products.image, products.stock,
            categories.name AS category_name
     FROM products
     INNER JOIN categories ON categories.id = products.category_id
     ORDER BY products.id DESC'
)->fetchAll(PDO::FETCH_ASSOC);

admin_render_header('Products');
?>
<h1 class="mb-4">Manage Products</h1>

<?php if ($message !== ''): ?>
    <div class="alert alert-<?php echo admin_h($messageType); ?>" role="alert">
        <?php echo admin_h($message); ?>
    </div>
<?php endif; ?>

<section class="card shadow-sm p-4 mb-4">
    <h2 class="h4"><?php echo $product['id'] !== '' ? 'Edit Product' : 'Add Product'; ?></h2>
    <?php if (!$categories): ?>
        <p class="mb-0">Create a category before adding products.</p>
    <?php else: ?>
        <form method="post" action="products.php">
            <input type="hidden" name="csrf_token" value="<?php echo admin_h($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="action" value="<?php echo $product['id'] !== '' ? 'update' : 'create'; ?>">
            <input type="hidden" name="id" value="<?php echo admin_h($product['id']); ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">Product Name</label>
                    <input type="text" id="name" name="name" class="form-control" maxlength="150"
                        value="<?php echo admin_h($product['name']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="category_id" class="form-label">Category</label>
                    <select id="category_id" name="category_id" class="form-select" required>
                        <option value="">Choose a category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo (int) $category['id']; ?>"
                                <?php echo (string) $product['category_id'] === (string) $category['id'] ? 'selected' : ''; ?>>
                                <?php echo admin_h($category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="price" class="form-label">Price (Rs.)</label>
                    <input type="number" id="price" name="price" class="form-control"
                        min="0" max="99999999.99" step="0.01" value="<?php echo admin_h($product['price']); ?>" required>
                </div>
                <div class="col-md-4">
                    <label for="stock" class="form-label">Stock</label>
                    <input type="number" id="stock" name="stock" class="form-control" min="0"
                        value="<?php echo admin_h($product['stock']); ?>" required>
                </div>
                <div class="col-md-4">
                    <label for="image" class="form-label">Image filename</label>
                    <input type="text" id="image" name="image" class="form-control" maxlength="255"
                        placeholder="headphones.jpg" value="<?php echo admin_h($product['image']); ?>" required>
                    <div class="form-text">Place the image in assets/images/ first.</div>
                </div>
                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" class="form-control" rows="3"
                        maxlength="60000"><?php echo admin_h($product['description']); ?></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $product['id'] !== '' ? 'Save Changes' : 'Add Product'; ?>
                    </button>
                    <?php if ($product['id'] !== ''): ?>
                        <a href="products.php" class="btn btn-outline-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="card shadow-sm p-4">
    <h2 class="h4 mb-3">Products</h2>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
                <tr><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($products as $item): ?>
                    <tr>
                        <td><?php echo admin_h($item['name']); ?></td>
                        <td><?php echo admin_h($item['category_name']); ?></td>
                        <td>Rs. <?php echo number_format((float) $item['price'], 2); ?></td>
                        <td><?php echo (int) $item['stock']; ?></td>
                        <td class="text-nowrap">
                            <a href="products.php?edit=<?php echo (int) $item['id']; ?>"
                                class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="post" action="products.php" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?php echo admin_h($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$products): ?>
                    <tr><td colspan="5" class="text-center">No products found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_render_footer(); ?>
