<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class BackupDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:database';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backup the database to a local file and clean up old backups.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting database backup...');

        $filename = 'backup-' . Carbon::now()->format('Y-m-d-H-i-s') . '.sql';
        $backupPath = storage_path('app/backups');
        
        if (!file_exists($backupPath)) {
            mkdir($backupPath, 0755, true);
        }

        $filePath = $backupPath . '/' . $filename;

        // Database configuration
        $host = config('database.connections.mysql.host');
        $port = config('database.connections.mysql.port');
        $database = config('database.connections.mysql.database');
        $username = config('database.connections.mysql.username');
        $password = config('database.connections.mysql.password');

        // Construct the mysqldump command
        // Using absolute path to MariaDB dump to avoid version mismatch with system MySQL
        $dumpBinaryPath = 'C:\\wamp64\\bin\\mariadb\\mariadb11.5.2\\bin\\mariadb-dump.exe';
        
        $command = sprintf(
            '"%s" --user=%s --password=%s --host=%s --port=%s %s > %s',
            $dumpBinaryPath,
            escapeshellarg($username),
            escapeshellarg($password),
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($database),
            escapeshellarg($filePath)
        );

        // Mask password in output
        $maskedCommand = str_replace($password, '******', $command);
        $this->info("Executing: $maskedCommand");

        $returnVar = null;
        $output = null;
        exec($command, $output, $returnVar);

        if ($returnVar !== 0) {
            $this->error('Backup failed!');
            \Log::error('Database backup failed.', ['output' => $output]);
            return 1;
        }

        $this->info("Backup saved to: $filePath");

        // Cleanup old backups
        $this->cleanupOldBackups($backupPath);

        return 0;
    }

    protected function cleanupOldBackups($backupPath)
    {
        $this->info('Cleaning up old backups...');
        
        $files = glob($backupPath . '/*.sql');
        $now = Carbon::now();
        $deletedCount = 0;

        foreach ($files as $file) {
            if (is_file($file)) {
                $fileModifiedTime = Carbon::createFromTimestamp(filemtime($file));
                
                // Delete files older than 7 days
                if ($fileModifiedTime->diffInDays($now) > 7) {
                    unlink($file);
                    $this->info("Deleted old backup: " . basename($file));
                    $deletedCount++;
                }
            }
        }

        if ($deletedCount === 0) {
            $this->info('No old backups to delete.');
        } else {
            $this->info("Deleted $deletedCount old backup(s).");
        }
    }
}
