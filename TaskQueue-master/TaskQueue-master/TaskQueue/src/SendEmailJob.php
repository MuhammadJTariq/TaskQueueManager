<?php 

namespace App;


class SendEmailJob implements JobInterface{
    public function handle(array $payload){
        $to = $payload['to'] ?? 'unknown@example.com';
        $subject = $payload['subject'] ?? '(no-subject)';
        $body = $payload['body'] ?? '';

        echo "[Send Email Job] Sending email to : {$to}\n";
        echo "SUbject : {$subject}\n";
        echo "Body {$body}\n";



        // Simulate random failure to demonstrate retries (optional)
        // return rand(0, 10) > 1; // ~10% failure

        return true;
    }


}


?>
