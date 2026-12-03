<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Services\DatabaseArchiveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DatabaseBackupController extends Controller
{
    public function store(Request $r, DatabaseArchiveService $archives)
    {
        $r->validate(['current_password' => 'required|current_password']);
        $path = $archives->create();
        app(ActivityLogger::class)->record('database.backup_created', actor: $r->user(), description: 'Encrypted database backup generated.');

        return Storage::disk('local')->download($path, basename($path));
    }
}
