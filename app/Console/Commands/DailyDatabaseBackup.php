<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;

class DailyDatabaseBackup extends Command
{
    protected $signature = 'db:backup-daily';
    protected $description = 'Backup MySQL database daily, send to Telegram, and clean old files';

    public function handle(): int
    {
        $dbHost = config('database.connections.mysql.host', '127.0.0.1');
        $dbPort = (string) config('database.connections.mysql.port', '3306');
        $dbName = config('database.connections.mysql.database');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = (string) config('database.connections.mysql.password');

        if (!$dbName || !$dbUser) {
            $this->error('Missing database configuration.');
            return self::FAILURE;
        }

        $backupDir = storage_path('app/backups/daily');
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $fileName = 'daily_' . $dbName . '_' . now()->format('Y-m-d_His') . '.sql';
        $filePath = $backupDir . DIRECTORY_SEPARATOR . $fileName;
        $mysqldumpBin = config('database.mysqldump_path', 'mysqldump');

        $command = [
            $mysqldumpBin,
            '--host=' . $dbHost,
            '--port=' . $dbPort,
            '--user=' . $dbUser,
            '--single-transaction',
            '--no-tablespaces',
            '--routines',
            '--triggers',
            '--result-file=' . $filePath,
            $dbName,
        ];

        $env = array_merge(getenv() ?: [], $_ENV);
        if ($dbPass !== '') {
            $env['MYSQL_PWD'] = $dbPass;
        }

        $process = new Process($command, null, $env);
        $process->setTimeout(180);
        $process->run();

        if (!$process->isSuccessful() || !file_exists($filePath) || filesize($filePath) === 0) {
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
            $this->error('Backup failed: ' . $process->getErrorOutput());
            return self::FAILURE;
        }

        $fileSizeMb = round(filesize($filePath) / (1024 * 1024), 2);
        $this->info("Backup created: {$fileName} ({$fileSizeMb} MB)");

        $this->sendToTelegram($filePath, $fileName, $dbName, $fileSizeMb);
        $keepDays = 7;
        foreach (glob($backupDir . DIRECTORY_SEPARATOR . '*.sql') ?: [] as $oldFile) {
            if (filemtime($oldFile) < now()->subDays($keepDays)->timestamp) {
                @unlink($oldFile);
            }
        }

        return self::SUCCESS;
    }

    private function sendToTelegram(string $filePath, string $fileName, string $dbName, float $fileSizeMb): void
    {
        $token = config('services.telegram_backup.token');
        $chatId = config('services.telegram_backup.chat_id');

        if (!$token || !$chatId) {
            $this->warn('Telegram backup token/chat_id not configured. Skipping Telegram upload.');
            return;
        }

        $appName = e(config('app.name', 'POS Inventory'));
        $envName = e(strtoupper(config('app.env', 'production')));
        $safeDb = e($dbName);
        $safeFile = e($fileName);
        $timestamp = now()->format('d M Y • H:i:s');
        $sizeText = number_format($fileSizeMb, 2) . ' MB';

        // Telegram Bot API អនុញ្ញាតផ្ញើ file អតិបរមា 50MB
        if ($fileSizeMb > 49) {
            $this->warn("File {$fileName} is {$sizeText} (exceeds Telegram 50MB limit). Skipping upload.");

            $warningText = implode("\n", [
                "⚠️ <b>BACKUP SIZE EXCEEDED</b>",
                "━━━━━━━━━━━━━━━━━━",
                "🏪 <b>System:</b> {$appName} (<code>{$envName}</code>)",
                "🗄 <b>Database:</b> <code>{$safeDb}</code>",
                "📄 <b>File:</b> <code>{$safeFile}</code>",
                "💾 <b>Size:</b> <code>{$sizeText}</code> <i>(Limit: 50 MB)</i>",
                "🕒 <b>Time:</b> {$timestamp}",
                "━━━━━━━━━━━━━━━━━━",
                "ℹ️ <i>File ធំជាង 50MB មិនអាចផ្ញើតាម Telegram បានទេ។ សូមទាញយកផ្ទាល់ពី Server។</i>",
            ]);

            Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id'    => $chatId,
                'text'       => $warningText,
                'parse_mode' => 'HTML',
            ]);
            return;
        }

        $caption = implode("\n", [
            "✅ <b>DAILY DATABASE BACKUP</b>",
            "━━━━━━━━━━━━━━━━━━",
            "🏪 <b>System:</b> {$appName} (<code>{$envName}</code>)",
            "🗄 <b>Database:</b> <code>{$safeDb}</code>",
            "📄 <b>File:</b> <code>{$safeFile}</code>",
            "💾 <b>Size:</b> <code>{$sizeText}</code>",
            "🕒 <b>Time:</b> {$timestamp}",
            "━━━━━━━━━━━━━━━━━━",
            "🛡 <i>Status: Completed &amp; Stored Safely</i>",
        ]);

        $handle = fopen($filePath, 'r');
        try {
            $response = Http::timeout(120)
                ->attach('document', $handle, $fileName)
                ->post("https://api.telegram.org/bot{$token}/sendDocument", [
                    'chat_id'    => $chatId,
                    'caption'    => $caption,
                    'parse_mode' => 'HTML',
                ]);

            if ($response->successful()) {
                $this->info('Backup sent to Telegram successfully.');
            } else {
                $this->error('Telegram upload failed: ' . $response->body());
            }
        } catch (\Throwable $e) {
            $this->error('Telegram error: ' . $e->getMessage());
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }
    }
}