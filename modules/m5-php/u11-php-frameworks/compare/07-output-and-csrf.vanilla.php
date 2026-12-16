<?php
// Plain PHP: escape every value by hand, and build and check the CSRF token by hand.
function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

$_SESSION['token'] ??= bin2hex(random_bytes(16));            // make a token
?>
<input type="hidden" name="_token" value="<?= e($_SESSION['token']) ?>">   <!-- put it in the form -->
<td><?= e($p['name']) ?></td>                                              <!-- escape every value -->
<?php
if (!hash_equals($_SESSION['token'], $_POST['_token'] ?? '')) {            // check it on every POST
    http_response_code(419);
    exit('Page Expired');
}
