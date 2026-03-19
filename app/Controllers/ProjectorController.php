<?php
// app/Controllers/ProjectorController.php

class ProjectorController extends BaseController {

    // NOTE: getCsrfToken() and verifyCsrf() are inherited from BaseController.
    // Do NOT add private or protected copies of them here.

    // ── Projector list ────────────────────────────────────────

    public function index() {
        Auth::check();
        $this->view('projectors/index', [
            'title'      => 'Projectors - OptiTrack Pro',
            'projectors' => Projector::all(),
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    // ── Add projector ─────────────────────────────────────────

    public function create() {
        Auth::checkRole(['Admin', 'Technician']);
        $this->view('projectors/add', [
            'title'      => 'Add Projector - OptiTrack Pro',
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function store() {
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

    // ── View projector ────────────────────────────────────────

    public function show($params) {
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
             ORDER BY recorded_at DESC LIMIT 60"
        );
        $stmt->execute([$id]);
        $history = array_reverse($stmt->fetchAll());

        // Never expose the password to the view layer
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

    public function edit($params) {
        Auth::checkRole(['Admin', 'Technician']);
        $id        = $params['id'] ?? null;
        $projector = Projector::find($id);

        if (!$projector) {
            $this->redirect('/projectors');
            return;
        }

        // Never pre-fill the password — user must re-enter to change it
        $projector['password'] = '';

        $this->view('projectors/edit', [
            'title'      => "Edit {$projector['name']} - OptiTrack Pro",
            'projector'  => $projector,
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function update($params) {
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
                'error'      => 'Failed to update: ' . $e->getMessage(),
                'csrf_token' => $this->getCsrfToken(),
            ]);
        }
    }

    // ── Delete projector ──────────────────────────────────────

    public function destroy($params) {
        Auth::checkRole(['Admin']);
        $this->verifyCsrf();

        $id = $params['id'] ?? null;
        if ($id) Projector::delete($id);
        $this->redirect('/projectors');
    }

    // ── PJLink control helper ─────────────────────────────────

    private function getProjectorForControl($id) {
        Auth::checkRole(['Admin', 'Technician']);
        $projector = Projector::find($id);
        if (!$projector) $this->json(['error' => 'Projector not found'], 404);
        if (empty($projector['ip_address'])) $this->json(['error' => 'No IP address configured'], 400);
        return $projector;
    }

    // ── Power on ──────────────────────────────────────────────

    public function powerOn($params) {
        $this->verifyCsrf();
        $id        = $params['id'] ?? 0;
        $projector = $this->getProjectorForControl($id);

        try {
            // FIX: Use ProjectorHandler — the class PJLink does not exist
            $handler = new ProjectorHandler(
                $projector['ip_address'],
                $projector['password'] ?? '',
                (int) ($_ENV['PJLINK_PORT']    ?? 4352),
                (int) ($_ENV['PJLINK_TIMEOUT'] ?? 2)
            );
            $result = $handler->setPower(true);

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

    public function powerOff($params) {
        $this->verifyCsrf();
        $id        = $params['id'] ?? 0;
        $projector = $this->getProjectorForControl($id);

        try {
            $handler = new ProjectorHandler(
                $projector['ip_address'],
                $projector['password'] ?? '',
                (int) ($_ENV['PJLINK_PORT']    ?? 4352),
                (int) ($_ENV['PJLINK_TIMEOUT'] ?? 2)
            );
            $result = $handler->setPower(false);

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

    public function switchInput($params) {
        $this->verifyCsrf();
        $id        = $params['id'] ?? 0;
        $projector = $this->getProjectorForControl($id);
        $inputCode = $_POST['input'] ?? '';

        // PJLink spec: first digit 1-5 (type), second digit 1-9 (number)
        if (!preg_match('/^[1-5][1-9]$/', $inputCode)) {
            $this->json(['error' => 'Invalid input code. Must be [1-5][1-9] per PJLink spec.'], 400);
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

    // ── Raw command (Admin only) ──────────────────────────────

    public function rawCommand($params) {
        Auth::checkRole(['Admin']);
        $this->verifyCsrf();

        $id        = $params['id'] ?? 0;
        $projector = $this->getProjectorForControl($id);
        $command   = trim($_POST['_raw'] ?? '');

        if (!$command) {
            $this->json(['error' => 'No command provided.'], 400);
            return;
        }

        if (!preg_match('/^%[12][A-Z]{4} [\x20-\x7E]+$/', $command)) {
            $this->json(['error' => 'Invalid PJLink command format.'], 400);
            return;
        }

        try {
            $handler = new ProjectorHandler($projector['ip_address'], $projector['password'] ?? '');
            $this->json($handler->sendCommand($command));
        } catch (Exception $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    // ── Poll live status ──────────────────────────────────────

    public function pollStatus($params) {
        Auth::checkRole(['Admin', 'Technician', 'Viewer']);
        $id        = $params['id'] ?? 0;
        $projector = Projector::find($id);

        if (!$projector) {
            $this->json(['error' => 'Projector not found'], 404);
            return;
        }

        try {
            $handler = new ProjectorHandler(
                $projector['ip_address'],
                $projector['password'] ?? '',
                (int) ($_ENV['PJLINK_PORT']    ?? 4352),
                (int) ($_ENV['PJLINK_TIMEOUT'] ?? 2)
            );

            $ps           = $handler->getPowerStatus();
            $lampHours    = $handler->getLampHours();
            // If we successfully connected and asked for errors, treat null as "no errors"
            $errState     = $handler->getErrors();
            if ($errState === null || $errState === '') $errState = '000000';

            $currentInput = $handler->getCurrentInput();
            $avMuteCode   = $handler->getAvMuteCode();
            $avMute       = ($avMuteCode !== null && $avMuteCode !== '30') ? 1 : 0;

            Projector::updateTelemetry($id, $ps, $lampHours, $errState, $currentInput, $avMute, $avMuteCode);

            $this->json([
                'status'        => $ps,
                'lamp_hours'    => $lampHours,
                'av_mute'       => $avMute,
                'av_mute_code'  => $avMuteCode,
                'current_input' => $currentInput,
                'summary'       => "Power: $ps | Lamp: {$lampHours}h | Mute: $avMute | Input: $currentInput",
            ]);
        } catch (Exception $e) {
            Projector::updateTelemetry(
                $id, 'offline',
                $projector['lamp_hours']    ?? 0,
                'TIMEOUT',
                $projector['current_input'] ?? null,
                (int) ($projector['av_mute']       ?? 0),
                $projector['av_mute_code']  ?? null
            );
            $this->json(['error' => 'Connection failed: ' . $e->getMessage()], 500);
        }
    }

    // ── Hardware info ─────────────────────────────────────────

    public function hardwareInfo($params) {
        Auth::checkRole(['Admin', 'Technician', 'Viewer']);
        $id        = $params['id'] ?? 0;
        $projector = Projector::find($id);

        if (!$projector) {
            $this->json(['error' => 'Projector not found'], 404);
            return;
        }

        try {
            $handler = new ProjectorHandler(
                $projector['ip_address'],
                $projector['password'] ?? '',
                (int) ($_ENV['PJLINK_PORT'] ?? 4352),
                4
            );
            $this->json(['status' => 'success', 'info' => $handler->getHardwareInfo()]);
        } catch (Exception $e) {
            $this->json(['error' => 'Hardware query failed: ' . $e->getMessage()], 500);
        }
    }
}