<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('warbun:setup {--skip-photos : Skip downloading demo product photos}', function () {
    if (! app()->environment('local')) {
        $this->error('Demo setup requires APP_ENV=local.');

        return 1;
    }

    $connection = DB::connection();
    if ($connection->getDriverName() === 'sqlite') {
        $database = $connection->getDatabaseName();
        if ($database === ':memory:') {
            $this->error('Use a file-backed SQLite database for demo setup.');

            return 1;
        }
        if (! is_file($database) && ! touch($database)) {
            $this->error('Could not create the SQLite database file.');

            return 1;
        }
    }

    $hasDemo = Schema::hasTable('store_settings')
        && DB::table('store_settings')->where('key', 'demo_dataset_v2')->value('value') === 'complete';
    if (! $hasDemo && ((Schema::hasTable('users') && DB::table('users')->exists())
        || (Schema::hasTable('products') && DB::table('products')->exists()))) {
        $this->error('This database already has users or products. Select a separate, empty database for demo setup.');

        return 1;
    }

    $link = public_path('storage');
    $target = realpath(storage_path('app/public'));
    if ($target === false) {
        $this->error('The public storage directory is missing.');

        return 1;
    }
    if (realpath($link) !== $target) {
        $this->call('storage:link', ['--force' => true]);
        if (realpath($link) !== $target) {
            $this->error('The public storage link could not be set up.');

            return 1;
        }
    }

    if (blank(config('app.key'))) {
        $this->call('key:generate');
        if (blank(config('app.key'))) {
            return 1;
        }
    }

    if ($this->call('migrate', ['--no-interaction' => true]) !== 0) {
        return 1;
    }

    config(['warbun.seed_demo_photos' => ! $this->option('skip-photos')]);

    return $this->call('db:seed');
})->purpose('Prepare a local Warbun demo database and public storage');
