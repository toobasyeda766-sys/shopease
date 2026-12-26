<?php
require_once __DIR__ . '/_auth.php';

$message = $_SESSION['admin_notice'] ?? '';
unset($_SESSION['admin_notice']);
$messageType = 'success';
$category = ['id' => '', 'name' => '', 'description' => ''];
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($isPost) {
    $token = $_POST['csrf_token'] ?? null;
    $actionInput = $_POST['action'] ?? null;
    $action = is_string($actionInput) ? $actionInput : '';

    if (!admin_csrf_valid($token)) {
        $message = 'Your request could not be verified. Please try again.';
        $messageType = 'danger';
    } elseif ($action === 'delete') {
        $rawId = $_POST['id'] ?? null;
        $id = is_string($rawId) ? filter_var($rawId, FILTER_VALIDATE_INT) : false;

        if ($id === false || $id === null || $id < 1) {
            $message = 'Invalid category.';
            $messageType = 'danger';
        } else {
            try {
                $stmt = $conn->prepare('DELETE FROM categories WHERE id = ?');
                $stmt->execute([$id]);
                if ($stmt->rowCount() > 0) {
                    $_SESSION['admin_notice'] = 'Category deleted.';
                    header('Location: categories.php');
                    exit;
                }
                $message = 'Category not found.';
                $messageType = 'danger';
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $message = 'This category still has products and cannot be deleted.';
                } else {
                    error_log('ShopEase admin category delete failed: ' . $e->getMessage());
                    $message = 'The category could not be deleted.';
                }
                $messageType = 'danger';
            }
        }
    } elseif ($action === 'create' || $action === 'update') {
        $idInput = $_POST['id'] ?? null;
        $nameInput = $_POST['name'] ?? null;
        $descriptionInput = $_POST['description'] ?? null;
        $category = [
            'id' => is_string($idInput) ? $idInput : '',
            'name' => is_string($nameInput) ? trim($nameInput) : '',
            'description' => is_string($descriptionInput) ? trim($descriptionInput) : '',
        ];
        $id = filter_var($category['id'], FILTER_VALIDATE_INT);

        if (
            $category['name'] === ''
            || strlen($category['name']) > 100
            || strlen($category['description']) > 60000
            || ($action === 'update' && ($id === false || $id < 1))
        ) {
            $message = 'Enter a valid category name and description.';
            $messageType = 'danger';
        } else {
            try {
                if ($action === 'create') {
                    $stmt = $conn->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
                    $stmt->execute([$category['name'], $category['description']]);
                } else {
                    $stmt = $conn->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
                    $stmt->execute([$category['name'], $category['description'], $id]);
                    $existsStmt = $conn->prepare('SELECT id FROM categories WHERE id = ?');
                    $existsStmt->execute([$id]);
                    if (!$existsStmt->fetchColumn()) {
                        $message = 'Category not found.';
                        $messageType = 'danger';
                    }
                }

                if ($messageType === 'success') {
                    $_SESSION['admin_notice'] = $action === 'create' ? 'Category added.' : 'Category updated.';
                    header('Location: categories.php');
                    exit;
                }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $message = 'A category with this name already exists.';
                } else {
                    error_log('ShopEase admin category save failed: ' . $e->getMessage());
                    $message = 'The category could not be saved.';
                }
                $messageType = 'danger';
            }
        }
    } else {
        $message = 'Invalid category action.';
        $messageType = 'danger';
    }
}

if (!$isPost) {
    $rawEditId = $_GET['edit'] ?? null;
    $editId = is_string($rawEditId) ? filter_var($rawEditId, FILTER_VALIDATE_INT) : false;
    if ($editId !== false && $editId !== null && $editId > 0) {
        $stmt = $conn->prepare('SELECT id, name, description FROM categories WHERE id = ?');
        $stmt->execute([$editId]);
        $existingCategory = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($existingCategory) {
            $category = $existingCategory;
        } else {
            $message = 'Category not found.';
            $messageType = 'danger';
        }
    }
}

$categories = $conn->query(
    'SELECT categories.id, categories.name, categories.description, COUNT(products.id) AS product_count
     FROM categories
     LEFT JOIN products ON products.category_id = categories.id
     GROUP BY categories.id, categories.name, categories.description
     ORDER BY categories.name'
)->fetchAll(PDO::FETCH_ASSOC);

admin_render_header('Categories');
?>
<h1 class="mb-4">Manage Categories</h1>

<?php if ($message !== ''): ?>
    <div class="alert alert-<?php echo admin_h($messageType); ?>" role="alert"><?php echo admin_h($message); ?></div>
<?php endif; ?>

<section class="card shadow-sm p-4 mb-4">
    <h2 class="h4"><?php echo $category['id'] !== '' ? 'Edit Category' : 'Add Category'; ?></h2>
    <form method="post" action="categories.php">
        <input type="hidden" name="csrf_token" value="<?php echo admin_h($_SESSION['csrf_token']); ?>">
        <input type="hidden" name="action" value="<?php echo $category['id'] !== '' ? 'update' : 'create'; ?>">
        <input type="hidden" name="id" value="<?php echo admin_h($category['id']); ?>">
        <div class="mb-3">
            <label for="name" class="form-label">Category Name</label>
            <input type="text" id="name" name="name" class="form-control" maxlength="100"
                value="<?php echo admin_h($category['name']); ?>" required>
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea id="description" name="description" class="form-control" rows="3"
                maxlength="60000"><?php echo admin_h($category['description']); ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">
            <?php echo $category['id'] !== '' ? 'Save Changes' : 'Add Category'; ?>
        </button>
        <?php if ($category['id'] !== ''): ?>
            <a href="categories.php" class="btn btn-outline-secondary">Cancel</a>
        <?php endif; ?>
    </form>
</section>

<section class="card shadow-sm p-4">
    <h2 class="h4 mb-3">Categories</h2>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>Name</th><th>Description</th><th>Products</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($categories as $item): ?>
                    <tr>
                        <td><?php echo admin_h($item['name']); ?></td>
                        <td><?php echo admin_h($item['description']); ?></td>
                        <td><?php echo (int) $item['product_count']; ?></td>
                        <td class="text-nowrap">
                            <a href="categories.php?edit=<?php echo (int) $item['id']; ?>"
                                class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="post" action="categories.php" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?php echo admin_h($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_render_footer(); ?>
