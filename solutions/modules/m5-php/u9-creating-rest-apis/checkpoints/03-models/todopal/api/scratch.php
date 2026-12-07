<?php
require 'com/icemalta/todopal/model/User.php';
require 'com/icemalta/todopal/model/AccessToken.php';
require 'com/icemalta/todopal/model/Todo.php';

use com\icemalta\todopal\model\{User, AccessToken, Todo};

$email = 'scratch' . time() . '@example.com';

$user = User::save(new User($email, 'password1'));
echo "Saved user: " . json_encode($user) . "\n";
echo 'Right password: ' . json_encode(User::authenticate(new User($email, 'password1'))) . "\n";
echo 'Wrong password: ' . json_encode(User::authenticate(new User($email, 'nope'))) . "\n";

$token = AccessToken::save(new AccessToken($user->getId()));
echo 'Token valid? ' . var_export(AccessToken::verify($token), true) . "\n";
echo 'Made-up token valid? ' . var_export(AccessToken::verify(new AccessToken($user->getId(), 'made-up')), true) . "\n";

$todo = Todo::save(new Todo($user->getId(), 'Buy milk', 'Organic'));
echo 'Saved todo: ' . json_encode($todo) . "\n";
$todo = Todo::save(new Todo($user->getId(), 'Buy oat milk', 'Barista', 0, true, $todo->getId()));
echo 'Updated todo: ' . json_encode($todo) . "\n";
echo 'Loaded: ' . json_encode(Todo::load(new Todo($user->getId()))) . "\n";
$other = new Todo($user->getId() + 1, 'Hacked', null, 0, false, $todo->getId());
echo 'Another user can update it? ' . var_export(Todo::save($other) !== null, true) . "\n";
echo 'Deleted todo: ' . var_export(Todo::delete($todo), true) . "\n";
echo 'Deleted user: ' . var_export(User::delete($user), true) . "\n";
