<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\ActivityLogModel;

/**
 * ActivityLogController — tampilkan log aktivitas (admin & kepala_lab).
 */
class ActivityLogController
{
    public function index(): void
    {
        Auth::require(['admin', 'kepala_lab']);

        $model   = new ActivityLogModel();
        $search  = trim($_GET['q'] ?? '');
        $action  = trim($_GET['action'] ?? '');
        $page    = max(1, (int)($_GET['hal'] ?? 1));
        $perPage = 25;
        $offset  = ($page - 1) * $perPage;

        $logs    = $model->findAll($perPage, $offset, $search, $action);
        $total   = $model->count($search, $action);
        $pages   = (int)ceil($total / $perPage);
        $actions = $model->distinctActions();

        View::render('logs/index', compact('logs', 'search', 'action', 'page', 'pages', 'total', 'actions'), 'Log Aktivitas');
    }
}
