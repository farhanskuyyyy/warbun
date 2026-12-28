<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class DemoProductImageSeeder extends Seeder
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Demo product images require APP_ENV=local or testing.');
        }

        $sources = json_decode(file_get_contents(__DIR__.'/data/product-images.json'), true, flags: JSON_THROW_ON_ERROR);
        $pending = Product::whereNull('image')->whereIn('sku', array_keys($sources))->pluck('sku', 'id');
        $disk = Storage::disk('public');
        $unavailable = [];

        foreach ($pending->chunk(8) as $batch) {
            $remote = $batch->reject(fn (string $sku) => isset($sources[$sku]['file']));
            $responses = $remote->isEmpty() ? [] : Http::pool(function (Pool $pool) use ($remote, $sources) {
                foreach ($remote as $sku) {
                    $pool->as($sku)->connectTimeout(4)->timeout(10)->retry(2, 250, throw: false)
                        ->withUserAgent('Warbun demo fixtures (https://github.com/farhanskuyyyy/warbun)')
                        ->withOptions(['allow_redirects' => ['protocols' => ['https']]])
                        ->get($sources[$sku]['source_image']);
                }
            }, concurrency: 6);

            foreach ($batch as $id => $sku) {
                $source = $sources[$sku];
                $photo = $this->photo($source, $responses[$sku] ?? null);
                $extension = $this->extension($photo);
                if ($extension === null) {
                    $unavailable[] = $sku;

                    continue;
                }

                $path = 'products/demo/'.strtolower($sku).'.'.$extension;
                if (isset($source['license']) && ! $disk->put($path.'.license.txt', implode("\n", [
                    $source['credit'], $source['source_page'], $source['license'],
                ])."\n")) {
                    $unavailable[] = $sku;

                    continue;
                }
                if (! $disk->put($path, $photo)) {
                    $unavailable[] = $sku;

                    continue;
                }

                Product::whereKey($id)->whereNull('image')->update(['image' => $path]);
            }
        }

        if ($unavailable) {
            $this->command?->warn('Demo images unavailable or unreadable: '.implode(', ', $unavailable).'. Run db:seed --class=DemoProductImageSeeder to retry.');
        }
    }

    private function photo(array $source, mixed $response): string
    {
        if (isset($source['file'])) {
            $file = __DIR__.'/data/photos/'.$source['file'];

            return is_readable($file) ? (file_get_contents($file) ?: '') : '';
        }

        return $response instanceof Response && $response->successful() ? $response->body() : '';
    }

    private function extension(string $content): ?string
    {
        if ($content === '' || strlen($content) > self::MAX_BYTES) {
            return null;
        }

        return match ((@getimagesizefromstring($content))['mime'] ?? null) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };
    }
}
