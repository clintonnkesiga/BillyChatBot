<?php

namespace App\Http\Controllers;

use App\Models\CommandLog;
use App\Models\RepositoryConnection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $hasRepositoryTable = Schema::hasTable('repository_connections');
        $hasCommandLogTable = Schema::hasTable('command_logs');

        return view('home', [
            'repositoryCount' => $hasRepositoryTable ? RepositoryConnection::query()->count() : 0,
            'commandCount' => $hasCommandLogTable ? CommandLog::query()->count() : 0,
            'recentCommands' => $hasCommandLogTable ? CommandLog::query()->latest()->limit(8)->get() : new Collection(),
            'commandReference' => config('billy.command_reference', []),
        ]);
    }
}
