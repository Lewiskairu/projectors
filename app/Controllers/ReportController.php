<?php
// app/Controllers/ReportController.php

class ReportController extends BaseController {

    public function index(): void {
        Auth::check();
        $db = Database::getConnection();
        // NOTE: Requires the `reports` table — see schema.sql additions
        $reports = $db->query(
            "SELECT r.*, u.username
             FROM reports r
             LEFT JOIN users u ON r.user_id = u.id
             ORDER BY r.created_at DESC"
        )->fetchAll();

        $this->view('reports/index', [
            'title'      => 'Reports',
            'reports'    => $reports,
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function generate(): void {
        Auth::check();
        $db         = Database::getConnection();
        $projectors = $db->query("SELECT id, name, room FROM projectors ORDER BY name")->fetchAll();

        $this->view('reports/generate', [
            'title'      => 'Generate Report',
            'projectors' => $projectors,
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    // FIX: Added missing store() — the POST handler for the generate report form.
    // Previously GET /reports/generate showed the form but POST had no route or method,
    // so submitting the form did nothing.
    public function store(): void {
        Auth::check();
        $this->verifyCsrf();

        $db    = Database::getConnection();
        $title = trim($_POST['title'] ?? ('Report ' . date('Y-m-d H:i')));
        $type  = in_array($_POST['type'] ?? '', ['usage', 'lamp', 'downtime'], true)
                    ? $_POST['type']
                    : 'usage';

        // Store parameters as JSON so the report can be reproduced later
        $params = json_encode([
            'projector_ids' => $_POST['projector_ids'] ?? [],
            'date_from'     => $_POST['date_from']     ?? null,
            'date_to'       => $_POST['date_to']       ?? null,
        ]);

        try {
            $db->prepare(
                "INSERT INTO reports (user_id, title, type, parameters)
                 VALUES (?, ?, ?, ?)"
            )->execute([$_SESSION['user_id'], $title, $type, $params]);

            $this->redirect('/reports');
        } catch (Exception $e) {
            $projectors = $db->query("SELECT id, name, room FROM projectors ORDER BY name")->fetchAll();
            $this->view('reports/generate', [
                'title'      => 'Generate Report',
                'projectors' => $projectors,
                'user'       => Auth::user(),
                'error'      => 'Failed to save report: ' . $e->getMessage(),
                'csrf_token' => $this->getCsrfToken(),
            ]);
        }
    }

    public function export(): void {
        Auth::check();

        $type     = $_GET['type']   ?? 'usage';
        $db       = Database::getConnection();
        $rows     = [];
        $headers  = [];
        $filename = 'optitrack_report_' . date('Ymd_His');

        if ($type === 'lamp') {
            $stmt = $db->query(
                "SELECT name, room, lamp_hours, lamp_life_max,
                        ROUND((lamp_hours / NULLIF(lamp_life_max,0)) * 100, 1) as pct,
                        last_scanned_at
                 FROM projectors ORDER BY pct DESC"
            );
            $rows     = $stmt->fetchAll();
            $filename = 'lamp_forecast_' . date('Ymd');
            $headers  = ['Name', 'Room', 'Lamp Hours', 'Max Hours', 'Usage %', 'Last Scanned'];

        } elseif ($type === 'downtime') {
            $stmt = $db->query(
                "SELECT p.name, p.room, a.message, a.severity, a.created_at, a.resolved_at
                 FROM alerts a
                 LEFT JOIN projectors p ON a.projector_id = p.id
                 WHERE a.type = 'offline'
                 ORDER BY a.created_at DESC"
            );
            $rows     = $stmt->fetchAll();
            $filename = 'downtime_report_' . date('Ymd');
            $headers  = ['Projector', 'Room', 'Alert Message', 'Severity', 'Started', 'Resolved'];

        } else {
            $stmt = $db->query(
                "SELECT name, room, power_status, lamp_hours, last_scanned_at
                 FROM projectors ORDER BY room"
            );
            $rows    = $stmt->fetchAll();
            $headers = ['Name', 'Room', 'Status', 'Lamp Hours', 'Last Scanned'];
        }

        header('Content-Type: text/csv');
        header("Content-Disposition: attachment; filename=\"{$filename}.csv\"");
        $out = fopen('php://output', 'w');
        fputcsv($out, $headers);
        foreach ($rows as $row) fputcsv($out, array_values($row));
        fclose($out);
        exit;
    }
}