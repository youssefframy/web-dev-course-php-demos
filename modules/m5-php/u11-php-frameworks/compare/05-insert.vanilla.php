<?php
// Plain PHP: write the SQL, bind each value in order, set the timestamps yourself.
$pdo->prepare('INSERT INTO products (code, name, quantity, price, description, created_at, updated_at)
               VALUES (?, ?, ?, ?, ?, NOW(), NOW())')
    ->execute([$old['code'], $old['name'], $old['quantity'], $old['price'], $old['description'] ?: null]);
$_SESSION['flash'] = 'New product is added successfully.';
header('Location: index.php');
exit;
