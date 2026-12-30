<?php

namespace App\Services;

use App\Models\BackupLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BackupService
{
    public function createBackup(?string $notes = null): BackupLog
    {
        $filename = 'backup_' . config('database.default') . '_' . now()->format('Ymd_His') . '.sql';
        $relativePath = 'backups/' . $filename;

        try {
            Storage::disk('local')->makeDirectory('backups');
            $sql = $this->generateSqlDump();
            Storage::disk('local')->put($relativePath, $sql);
            $size = Storage::disk('local')->size($relativePath);

            $log = BackupLog::create([
                'filename' => $filename,
                'disk' => 'local',
                'file_size' => $size,
                'status' => 'completed',
                'created_by' => Auth::id(),
                'notes' => $notes ?: 'Manual/scheduled database backup saved to private storage.',
                'created_at' => now(),
            ]);

            AuditService::log('backup', 'backups', "Created database backup {$filename} (" . number_format($size / 1024, 1) . ' KB)', $log);

            return $log;
        } catch (\Throwable $e) {
            return BackupLog::create([
                'filename' => $filename,
                'disk' => 'local',
                'file_size' => 0,
                'status' => 'failed',
                'created_by' => Auth::id(),
                'notes' => 'Backup failed: ' . $e->getMessage(),
                'created_at' => now(),
            ]);
        }
    }

    protected function generateSqlDump(): string
    {
        $pdo = DB::connection()->getPdo();
        $driver = DB::connection()->getDriverName();
        $lines = [
            '-- CeylonDrive Car Rental Management System Database Backup',
            '-- Generated at: ' . now()->toDateTimeString() . ' (' . config('app.timezone') . ')',
            '-- Driver: ' . $driver,
            '',
        ];

        if ($driver === 'sqlite') {
            $tables = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            $tableNames = array_map(fn ($t) => $t->name, $tables);
        } else {
            $lines[] = 'SET FOREIGN_KEY_CHECKS=0;';
            $lines[] = '';
            $dbName = DB::connection()->getDatabaseName();
            $rows = DB::select('SHOW TABLES');
            $key = 'Tables_in_' . $dbName;
            $tableNames = array_map(fn ($r) => $r->$key ?? array_values((array) $r)[0], $rows);
        }

        foreach ($tableNames as $table) {
            $lines[] = "-- Table: {$table}";
            if ($driver !== 'sqlite') {
                $create = DB::selectOne("SHOW CREATE TABLE `{$table}`");
                $createArr = (array) $create;
                $createSql = $createArr['Create Table'] ?? '';
                if ($createSql) {
                    $lines[] = "DROP TABLE IF EXISTS `{$table}`;";
                    $lines[] = $createSql . ';';
                }
            }

            $rows = DB::table($table)->get();
            foreach ($rows as $row) {
                $arr = (array) $row;
                $cols = implode(', ', array_map(fn ($c) => "`{$c}`", array_keys($arr)));
                $vals = implode(', ', array_map(function ($v) use ($pdo) {
                    if ($v === null) {
                        return 'NULL';
                    }
                    return $pdo->quote((string) $v);
                }, array_values($arr)));
                $lines[] = "INSERT INTO `{$table}` ({$cols}) VALUES ({$vals});";
            }
            $lines[] = '';
        }

        if ($driver !== 'sqlite') {
            $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';
        }

        return implode("\n", $lines) . "\n";
    }
}
