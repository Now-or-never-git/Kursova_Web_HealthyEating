<?php

$db = require __DIR__ . '/db.php';
// test database! Important not to run tests on production or development databases
$db['dsn'] = preg_replace('/dbname=[^;]+/', 'dbname=healthy_blog_test', $db['dsn']);

return $db;
