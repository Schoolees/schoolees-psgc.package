<?php

namespace Schoolees\Psgc\Console\Commands;

use Illuminate\Console\Command;

class InstallPsgcCommand extends Command
{
    protected $signature = 'psgc:install
        {--force : Overwrite published package files}
        {--seed : Run PSGC seeder after migrating}';

    protected $description = 'Publish PSGC assets, migrate, and optionally seed';

    public function handle(): int
    {
        $force = (bool) $this->option('force');

        foreach (['psgc-config', 'psgc-resources', 'psgc-seeders'] as $tag) {
            if ($this->call('vendor:publish', ['--tag' => $tag, '--force' => $force]) !== self::SUCCESS) {
                return self::FAILURE;
            }
        }

        if ($this->call('migrate') !== self::SUCCESS) {
            return self::FAILURE;
        }

        if ($this->option('seed')) {
            $code = $this->call('db:seed', ['--class' => \Database\Seeders\PSGCSeeder::class]);
            if ($code !== self::SUCCESS) {
                return self::FAILURE;
            }
        }

        if (! $force) {
            $this->info('Existing published files were preserved. Use --force to overwrite them.');
        }

        $this->info('✅ PSGC installed successfully.');
        $this->info('📌 Endpoints available at: /' . config('psgc.api_prefix', 'psgc') . '/*');

        return self::SUCCESS;
    }
}
