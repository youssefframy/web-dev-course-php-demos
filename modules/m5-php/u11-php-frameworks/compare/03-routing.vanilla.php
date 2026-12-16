<?php
// Plain PHP: you decide what each request means, by hand, inside the page.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'delete') {
        // ... delete ...
    }
    // ... otherwise add ...
}
$page = (int) ($_GET['page'] ?? 1);
// ... otherwise show the list ...
