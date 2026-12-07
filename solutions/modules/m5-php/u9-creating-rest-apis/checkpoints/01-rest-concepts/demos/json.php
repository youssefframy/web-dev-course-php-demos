<?php
header('Content-Type: application/json; charset=UTF-8');

$todo = [
    'id' => 3,
    'title' => 'Buy milk',
    'notes' => 'Try the organic stuff'
];

echo json_encode($todo, JSON_PRETTY_PRINT);
