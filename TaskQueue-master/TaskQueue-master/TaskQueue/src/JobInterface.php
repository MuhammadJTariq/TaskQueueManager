<?php 


namespace JobInterface;

interface JobInterface{
    

    public function handle(array $payload): bool;
}

?>