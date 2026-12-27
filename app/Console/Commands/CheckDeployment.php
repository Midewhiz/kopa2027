<?php

namespace App\Console\Commands;

use App\Models\Category;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CheckDeployment extends Command
{
    protected $signature = 'kopa:check {--production : Require production settings}';

    protected $description = 'Check runtime, database, private storage and launch configuration without exposing secrets';

    public function handle(): int
    {
        $checks = [
            'PHP 8.3 or newer' => version_compare(PHP_VERSION, '8.3', '>='),
            'PDO MySQL, GD and Fileinfo enabled' => extension_loaded('pdo_mysql') && extension_loaded('gd') && extension_loaded('fileinfo'),
            'Application key configured' => (bool) config('app.key'),
            'MySQL configured' => config('database.default') === 'mysql',
            'Database-backed sessions' => config('session.driver') === 'database',
            'Private configuration outside web root' => ! file_exists(public_path('.env')) && ! file_exists(public_path('composer.json')),
        ];
        try {
            DB::connection()->getPdo();
            $checks['Database connection available'] = true;
            $checks['Launch categories seeded'] = Category::count() >= 8;
        } catch (\Throwable) {
            $checks['Database connection available'] = false;
        }
        try {
            $key = 'health/'.bin2hex(random_bytes(8));
            $checks['Private storage writable'] = Storage::disk('local')->put($key, 'check');
            Storage::disk('local')->delete($key);
        } catch (\Throwable) {
            $checks['Private storage writable'] = false;
        }
        if ($this->option('production')) {
            $checks += [
                'Production environment' => app()->isProduction(), 'Debug disabled' => ! config('app.debug'),
                'HTTPS application URL' => str_starts_with((string) config('app.url'), 'https://'),
                'Secure session cookies' => (bool) config('session.secure'),
                'Encrypted sessions' => (bool) config('session.encrypt'),
                'Transactional email transport configured' => ! in_array(config('mail.default'), ['log', 'array']),
                'Sender address configured' => ! str_ends_with((string) config('mail.from.address'), '@example.com'),
            ];
        }
        foreach ($checks as $label => $passed) {
            $passed ? $this->info('PASS  '.$label) : $this->error('FAIL  '.$label);
        }
        if (! $this->option('production') && in_array(config('mail.default'), ['log', 'array'])) {
            $this->warn('Local emails stay in the private log; they are not delivered.');
        }
        $this->line('Also verify document root, real email delivery, backups, privacy/contact details and HTTPS in the hosting environment.');

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
