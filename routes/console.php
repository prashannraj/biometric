<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('cpanel:prepare', function () {
    $this->info('Preparing BioTime Pro for shared cPanel deployment...');

    $this->call('storage:link');
    $this->line('> storage:link executed (public/storage -> storage/app/public).');

    $this->call('config:cache');
    $this->line('> config:cache executed.');

    $this->call('route:cache');
    $this->line('> route:cache executed.');

    $this->call('view:cache');
    $this->line('> view:cache executed.');

    $this->newLine();
    $this->info('cPanel deployment reminders:');
    $this->line('  1. Set the document root to the /public directory.');
    $this->line('  2. Import the MySQL database and update .env database credentials.');
    $this->line('  3. Ensure APP_ENV=production and APP_DEBUG=false.');
    $this->line('  4. Generate a new APP_KEY (php artisan key:generate) on cPanel.');
    $this->line('  5. Verify the storage:link symlink was created under public/storage.');
    $this->line('  6. Set storage/ and bootstrap/cache/ directories to be writable (0755/0777).');
    $this->line('  7. Point your cron to: * * * * * php /home/USER/public_html/artisan schedule:run >> /dev/null 2>&1');

    $this->newLine();
    $this->info('cPanel preparation complete.');
})->purpose('Prepare the application for shared cPanel deployment (link storage, cache config/routes/views, and print reminders).');
