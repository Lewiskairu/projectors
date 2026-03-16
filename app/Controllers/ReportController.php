<?php
// app/Controllers/ReportController.php

class ReportController extends BaseController {

    public function index() {
        Auth::check();
        $db = Database::getConnection();
        $reports = $db->query("SELECT r.*, u.username FROM reports r LEFT JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC")->fetchAll();
        $this->view('reports/index', ['title' => 'Reports', 'reports' => $reports, 'user' => Auth::user()]);
    }

    public function generate() {
        Auth::check();
        $db = Database::getConnection();
        $projectors = $db->query("SELECT id, name, room FROM projectors ORDER BY name")->fetchAll();
        $this->view('reports/generate', ['title' => 'Generate Report', 'projectors' => $projectors, 'user' => Auth::user()]);
    }

    public function export() {
        Auth::check();
        $type   = $_GET['type'] ?? 'usage';
        $format = $_GET['format'] ?? 'csv';

        $db = Database::getConnection();
        $rows = [];
        $filename = 'optitrack_report_' . date('Ymd_His');

        if ($type === 'lamp') {
            $stmt = $db->query("SELECT name, room, lamp_hours, lamp_life_max, ROUND((lamp_hours/lamp_life_max)*100,1) as pct, last_scanned_at FROM projectors ORDER BY pct DESC");
            $rows = $stmt->fetchAll();
            $filename = 'lamp_forecast_' . date('Ymd');
            $headers = ['Name', 'Room', 'Lamp Hours', 'Max Hours', 'Usage %', 'Last Scanned'];
        } elseif ($type === 'downtime') {
            $stmt = $db->query("SELECT p.name, p.room, a.message, a.severity, a.created_at, a.resolved_at FROM alerts a LEFT JOIN projectors p ON a.projector_id=p.id WHERE a.type='offline' ORDER BY a.created_at DESC");
            $rows = $stmt->fetchAll();
            $filename = 'downtime_report_' . date('Ymd');
            $headers = ['Projector', 'Room', 'Alert Message', 'Severity', 'Started', 'Resolved'];
        } else {
            $stmt = $db->query("SELECT p.name, p.room, p.power_status, p.lamp_hours, p.last_scanned_at FROM projectors p ORDER BY p.room");
            $rows = $stmt->fetchAll();
            $headers = ['Name', 'Room', 'Status', 'Lamp Hours', 'Last Scanned'];
        }

        // All export is CSV (clean, usable without libraries)
        header('Content-Type: text/csv');
        header("Content-Disposition: attachment; filename=\"{$filename}.csv\"");
        $out = fopen('php://output', 'w');
        fputcsv($out, $headers);
        foreach ($rows as $row) fputcsv($out, array_values($row));
        fclose($out);
        exit;
    }
}
