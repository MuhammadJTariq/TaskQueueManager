<?php 
require __DIR__ . '/../vendor/autoload.php';

use App\Queue;

$db_host = '127.0.0.1';
$dbPort = '3306';
$dbName = 'test';
$dbUser = 'root';
$dbPass = '';


$dsn = "mysql:host={$db_host};port={$dbPort};dbname={$dbName};charset=utf8mb4";
$pdo = new PDO($dsn, $dbUser, $dbPass);
$queue = new Queue($pdo);

$to = $argv[1] ?? 'user@example.com';
$subject = $argv[2] ?? 'Welcome From TaskQueue';
$body = $argv[3] ?? 'Hello - This is a test Email Job';

$payload = [
    'to' => $to,
    'subject' => $subject,
    'body' => $body
];

$jobId = $queue->push('SendEmailJob', $payload);

echo "Pushed Job Id : {$jobId}\n";







?>