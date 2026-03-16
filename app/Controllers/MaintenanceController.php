<?php
// app/Controllers/MaintenanceController.php
// NOTE: Requires the `maintenance_records` table — see schema.sql additions

class MaintenanceController extends BaseController {

    public function index(): void {
        Auth::check();
        $db   = Database::getConnection();
        $stmt = $db->query(
            "SELECT m.*, p.name as projector_name, p.room, u.username as performed_by
             FROM maintenance_records m
             LEFT JOIN projectors p ON m.projector_id = p.id
             LEFT JOIN users u ON m.user_id = u.id
             ORDER BY m.performed_at DESC"
        );
        $this->view('maintenance/index', [
            'title'      => 'Maintenance Records',
            'records'    => $stmt->fetchAll(),
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function create(): void {
        Auth::checkRole(['Admin', 'Technician']);
        $projectors = Database::getConnection()
            ->query("SELECT id, name, room FROM projectors ORDER BY name")
            ->fetchAll();

        $this->view('maintenance/form', [
            'title'      => 'Log Maintenance',
            'projectors' => $projectors,
            'user'       => Auth::user(),
            'record'     => null,
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function store(): void {
        Auth::checkRole(['Admin', 'Technician']);
        $this->verifyCsrf();

        $validTypes  = ['bulb_replacement', 'filter_clean', 'repair', 'inspection', 'other'];
        $type        = in_array($_POST['type'] ?? '', $validTypes, true) ? $_POST['type'] : 'other';
        $description = trim($_POST['description'] ?? '');

        if (empty($description)) {
            $projectors = Database::getConnection()
                ->query("SELECT id, name, room FROM projectors ORDER BY name")->fetchAll();
            $this->view('maintenance/form', [
                'title'      => 'Log Maintenance',
                'projectors' => $projectors,
                'user'       => Auth::user(),
                'record'     => null,
                'error'      => 'Description is required.',
                'csrf_token' => $this->getCsrfToken(),
            ]);
            return;
        }

        $data = [
            'projector_id' => (int) ($_POST['projector_id'] ?? 0),
            'user_id'      => $_SESSION['user_id'],
            'type'         => $type,
            'description'  => $description,
            'cost'         => is_numeric($_POST['cost'] ?? '') ? (float) $_POST['cost'] : null,
            'performed_at' => $_POST['performed_at'] ?? date('Y-m-d H:i:s'),
            'next_due_at'  => !empty($_POST['next_due_at']) ? $_POST['next_due_at'] : null,
        ];

        try {
            $db = Database::getConnection();
            $db->prepare(
                "INSERT INTO maintenance_records
                    (projector_id, user_id, type, description, cost, performed_at, next_due_at)
                 VALUES
                    (:projector_id, :user_id, :type, :description, :cost, :performed_at, :next_due_at)"
            )->execute($data);
            $this->redirect('/maintenance');
        } catch (Exception $e) {
            $projectors = Database::getConnection()
                ->query("SELECT id, name, room FROM projectors ORDER BY name")->fetchAll();
            $this->view('maintenance/form', [
                'title'      => 'Log Maintenance',
                'projectors' => $projectors,
                'user'       => Auth::user(),
                'record'     => null,
                'error'      => 'Failed to save record: ' . $e->getMessage(),
                'csrf_token' => $this->getCsrfToken(),
            ]);
        }
    }

    public function edit(array $params): void {
        Auth::checkRole(['Admin', 'Technician']);
        $db   = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM maintenance_records WHERE id = ?");
        $stmt->execute([$params['id']]);
        $record = $stmt->fetch();

        if (!$record) {
            $this->redirect('/maintenance');
            return;
        }

        $projectors = $db->query("SELECT id, name, room FROM projectors ORDER BY name")->fetchAll();
        $this->view('maintenance/form', [
            'title'      => 'Edit Maintenance Record',
            'projectors' => $projectors,
            'user'       => Auth::user(),
            'record'     => $record,
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function update(array $params): void {
        Auth::checkRole(['Admin', 'Technician']);
        $this->verifyCsrf();

        $id          = (int) $params['id'];
        $validTypes  = ['bulb_replacement', 'filter_clean', 'repair', 'inspection', 'other'];
        $type        = in_array($_POST['type'] ?? '', $validTypes, true) ? $_POST['type'] : 'other';
        $description = trim($_POST['description'] ?? '');
        $cost        = is_numeric($_POST['cost'] ?? '') ? (float) $_POST['cost'] : null;
        $performedAt = $_POST['performed_at'] ?? date('Y-m-d H:i:s');
        $nextDueAt   = !empty($_POST['next_due_at']) ? $_POST['next_due_at'] : null;

        $db = Database::getConnection();
        $db->prepare(
            "UPDATE maintenance_records
             SET type = ?, description = ?, cost = ?, performed_at = ?, next_due_at = ?
             WHERE id = ?"
        )->execute([$type, $description, $cost, $performedAt, $nextDueAt, $id]);

        $this->redirect('/maintenance');
    }

    public function destroy(array $params): void {
        Auth::checkRole(['Admin']);
        $this->verifyCsrf();

        $db = Database::getConnection();
        $db->prepare("DELETE FROM maintenance_records WHERE id = ?")->execute([$params['id']]);
        $this->redirect('/maintenance');
    }
}