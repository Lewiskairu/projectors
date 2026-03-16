<?php
// app/Controllers/MaintenanceController.php

class MaintenanceController extends BaseController {

    public function index() {
        Auth::check();
        $db = Database::getConnection();
        $stmt = $db->query("
            SELECT m.*, p.name as projector_name, p.room, u.username as performed_by
            FROM maintenance_records m
            LEFT JOIN projectors p ON m.projector_id = p.id
            LEFT JOIN users u ON m.user_id = u.id
            ORDER BY m.performed_at DESC
        ");
        $records = $stmt->fetchAll();
        $this->view('maintenance/index', ['title' => 'Maintenance Records', 'records' => $records, 'user' => Auth::user()]);
    }

    public function create() {
        Auth::checkRole(['Admin', 'Technician']);
        $db = Database::getConnection();
        $projectors = $db->query("SELECT id, name, room FROM projectors ORDER BY name")->fetchAll();
        $this->view('maintenance/form', ['title' => 'Log Maintenance', 'projectors' => $projectors, 'user' => Auth::user(), 'record' => null]);
    }

    public function store() {
        Auth::checkRole(['Admin', 'Technician']);
        $data = [
            'projector_id'  => $_POST['projector_id'] ?? null,
            'type'          => $_POST['type'] ?? 'other',
            'description'   => trim($_POST['description'] ?? ''),
            'cost'          => $_POST['cost'] ?: null,
            'performed_at'  => $_POST['performed_at'] ?? date('Y-m-d H:i:s'),
            'next_due_at'   => $_POST['next_due_at'] ?: null,
            'user_id'       => $_SESSION['user_id']
        ];
        try {
            $db = Database::getConnection();
            $db->prepare("
                INSERT INTO maintenance_records (projector_id, user_id, type, description, cost, performed_at, next_due_at)
                VALUES (:projector_id, :user_id, :type, :description, :cost, :performed_at, :next_due_at)
            ")->execute($data);
            $this->redirect('/maintenance');
        } catch (Exception $e) {
            $projectors = Database::getConnection()->query("SELECT id, name, room FROM projectors ORDER BY name")->fetchAll();
            $this->view('maintenance/form', ['title' => 'Log Maintenance', 'projectors' => $projectors, 'user' => Auth::user(), 'record' => null, 'error' => $e->getMessage()]);
        }
    }

    public function edit($params) {
        Auth::checkRole(['Admin', 'Technician']);
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM maintenance_records WHERE id = ?");
        $stmt->execute([$params['id']]);
        $record = $stmt->fetch();
        if (!$record) $this->redirect('/maintenance');
        $projectors = $db->query("SELECT id, name, room FROM projectors ORDER BY name")->fetchAll();
        $this->view('maintenance/form', ['title' => 'Edit Record', 'projectors' => $projectors, 'user' => Auth::user(), 'record' => $record]);
    }

    public function update($params) {
        Auth::checkRole(['Admin', 'Technician']);
        $id = $params['id'];
        $db = Database::getConnection();
        $db->prepare("
            UPDATE maintenance_records SET type=?, description=?, cost=?, performed_at=?, next_due_at=? WHERE id=?
        ")->execute([$_POST['type'], $_POST['description'], $_POST['cost'] ?: null, $_POST['performed_at'], $_POST['next_due_at'] ?: null, $id]);
        $this->redirect('/maintenance');
    }

    public function destroy($params) {
        Auth::checkRole(['Admin']);
        $db = Database::getConnection();
        $db->prepare("DELETE FROM maintenance_records WHERE id = ?")->execute([$params['id']]);
        $this->redirect('/maintenance');
    }
}
