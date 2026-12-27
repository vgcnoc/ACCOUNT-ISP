<?php

namespace App\Console\Commands;

use App\Accounting\DemoSeeder;
use App\Accounting\Ledger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;

final class InstallNeraca extends Command
{
    protected $signature = 'neraca:install {--fresh-data : Lewati penyalinan basis data aplikasi PHP lama}';

    protected $description = 'Siapkan basis data perusahaan dan demo, termasuk data dari instalasi sebelumnya';

    public function handle(DemoSeeder $demoSeeder): int
    {
        foreach (['company', 'demo'] as $connection) {
            $target = config("database.connections.$connection.database");
            File::ensureDirectoryExists(dirname($target));
            if (!is_file($target)) {
                $legacy = base_path("private/data/$connection.sqlite");
                if (!$this->option('fresh-data') && is_file($legacy)) {
                    $original = new PDO('sqlite:'.$legacy, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
                    $original->prepare('VACUUM INTO ?')->execute([$target]);
                    $this->info("Basis data $connection lama disalin.");
                } elseif (!touch($target)) {
                    $this->error("Basis data $connection belum dapat dibuat.");
                    return self::FAILURE;
                }
            }
            if ($this->call('migrate', ['--database' => $connection, '--force' => true, '--no-interaction' => true]) !== self::SUCCESS) {
                return self::FAILURE;
            }
        }

        if (config('neraca.demo')) {
            $demo = new Ledger(DB::connection('demo'));
            $demoSeeder->seed($demo);
            $demoSeeder->seedFixedAssets($demo);
        }
        $this->info('Neraca ISP siap dijalankan.');
        return self::SUCCESS;
    }
}
