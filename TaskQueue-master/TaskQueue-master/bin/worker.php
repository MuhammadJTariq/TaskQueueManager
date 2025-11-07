<?php 

require __DIR__ . '/../vendor/autoload.php';


use App\Queue;
use App\SendEmailJob;

$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'test';
$dbUser = 'root';
$dbPass = '';




$dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";
$pdo = new PDO($dsn, $dbUser, $dbPass);
$queue = new Queue($pdo);

// Simple map of job_type => class. For production you can use a container/autoload mapping.
$jobMap = [
'SendEmailJob' => SendEmailJob::class,
];

$maxAttempts = 3; // after this consider failed
$pollIntervalSeconds = 2;


echo "Worker started. Polling every {$pollIntervalSeconds}s...\n";


while(true){
    try{
        $job = $queue->fetchNextJobForProcessing();
        if(!$job){
            sleep($pollIntervalSeconds);
            continue;
        }

        $jobId = (int)$job['id'];
        $jobType = $job['job_type'];
        $payload = json_decode($job['payload'], true) ?? [];

        echo "Picked job {$jobId} ({$jobType})\n";

        if (!isset($jobMap[$jobType])) {
        $queue->markFailed($jobId, 'No handler for job type');
        echo "No handler registered for {$jobType}. Marked failed.\n";
        continue;
        }

        $className = $jobMap[$jobType];
        $jobInstance = new $className();

        $ok = false;
        try {
            $ok = $jobInstance->handle($payload);

        } catch (Exception $e){
            $ok = false;
            $errorMessage = $e->getMessage();

        }

        if($ok){
            $queue->markCompleted($jobId);
            echo "Job {$jobId} completed.\n";

        } else {
            $attempts = (int)$job['attempts'];
            if($attempts >= $maxAttempts){
                $reason = $errorMessage ?? 'Max Attempts failed';
                $queue->markFailed($jobId, $reason);
                echo "Job{$jobId}Failed permanently . Reason: {$reason}\n";

            } else {
                $queue->releaseToPending($jobId);
                echo "Job{$jobid} released back to pending for retry.\n";
            }
        }

    } catch (Throwable $t){
        echo "Worker Error : ". $t->getMessage() . "\n";
        sleep(2);

    }
}



?>
