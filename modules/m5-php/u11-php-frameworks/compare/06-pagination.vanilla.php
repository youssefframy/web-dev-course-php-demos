<?php
// Plain PHP: count, work out the pages, keep the page number in range, then LIMIT/OFFSET.
$perPage = 3;
$total = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$stmt = $pdo->prepare('SELECT * FROM products ORDER BY created_at DESC, id DESC LIMIT :n OFFSET :o');
$stmt->bindValue(':n', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':o', ($page - 1) * $perPage, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
// ... and then a loop in the HTML that prints one link per page.
