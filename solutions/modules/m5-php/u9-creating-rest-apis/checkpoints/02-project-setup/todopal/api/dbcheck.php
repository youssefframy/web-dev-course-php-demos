<?php
require 'com/icemalta/todopal/model/DBConnect.php';

use com\icemalta\todopal\model\DBConnect;

$conn = DBConnect::getInstance()->getConnection();
$count = $conn->query('SELECT COUNT(*) FROM User')->fetchColumn();
echo "Connected. The User table has $count rows.\n";
