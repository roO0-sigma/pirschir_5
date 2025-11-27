<?php
$redisHost = $_ENV['REDIS_HOST'] ?? 'redis'; 
$redisPort = 6379;

ini_set('session.save_handler', 'redis');
ini_set('session.save_path', "tcp://$redisHost:$redisPort");

ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');
// ini_set('session.cookie_secure', 1); // Включить, если используется HTTPS

session_start();
?>