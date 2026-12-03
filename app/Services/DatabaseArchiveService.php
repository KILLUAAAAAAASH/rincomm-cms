<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseArchiveService
{
    private function tables(): array
    {
        $tables = array_column(Schema::getTables(), 'name');
        sort($tables);

        return array_values(array_diff($tables, ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens']));
    }

    private function signature(array $tables): string
    {
        $schema = [];
        foreach ($tables as $table) {
            $schema[$table] = Schema::getColumnListing($table);
            sort($schema[$table]);
        }

        return hash('sha256', json_encode($schema, JSON_THROW_ON_ERROR));
    }

    public function create(): string
    {
        $tables = $this->tables();
        $data = DB::transaction(function () use ($tables) {
            $rows = [];
            foreach ($tables as $table) {
                $rows[$table] = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
            }

            return $rows;
        });
        $payload = ['format' => 1, 'created_at' => now()->toIso8601String(), 'driver' => DB::getDriverName(), 'signature' => $this->signature($tables), 'tables' => $data];
        $path = 'backups/rincomm-'.now()->format('Ymd-His').'-'.Str::uuid().'.enc';
        Storage::disk('local')->put($path, Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR)));

        return $path;
    }

    public function inspect(string $bytes): array
    {
        $payload = json_decode(Crypt::decryptString($bytes), true, 512, JSON_THROW_ON_ERROR);
        $tables = $this->tables();
        if (($payload['format'] ?? null) !== 1 || ($payload['driver'] ?? null) !== DB::getDriverName() || ! hash_equals($this->signature($tables), (string) ($payload['signature'] ?? '')) || array_keys($payload['tables'] ?? []) !== $tables) {
            throw new RuntimeException('Backup format, database driver or schema does not match this installation.');
        }
        foreach ($tables as $table) {
            $columns = Schema::getColumnListing($table);
            if (! is_array($payload['tables'][$table])) {
                throw new RuntimeException('Invalid backup table.');
            }
            foreach ($payload['tables'][$table] as $row) {
                if (! is_array($row) || array_diff(array_keys($row), $columns) || count($row) !== count($columns)) {
                    throw new RuntimeException('Invalid backup row.');
                }
            }
        }

        return $payload;
    }

    public function restore(string $bytes): string
    {
        if (! app()->isDownForMaintenance() && ! app()->runningUnitTests()) {
            throw new RuntimeException('Enter maintenance mode and pause queue workers before restoring.');
        }
        $data = $this->inspect($bytes);
        $before = $this->create();
        // Validate the complete foreign-key graph before disabling checks for cyclic references.
        foreach (array_keys($data['tables']) as $table) {
            foreach (Schema::getForeignKeys($table) as $fk) {
                if (count($fk['columns']) !== 1 || count($fk['foreign_columns']) !== 1) {
                    throw new RuntimeException('Composite foreign keys require a native database restore.');
                }
                $column = $fk['columns'][0];
                $foreign = $fk['foreign_columns'][0];
                $target = $fk['foreign_table'];
                if (! isset($data['tables'][$target])) {
                    continue;
                }
                $keys = [];
                foreach ($data['tables'][$target] as $row) {
                    $keys[(string) $row[$foreign]] = true;
                }
                foreach ($data['tables'][$table] as $row) {
                    if ($row[$column] !== null && ! isset($keys[(string) $row[$column]])) {
                        throw new RuntimeException('Backup has an invalid foreign-key reference.');
                    }
                }
            }
        }
        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($data) {
                if (DB::getDriverName() === 'sqlite') {
                    DB::statement('PRAGMA defer_foreign_keys = ON');
                }
                foreach (array_keys($data['tables']) as $table) {
                    DB::table($table)->delete();
                }
                foreach ($data['tables'] as $table => $rows) {
                    foreach (array_chunk($rows, 50) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
                foreach (['sessions', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'] as $table) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->delete();
                    }
                }
                if (DB::getDriverName() === 'sqlite' && DB::select('PRAGMA foreign_key_check')) {
                    throw new RuntimeException('Restored database failed its foreign-key integrity check.');
                }
                DB::table('users')->update(['remember_token' => null]);
                DB::table('message_deliveries')->whereIn('status', ['queued', 'processing'])->update(['status' => 'suppressed', 'error_code' => 'restored_backup_requires_review']);
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        return $before;
    }
}
