<?php
// app/Controllers/ProjectorController.php

class ProjectorController extends BaseController {

    // ── CSRF helper (delegates to BaseController) ─────────────
    //
    // NOTE: getCsrfToken() and verifyCsrf() should live in BaseController
    // so all controllers share them. For now they're here to make the fix
    // self-contained — move them to BaseController when you refactor.

    private function getCsrfToken(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    private function verifyCsrf(): void {
        $submitted = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $submitted)) {
            http_response_code(403);
            die('Invalid or missing CSRF token.');
        }
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    // ── Projector list ────────────────────────────────────────

    public function index(): void {
        Auth::check();
        $projectors = Projector::all();
        $this->view('projectors/index', [
            'title'      => 'Projectors - OptiTrack Pro',
            'projectors' => $projectors,
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    // ── Add projector ─────────────────────────────────────────

    public function create(): void {
        Auth::checkRole(['Admin', 'Technician']);
        $this->view('projectors/add', [
            'title'      => 'Add Projector - OptiTrack Pro',
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function store(): void {
        Auth::checkRole(['Admin', 'Technician']);
        $this->verifyCsrf();

        $data = [
            'name'          => trim($_POST['name']          ?? ''),
            'room'          => trim($_POST['room']          ?? ''),
            'ip_address'    => trim($_POST['ip_address']    ?? ''),
            'mac_address'   => trim($_POST['mac_address']   ?? ''),
            'model'         => trim($_POST['model']         ?? ''),
            'password'      => $_POST['password']           ?? '',
            'lamp_life_max' => (int) ($_POST['lamp_life_max'] ?? 2000),
        ];

        // Validate IP address format
        if (!filter_var($data['ip_address'], FILTER_VALIDATE_IP)) {
            $this->view('projectors/add', [
                'title'      => 'Add Projector - OptiTrack Pro',
                'user'       => Auth::user(),
                'error'      => 'Invalid IP address format.',
                'csrf_token' => $this->getCsrfToken(),
            ]);
            return;
        }

        try {
            Projector::create($data);
            $this->redirect('/projectors');
        } catch (Exception $e) {
            $this->view('projectors/add', [
                'title'      => 'Add Projector - OptiTrack Pro',
                'user'       => Auth::user(),
                'error'      => 'Failed to add projector: ' . $e->getMessage(),
                'csrf_token' => $this->getCsrfToken(),
            ]);
        }
    }

    // ── View projector detail ─────────────────────────────────

    public function show(array $params): void {
        Auth::checkRole(['Admin', 'Technician', 'Viewer']);
        $id        = $params['id'] ?? null;
        $projector = Projector::find($id);

        if (!$projector) {
            $this->redirect('/projectors');
            return;
        }

        $db   = Database::getConnection();
        $stmt = $db->prepare(
            "SELECT recorded_at, power_status, lamp_hours
             FROM telemetry_history
             WHERE projector_id = ?
             ORDER BY recorded_at DESC
             LIMIT 60"
        );
        $stmt->execute([$id]);
        $history = array_reverse($stmt->fetchAll());

        // Remove password from the data passed to the view — never expose it in templates
        unset($projector['password']);

        $this->view('projectors/show', [
            'title'      => "{$projector['name']} Details - OptiTrack Pro",
            'projector'  => $projector,
            'history'    => $history,
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    // ── Edit projector ────────────────────────────────────────

    public function edit(array $params): void {
        Auth::checkRole(['Admin', 'Technician']);
        $id        = $params['id'] ?? null;
        $projector = Projector::find($id);

        if (!$projector) {
            $this->redirect('/projectors');
            return;
        }

        // Do not pre-fill the password field in the edit form — user must re-enter to change it
        $projector['password'] = '';

        $this->view('projectors/edit', [
            'title'      => "Edit {$projector['name']} - OptiTrack Pro",
            'projector'  => $projector,
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function update(array $params): void {
        Auth::checkRole(['Admin', 'Technician']);
        $this->verifyCsrf();

        $id   = $params['id'] ?? null;
        $data = [
            'name'          => trim($_POST['name']          ?? ''),
            'room'          => trim($_POST['room']          ?? ''),
            'ip_address'    => trim($_POST['ip_address']    ?? ''),
            'mac_address'   => trim($_POST['mac_address']   ?? ''),
            'model'         => trim($_POST['model']         ?? ''),
            'password'      => $_POST['password']           ?? '',
            'lamp_life_max' => (int) ($_POST['lamp_life_max'] ?? 2000),
        ];

        if (!filter_var($data['ip_address'], FILTER_VALIDATE_IP)) {
            $this->view('projectors/edit', [
                'title'      => 'Edit Projector - OptiTrack Pro',
                'projector'  => array_merge(Projector::find($id) ?? [], $data),
                'user'       => Auth::user(),
                'error'      => 'Invalid IP address format.',
                'csrf_token' => $this->getCsrfToken(),
            ]);
            return;
        }

        try {
            Projector::update($id, $data);
            $this->redirect('/projectors');
        } catch (Exception $e) {
            $this->view('projectors/edit', [
                'title'      => 'Edit Projector - OptiTrack Pro',
                'projector'  => Projector::find($id),
                'user'       => Auth::user(),
                'error'      => 'Failed to update projector: ' . $e->getMessage(),
                'csrf_token' => $this->getCsrfToken(),
            ]);
        }
    }

    // ── Delete projector ──────────────────────────────────────

    public function destroy(array $params): void {
        Auth::checkRole(['Admin']);
        $this->verifyCsrf();

        $id = $params['id'] ?? null;
        if ($id) {
            Projector::delete($id);
        }
        $this->redirect('/projectors');
    }

    // ── PJLink control (shared private helper) ────────────────

    private function getProjectorForControl(int|string $id): array {
        Auth::checkRole(['Admin', 'Technician']);
        $projector = Projector::find($id);
        if (!$projector) {
            $this->json(['error' => 'Projector not found'], 404);
        }
        if (empty($projector['ip_address'])) {
            $this->json(['error' => 'No IP address configured for this projector'], 400);
        }
        return $projector;
    }

    // ── Power on ──────────────────────────────────────────────

    public function powerOn(array $params): void {
        $this->verifyCsrf();
        $id        = $params['id'] ?? 0;
        $projector = $this->getProjectorForControl($id);

        try {
            // FIX: Use ProjectorHandler (not the non-existent PJLink class)
            $handler = new ProjectorHandler($projector['ip_address'], $projector['password'] ?? '');
            $result  = $handler->setPower(true);

            if ($result['status'] === 'success') {
                Projector::updateTelemetry($id, 'warming', $projector['lamp_hours'], $projector['error_state']);
                $this->json(['status' => 'Power-on command sent. Projector warming up.']);
            } else {
                $this->json(['error' => $result['message'] ?? 'Command failed'], 400);
            }
        } catch (Exception $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    // ── Power off ─────────────────────────────────────────────

    public function powerOff(array $params): void {
        $this->verifyCsrf();
        $id        = $params['id'] ?? 0;
        $projector = $this->getProjectorForControl($id);

        try {
            $handler = new ProjectorHandler($projector['ip_address'], $projector['password'] ?? '');
            $result  = $handler->setPower(false);

            if ($result['status'] === 'success') {
                Projector::updateTelemetry($id, 'cooling', $projector['lamp_hours'], $projector['error_state']);
                $this->json(['status' => 'Power-off command sent. Projector cooling down.']);
            } else {
                $this->json(['error' => $result['message'] ?? 'Command failed'], 400);
            }
        } catch (Exception $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    // ── Switch input ──────────────────────────────────────────

    public function switchInput(array $params): void {
        $this->verifyCsrf();
        $id         = $params['id'] ?? 0;
        $projector  = $this->getProjectorForControl($id);
        $inputCode  = $_POST['input'] ?? '';

        // FIX: Stricter PJLink input code validation.
        // First digit 1–5 = input type (RGB, Video, Digital, Storage, Network)
        // Second digit 1–9 = input number
        if (!preg_match('/^[1-5][1-9]$/', $inputCode)) {
            $this->json(['error' => 'Invalid input code. Must be [1-5][1-9] per PJLink spec (e.g. 31 for HDMI 1).'], 400);
            return;
        }

        try {
            $handler = new ProjectorHandler($projector['ip_address'], $projector['password'] ?? '');
            $result  = $handler->setInput($inputCode);

            if ($result['status'] === 'success') {
                $this->json(['status' => "Input switched to $inputCode."]);
            } else {
                $this->json(['error' => $result['message'] ?? 'Input switch failed'], 400);
            }
        } catch (Exception $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    // ── Raw PJLink command (Admin only) ───────────────────────

    public function rawCommand(array $params): void {
        // FIX: Restrict to Admin only — raw commands can send any PJLink instruction
        Auth::checkRole(['Admin']);
        $this->verifyCsrf();

        $id        = $params['id'] ?? 0;
        $projector = $this->getProjectorForControl($id);
        $command   = trim($_POST['_raw'] ?? '');

        if (!$command) {
            $this->json(['error' => 'No command provided.'], 400);
            return;
        }

        // FIX: Validate PJLink command format before sending.
        // Must start with %1 or %2, followed by a 4-letter command name, a space, and printable ASCII.
        if (!preg_match('/^%[12][A-Z]{4} [\x20-\x7E]+$/', $command)) {
            $this->json(['error' => 'Invalid PJLink command format. Expected: %1XXXX value'], 400);
            return;
        }

        try {
            $handler = new ProjectorHandler($projector['ip_address'], $projector['password'] ?? '');
            $result  = $handler->sendCommand($command);
            $this->json($result);
        } catch (Exception $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    // ── Poll live status ──────────────────────────────────────

    public function pollStatus(array $params): void {
        Auth::checkRole(['Admin', 'Technician', 'Viewer']);
        $id        = $params['id'] ?? 0;
        $projector = Projector::find($id);

        if (!$projector) {
            $this->json(['error' => 'Projector not found'], 404);
            return;
        }

        try {
            // FIX: Use ProjectorHandler's helper methods instead of duplicating
            // raw PJLink parsing logic here. The old code also mapped power state '0'
            // to 'offline' but ProjectorHandler maps it to 'off' — causing DB inconsistency.
            $handler = new ProjectorHandler(
                $projector['ip_address'],
                $projector['password'] ?? '',
                (int) ($_ENV['PJLINK_PORT']    ?? 4352),
                (int) ($_ENV['PJLINK_TIMEOUT'] ?? 2)
            );

            $ps           = $handler->getPowerStatus();
            $lampHours    = $handler->getLampHours();
            $errState     = $handler->getErrors() ?? ($projector['error_state'] ?? 'OK');
            $currentInput = $handler->getCurrentInput() ?? $projector['current_input'] ?? null;
            $avMute       = $handler->getAvMute();

            Projector::updateTelemetry($id, $ps, $lampHours, $errState, $currentInput, $avMute);

            $this->json([
                'status'       => $ps,
                'lamp_hours'   => $lampHours,
                'av_mute'      => $avMute,
                'current_input'=> $currentInput,
                'summary'      => "Power: $ps | Lamp: {$lampHours}h | Mute: $avMute | Input: $currentInput",
            ]);
        } catch (Exception $e) {
            // Device unreachable — mark offline
            Projector::updateTelemetry(
                $id, 'offline',
                $projector['lamp_hours']    ?? 0,
                'TIMEOUT',
                $projector['current_input'] ?? null,
                $projector['av_mute']       ?? 0
            );
            $this->json(['error' => 'Connection failed: ' . $e->getMessage()], 500);
        }
    }

    // ── Hardware info ─────────────────────────────────────────

    public function hardwareInfo(array $params): void {
        Auth::checkRole(['Admin', 'Technician', 'Viewer']);
        $id        = $params['id'] ?? 0;
        $projector = Projector::find($id);

        if (!$projector) {
            $this->json(['error' => 'Projector not found'], 404);
            return;
        }

        try {
            // FIX: Uses ProjectorHandler::getHardwareInfo() which opens one socket
            // for all 4 queries, replacing 4 separate TCP connections.
            $handler = new ProjectorHandler(
                $projector['ip_address'],
                $projector['password'] ?? '',
                (int) ($_ENV['PJLINK_PORT'] ?? 4352),
                4  // slightly longer timeout for info queries
            );

            $info = $handler->getHardwareInfo();
            $this->json(['status' => 'success', 'info' => $info]);
        } catch (Exception $e) {
            $this->json(['error' => 'Hardware query failed: ' . $e->getMessage()], 500);
        }
    }
}