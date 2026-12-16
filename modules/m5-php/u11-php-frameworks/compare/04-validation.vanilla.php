<?php
// Plain PHP: check every field yourself, and write the message text yourself.
$errors = [];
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
