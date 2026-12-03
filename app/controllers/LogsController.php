<?php
class LogsController extends Controller
{
    public function __construct()
    {
        $this->requireLogin();
        $this->authorize('logs.view');
    }

    public function index(): void
    {
        $limit = (int) ($_GET['limit'] ?? 20);
        if (!in_array($limit, [10, 20, 50, 100], true)) $limit = 20;

        $logs = new ActivityLog();
        $action = trim((string) ($_GET['action'] ?? ''));
        $from = (string) ($_GET['from'] ?? '');
        $to = (string) ($_GET['to'] ?? '');

        $this->view('logs/index', [
            'title'        => 'Audit Log',
            'logs'         => $logs->paginate($limit, (int) ($_GET['page'] ?? 1), $action, $from, $to),
            'actions'      => $logs->actions(),
            'action'       => $action,
            'from'         => $from,
            'to'           => $to,
            'currentLimit' => $limit,
        ]);
    }
}