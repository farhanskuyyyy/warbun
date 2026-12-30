<?php

use App\Services\TelegramOrderAlerts;
use App\Services\TelegramTemporaryFailure;
use App\Services\TelegramUpdates;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('warbun:telegram-webhook', function (TelegramOrderAlerts $telegram) {
    if (! $telegram->webhookConfigured()) {
        $this->error('Set webhook mode, a public HTTPS APP_URL, Telegram bot token, chat, webhook secret, and staff mapping first.');

        return 1;
    }
    try {
        $telegram->registerWebhook();
    } catch (RuntimeException $error) {
        $this->error($error->getMessage());

        return 1;
    }

    $this->info('Warbun Telegram webhook registered.');

    return 0;
})->purpose('Register the Telegram callback webhook for the Warbun order bot');

Artisan::command('warbun:telegram-poll {--once : Check for one update and exit}', function (TelegramOrderAlerts $telegram, TelegramUpdates $updates) {
    if (! $telegram->pollingConfigured()) {
        $this->error('Set polling mode, the Telegram bot token, chat, and staff mapping first.');

        return 1;
    }

    $key = 'warbun:telegram:'.strstr((string) config('telegram.bot_token'), ':', before_needle: true);
    $lock = Cache::lock($key.':poll', 60);
    do {
        $retryAfter = 0;
        if (! $lock->get()) {
            $this->error('A poller is already handling Telegram updates for this bot.');

            return 1;
        }

        try {
            $update = $telegram->nextUpdate((int) Cache::get($key.':offset', 0), $this->option('once') ? 0 : 15);
            if (! $update) {
                continue;
            }

            $answer = $updates->handle($update);
            Cache::put($key.':offset', $update['update_id'] + 1, now()->addDay());
            if ($answer) {
                try {
                    $telegram->answerCallback($answer);
                } catch (RuntimeException $error) {
                    $this->warn($error->getMessage());
                }
            }
        } catch (TelegramTemporaryFailure $error) {
            if ($this->option('once')) {
                $this->error($error->getMessage());

                return 1;
            }
            $retryAfter = $error->retryAfter;
            $this->warn($error->getMessage()." Retrying in {$retryAfter} seconds.");
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return 1;
        } finally {
            $lock->release();
        }
        if ($retryAfter) {
            sleep($retryAfter);
        }
    } while (! $this->option('once'));

    return 0;
})->purpose('Process Telegram order buttons without a public Warbun URL');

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
