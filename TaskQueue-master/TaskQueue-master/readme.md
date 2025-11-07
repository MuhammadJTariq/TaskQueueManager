/*
File: README.md
*/
# Task Queue System (MySQL) - SendEmailJob example


## Requirements
- PHP 7.4+ with PDO MySQL
- MySQL (you have `test` DB and `jobs` table already)
- XAMPP or other local server


## Setup
1. Place the project in your XAMPP `htdocs` folder (or any folder)
2. `composer init` (optional) and ensure autoloading. For simplicity, you can use the following minimal `composer.json`:


{
"autoload": {
"psr-4": {
"TaskQueue\\Src\\": "src/"
}
}
}


3. Run `composer dump-autoload` to generate the autoloader.
4. Run dispatch to push a job:


```
php dispatch.php user@example.com "Hello" "This is a test email."
```


5. Run the worker (in another terminal):


```
php worker.php
```


The worker will pick up pending jobs, simulate sending the email, and mark jobs completed.




// End of code document