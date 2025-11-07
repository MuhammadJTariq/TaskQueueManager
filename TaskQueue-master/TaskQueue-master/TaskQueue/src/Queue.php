<?php 

namespace App;

use PDO;
use Exception;


class Queue{
    private PDO $pdo;
    public function __construct(PDO $pdo){
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function push(string $jobType, array $payload){
        $stmt = $this->pdo->prepare('INSERT INTO jobs (job_type, payload, status, attempts, created_at) VALUES (:job_type, :payload, "pending", 0, NOW())');
        $stmt->execute(
            [
                ':job_type' => $jobType,
                ':payload' => json_encode($payload),
            ]
            );

        return (int)$this->pdo->lastInsertId();
    }

    public function fetchNextJobForProcessing() : ?array{
        try{
            $this->pdo->beginTransaction();
            $select = $this->pdo->prepare('SELECT * FROM jobs WHERE status = "pending" ORDER BY id ASC LIMIT 1 FOR UPDATE');
            $select->execute();
            $job = $select->fetch(PDO::FETCH_ASSOC);
            if(!$job){
                $this->pdo->commit();
                return null;
            }

            $update = $this->pdo->prepare('UPDATE jobs SET status = "processing", attempts = attempts + 1, updated_at = NOW() WHERE id = :id');
            $update->execute([
                ':id' => $job['id']
            ]);
            $this->pdo->commit();
            $stmt = $this->pdo->prepare('SELECT * FROM jobs WHERE id = :id');
            $stmt->execute(['id' => $job['id']]);
            $job = $stmt->fetch(PDO::FETCH_ASSOC);
            return $job ? : null;

        } catch (Exception $e){
            if($this->pdo->inTransaction()){
                $this->pdo->rollBack();

            }
            throw $e;

        }
    }

    public function markCompleted(int $id){
        $stmt = $this->pdo->prepare('UPDATE jobs SET status = "completed", updated_at = NOW() WHERE id = :id');
        $stmt->execute([':id' => $id]);

    }

    public function markFailed(int $id, string $reason = ''): void
        {
        $stmt = $this->pdo->prepare('UPDATE jobs SET status = "failed", updated_at = NOW(), payload = JSON_SET(payload, "$.__error", :reason) WHERE id = :id');
        $stmt->execute([':id' => $id, ':reason' => $reason]);
        }

    public function releaseToPending(int $id): void
        {
        $stmt = $this->pdo->prepare('UPDATE jobs SET status = "pending", updated_at = NOW() WHERE id = :id');
        $stmt->execute([':id' => $id]);
        }

}