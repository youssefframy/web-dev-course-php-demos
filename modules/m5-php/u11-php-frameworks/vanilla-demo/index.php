<?php
// The same ProductDB page as the Laravel app, in plain PHP: list (3 per page),
// add with validation, delete. One file, so you can count what you had to write.
// It talks to the same `products` table, which Laravel's migration created.
session_start();

// --- 1. Database connection (Laravel: the DB_* lines in .env) -------------------
$host = getenv('DB_HOST') ?: '127.0.0.1';
$pdo = new PDO("mysql:host=$host;dbname=productDB;charset=utf8mb4", 'root', 'root', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

// --- 2. CSRF token (Laravel: @csrf and the built-in middleware) -----------------
$_SESSION['token'] ??= bin2hex(random_bytes(16));
function csrf_ok(): bool {
    return hash_equals($_SESSION['token'], $_POST['_token'] ?? '');
}

$errors = [];
$old = [];

// --- 3. Handle the two POST actions (Laravel: routes + controller methods) ------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        http_response_code(419);
        exit('Page Expired');
    }

    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([(int) $_POST['id']]);
        $_SESSION['flash'] = 'Product is deleted successfully.';
        header('Location: index.php');
        exit;
    }

    // Validation (Laravel: 'code' => 'required|string|max:50|unique:products,code' ...)
    $old = array_map('trim', array_intersect_key($_POST, array_flip(['code', 'name', 'quantity', 'price', 'description'])));
    $old += ['code' => '', 'name' => '', 'quantity' => '', 'price' => '', 'description' => ''];

    if ($old['code'] === '') {
        $errors['code'] = 'The code field is required.';
    } elseif (strlen($old['code']) > 50) {
        $errors['code'] = 'The code must not be greater than 50 characters.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE code = ?');
        $stmt->execute([$old['code']]);
        if ($stmt->fetchColumn() > 0) {
            $errors['code'] = 'The code has already been taken.';
        }
    }
    if ($old['name'] === '') {
        $errors['name'] = 'The name field is required.';
    } elseif (strlen($old['name']) > 250) {
        $errors['name'] = 'The name must not be greater than 250 characters.';
    }
    if (filter_var($old['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]) === false) {
        $errors['quantity'] = 'The quantity must be a whole number from 1 to 10000.';
    }
    if (!is_numeric($old['price']) || $old['price'] < 0 || $old['price'] > 999999.99) {
        $errors['price'] = 'The price must be a number from 0 to 999999.99.';
    }

    if (!$errors) {
        // Insert (Laravel: Product::create($request->validated()), which also sets created_at/updated_at)
        $pdo->prepare('INSERT INTO products (code, name, quantity, price, description, created_at, updated_at)
                       VALUES (?, ?, ?, ?, ?, NOW(), NOW())')
            ->execute([$old['code'], $old['name'], $old['quantity'], $old['price'], $old['description'] ?: null]);
        $_SESSION['flash'] = 'New product is added successfully.';
        header('Location: index.php');
        exit;
    }
}

// --- 4. Read the flash message once (Laravel: ->withSuccess() and Session::get) --
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// --- 5. Pagination by hand (Laravel: Product::latest()->paginate(3)) ------------
$perPage = 3;
$total = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$stmt = $pdo->prepare('SELECT * FROM products ORDER BY created_at DESC, id DESC LIMIT :n OFFSET :o');
$stmt->bindValue(':n', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':o', ($page - 1) * $perPage, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Escaping helper (Laravel: {{ $x }} does this for you)
function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ProductDB (plain PHP)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body data-bs-theme="dark">
<div class="container">
    <h3 class="mt-3">ProductDB <small class="text-secondary">plain PHP</small></h3>

    <?php if ($flash): ?>
        <div class="alert alert-success"><?= e($flash) ?></div>
    <?php endif; ?>

    <table class="table table-striped table-bordered mt-3">
        <thead><tr><th>S#</th><th>Code</th><th>Name</th><th>Quantity</th><th>Price</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($products as $i => $p): ?>
            <tr>
                <th><?= ($page - 1) * $perPage + $i + 1 ?></th>
                <td><?= e($p['code']) ?></td>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['quantity']) ?></td>
                <td><?= e($p['price']) ?></td>
                <td>
                    <form method="post" onsubmit="return confirm('Delete?');">
                        <input type="hidden" name="_token" value="<?= e($_SESSION['token']) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button class="btn btn-danger btn-sm">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$products): ?>
            <tr><td colspan="6" class="text-danger"><strong>No Product Found!</strong></td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <nav class="mb-4">
        <?php for ($n = 1; $n <= $pages; $n++): ?>
            <a class="btn btn-sm <?= $n === $page ? 'btn-primary' : 'btn-outline-secondary' ?>" href="?page=<?= $n ?>"><?= $n ?></a>
        <?php endfor; ?>
        <span class="text-secondary ms-2">Showing <?= $total ? ($page - 1) * $perPage + 1 : 0 ?> to <?= min($total, $page * $perPage) ?> of <?= $total ?> results</span>
    </nav>

    <div class="card mb-5">
        <div class="card-header">Add New Product</div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="_token" value="<?= e($_SESSION['token']) ?>">
                <?php foreach (['code' => 'Code', 'name' => 'Name', 'quantity' => 'Quantity', 'price' => 'Price'] as $field => $label): ?>
                    <div class="mb-3">
                        <label class="form-label"><?= $label ?></label>
                        <input name="<?= $field ?>" value="<?= e($old[$field] ?? '') ?>"
                               class="form-control <?= isset($errors[$field]) ? 'is-invalid' : '' ?>">
                        <?php if (isset($errors[$field])): ?>
                            <div class="invalid-feedback"><?= e($errors[$field]) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control"><?= e($old['description'] ?? '') ?></textarea>
                </div>
                <button class="btn btn-success">Add Product</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
