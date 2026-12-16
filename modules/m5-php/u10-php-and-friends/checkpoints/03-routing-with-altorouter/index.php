<?php
namespace com\icemalta\jobapp\api;

use AltoRouter;


$router = new AltoRouter();
$router->setBasePath($BASE_URI);

$router->map('GET', '/', 'AuthController#connectionTest', 'test');