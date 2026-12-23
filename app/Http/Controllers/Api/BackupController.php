<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Process\Process;

class BackupController extends Controller
{
    
    public function download(Request $request): BinaryFileResponse|JsonResponse
    {
        $user = $request->user();
        if (!$this->isAdmin($user)) {
            return response()->json([
                'status'  => false,
                'message' => 'អ្នកមិនមានសិទ្ធិទាញយក Backup ទេ (Admin តែប៉ុណ្ណោះ)។',
            ], 403);
        }

        $dbHost = config('database.connections.mysql.host', '127.0.0.1');
        $dbPort = (string) config('database.connections.mysql.port', '3306');
        $dbName = config('database.connections.mysql.database');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = (string) config('database.connections.mysql.password');

        if (!$dbName || !$dbUser) {
            return response()->json([
                'status'  => false,
                'message' => 'មិនអាចអានការកំណត់ Database ពី .env បានទេ។',
            ], 500);
        }

        $backupDir = storage_path('app/backups');
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $fileName = 'backup_' . $dbName . '_' . now()->format('Y-m-d_His') . '.sql';
        $filePath = $backupDir . DIRECTORY_SEPARATOR . $fileName;

        // កំណត់ទីតាំង mysqldump (លើ Windows/WAMP អាចកំណត់ក្នុង .env ជា MYSQLDUMP_PATH)
        // $mysqldumpBin = env('MYSQLDUMP_PATH', 'mysqldump');
        $mysqldumpBin = config('database.mysqldump_path', 'mysqldump');

        $command = [
            $mysqldumpBin,
            '--host=' . $dbHost,
            '--port=' . $dbPort,
            '--user=' . $dbUser,
            '--single-transaction',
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
        $process->setTimeout(120);
        $process->run();

        if (!$process->isSuccessful() || !file_exists($filePath) || filesize($filePath) === 0) {
            if (file_exists($filePath)) {
                @unlink($filePath);
            }

            return response()->json([
                'status'  => false,
                'message' => 'Backup បរាជ័យ៖ ' . trim($process->getErrorOutput() ?: 'សូមពិនិត្យថា mysqldump ត្រូវបានដំឡើង។'),
            ], 500);
        }

        return response()
            ->download($filePath, $fileName, [
                'Content-Type' => 'application/sql',
            ])
            ->deleteFileAfterSend(true);
    }

   
    public function restore(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$this->isAdmin($user)) {
            return response()->json([
                'status'  => false,
                'message' => 'អ្នកមិនមានសិទ្ធិ Restore ទិន្នន័យទេ (Admin តែប៉ុណ្ណោះ)។',
            ], 403);
        }

        $validated = $request->validate([
            'file'     => ['required', 'file', 'max:51200'], // max 50MB
            'password' => ['required', 'string'],
        ], [
            'file.required'     => 'សូមជ្រើសរើស file .sql ជាមុនសិន។',
            'file.max'          => 'ទំហំ file មិនត្រូវលើសពី 50MB ទេ។',
            'password.required' => 'សូមបញ្ចូលពាក្យសម្ងាត់ Admin ដើម្បីបញ្ជាក់។',
        ]);

        // ផ្ទៀងផ្ទាត់ពាក្យសម្ងាត់របស់ Admin
        if (!Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'ពាក្យសម្ងាត់មិនត្រឹមត្រូវទេ។',
            ], 422);
        }

        $uploadedFile = $request->file('file');
        $ext = strtolower($uploadedFile->getClientOriginalExtension());
        if ($ext !== 'sql') {
            return response()->json([
                'status'  => false,
                'message' => 'អនុញ្ញាតតែ file ប្រភេទ .sql ប៉ុណ្ណោះ។',
            ], 422);
        }

        $dbHost = config('database.connections.mysql.host', '127.0.0.1');
        $dbPort = (string) config('database.connections.mysql.port', '3306');
        $dbName = config('database.connections.mysql.database');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = (string) config('database.connections.mysql.password');

        // រក្សាទុក file ក្នុង storage/app/backups បណ្ដោះអាសន្ន
        $storedRelative = $uploadedFile->storeAs(
            'backups',
            'restore_' . now()->format('Y-m-d_His') . '.sql'
        );
        $fullPath = Storage::path($storedRelative);

        // កំណត់ទីតាំង mysql (លើ Windows/WAMP អាចកំណត់ក្នុង .env ជា MYSQL_BIN_PATH)
        // $mysqlBin = env('MYSQL_BIN_PATH', 'mysql');
        $mysqlBin = config('database.mysql_bin_path', 'mysql');

        $command = [
            $mysqlBin,
            '--host=' . $dbHost,
            '--port=' . $dbPort,
            '--user=' . $dbUser,
            $dbName,
        ];

        $env = array_merge(getenv() ?: [], $_ENV);
        if ($dbPass !== '') {
            $env['MYSQL_PWD'] = $dbPass;
        }

        try {
            $sqlContent = file_get_contents($fullPath);
            $process = new Process($command, null, $env);
            $process->setInput($sqlContent);
            $process->setTimeout(180);
            $process->run();

            if (!$process->isSuccessful()) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Restore បរាជ័យ៖ ' . trim($process->getErrorOutput() ?: 'File SQL មានបញ្ហា។'),
                ], 500);
            }

            return response()->json([
                'status'  => true,
                'message' => 'Restore ទិន្នន័យបានជោគជ័យ!',
            ]);
        } finally {
            // លុប file បណ្ដោះអាសន្នចោលជានិច្ច ទោះជោគជ័យ ឬបរាជ័យ
            if (file_exists($fullPath)) {
                @unlink($fullPath);
            }
        }
    }

    /**
     * ពិនិត្យថាអ្នកប្រើជា Admin ឬអត់ (កែតាមរចនាសម្ព័ន្ធ role ក្នុង Project របស់អ្នក)
     */
    private function isAdmin($user): bool
    {
        if (!$user) {
            return false;
        }

        // ពិនិត្យតាម role_id (បើ Super Admin មាន role_id ផ្សេងទៀត ឧ. 0 ឬ 3 សូមបន្ថែមក្នុង array នេះ)
        if (isset($user->role_id) && in_array((int) $user->role_id, [1], true)) {
            return true;
        }
        $roleName = '';
        if (isset($user->role)) {
            if (is_string($user->role)) {
                $roleName = $user->role;
            } elseif (is_object($user->role) && isset($user->role->name)) {
                $roleName = $user->role->name;
            }
        }

        $normalized = strtolower(trim($roleName));
        $allowedRoles = ['admin', 'super_admin', 'super admin', 'superadmin'];

        return in_array($normalized, $allowedRoles, true);
    }
}