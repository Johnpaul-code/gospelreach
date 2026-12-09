<?php
// Disposable CI browser fixture only. Never load into production.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (app()->environment() !== 'testing' || config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'gospelreach_test') throw new RuntimeException('Disposable CI database required.');
\Illuminate\Support\Facades\DB::table('communities')->insert(['category_id' => 1, 'name' => 'Browser Fixture Community', 'description' => 'Fictional browser test fixture', 'platform' => 'Web', 'public_url' => 'https://example.test/community', 'country' => 'Nigeria', 'location' => 'Ibadan', 'language' => 'English', 'verification_status' => 'unverified', 'listing_status' => 'available', 'created_at' => now(), 'updated_at' => now()]);
