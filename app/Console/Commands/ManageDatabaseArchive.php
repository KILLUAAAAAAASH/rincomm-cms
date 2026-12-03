<?php

namespace App\Console\Commands;

use App\Services\DatabaseArchiveService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ManageDatabaseArchive extends Command
{
    protected $signature = 'database:archive {action : backup or restore} {--file= : Absolute encrypted backup path} {--confirm-restore : Confirm replacement of the current database}';

    protected $description = 'Create an encrypted database backup or restore a same-schema backup in maintenance mode';

    public function handle(DatabaseArchiveService $archives): int
    {
        if ($this->argument('action') === 'backup') {
            $this->info(Storage::disk('local')->path($archives->create()));

            return self::SUCCESS;
        }
        if ($this->argument('action') !== 'restore' || ! $this->option('confirm-restore') || ! $this->option('file')) {
            $this->error('Use restore --file=/absolute/backup.enc --confirm-restore while in maintenance mode.');

            return self::FAILURE;
        }
        $file = $this->option('file');
        if (! is_file($file) || filesize($file) > 100 * 1024 * 1024) {
            $this->error('Backup missing or exceeds 100 MB.');

            return self::FAILURE;
        }
        try {
            $before = $archives->restore(file_get_contents($file));
            $this->info('Database restored. Pre-restore backup: '.Storage::disk('local')->path($before));

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
