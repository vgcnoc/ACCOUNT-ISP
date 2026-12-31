<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;

final class BackupNeraca extends Command
{
    protected $signature = 'neraca:backup';

    protected $description = 'Buat salinan konsisten data perusahaan dan periksa integritas SQLite';

    public function handle(): int
    {
        $db = DB::connection('company');
        $directory = dirname($db->getDatabaseName()).'/backups';
        File::ensureDirectoryExists($directory, 0700);
        $target = $directory.'/company-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sqlite';
        $db->getPdo()->prepare('VACUUM INTO ?')->execute([$target]);
        $copy = new PDO('sqlite:'.$target, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        if ($copy->query('PRAGMA integrity_check')->fetchColumn() !== 'ok'
            || $copy->query('PRAGMA foreign_key_check')->fetch() !== false
            || !$copy->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='journals'")->fetchColumn()) {
            $this->error('Salinan gagal verifikasi. Jangan gunakan berkas ini untuk pemulihan.');
            return self::FAILURE;
        }
        $this->info('Cadangan perusahaan terverifikasi di '.$target);
        return self::SUCCESS;
    }
}
