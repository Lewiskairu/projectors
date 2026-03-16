<?php

// app/Controllers/ProjectorController.php

class ProjectorController extends BaseController {

    public function index() {
        Auth::check();
        $projectors = Projector::all();
        $this->view('projectors/index', [
            'title' => 'Projectors - OptiTrack Pro',
            'projectors' => $projectors,
            'user' => Auth::user()
        ]);
    }

    public function create() {
        Auth::checkRole(['Admin', 'Technician']);
        $this->view('projectors/add', [
            'title' => 'Add Projector - OptiTrack Pro',
            'user' => Auth::user()
        ]);
    }

    public function store() {
        Auth::checkRole(['Admin', 'Technician']);
        
        $data = [
            'name' => $_POST['name'] ?? '',
            'room' => $_POST['room'] ?? '',
            'ip_address' => $_POST['ip_address'] ?? '',
            'mac_address' => $_POST['mac_address'] ?? '',
            'model' => $_POST['model'] ?? '',
            'password' => $_POST['password'] ?? '',
            'lamp_life_max' => $_POST['lamp_life_max'] ?? 2000
        ];

        try {
            Projector::create($data);
            $this->redirect('/projectors');
        } catch (Exception $e) {
             $this->view('projectors/add', [
                'title' => 'Add Projector - OptiTrack Pro',
                'user' => Auth::user(),
                'error' => "Failed to add projector: " . $e->getMessage()
            ]);
        }
    }

    public function show($params) {
        Auth::checkRole(['Admin', 'Technician', 'Viewer']);
        $id = $params['id'] ?? null;
        $projector = Projector::find($id);

        if (!$projector) {
            $this->redirect('/projectors');
        }
        
        // Fetch last 60 telemetry points for graph
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT recorded_at, power_status, lamp_hours FROM telemetry_history WHERE projector_id = ? ORDER BY recorded_at DESC LIMIT 60");
        $stmt->execute([$id]);
        $history = array_reverse($stmt->fetchAll());

        $this->view('projectors/show', [
            'title' => "{$projector['name']} Details - OptiTrack Pro",
            'projector' => $projector,
            'history' => $history,
            'user' => Auth::user()
        ]);
    }

    public function edit($params) {
        Auth::checkRole(['Admin', 'Technician']);
        $id = $params['id'] ?? null;
        $projector = Projector::find($id);

        if (!$projector) {
            $this->redirect('/projectors');
        }

        $this->view('projectors/edit', [
            'title' => "Edit {$projector['name']} - OptiTrack Pro",
            'projector' => $projector,
            'user' => Auth::user()
        ]);
    }

    public function update($params) {
        Auth::checkRole(['Admin', 'Technician']);
        $id = $params['id'] ?? null;
        
        $data = [
            'name' => $_POST['name'] ?? '',
            'room' => $_POST['room'] ?? '',
            'ip_address' => $_POST['ip_address'] ?? '',
            'mac_address' => $_POST['mac_address'] ?? '',
            'model' => $_POST['model'] ?? '',
            'password' => $_POST['password'] ?? '',
            'lamp_life_max' => $_POST['lamp_life_max'] ?? 2000
        ];

        try {
            Projector::update($id, $data);
            $this->redirect('/projectors');
        } catch (Exception $e) {
             $this->view('projectors/edit', [
                'title' => 'Edit Projector - OptiTrack Pro',
                'projector' => Projector::find($id),
                'user' => Auth::user(),
                'error' => "Failed to update projector: " . $e->getMessage()
            ]);
        }
    }

    // ─── PJLINK CONTROLS ──────────────────────────────────────

    private function sendPJLinkCommand($id, $command) {
        Auth::checkRole(['Admin', 'Technician']);
        $projector = Projector::find($id);
        if (!$projector) {
            $this->json(['error' => 'Projector not found'], 404);
        }
        if (empty($projector['ip_address'])) {
            $this->json(['error' => 'No IP Address configured for this projector'], 400);
        }

        try {
            $pjlink   = new PJLink($projector['ip_address'], $projector['password'] ?? '');
            $response = $pjlink->sendCommand($command);
            $result   = $pjlink->parseResponse($response);

            if ($result === true) {
                // Immediately optimistically update DB power status so UI reflects it at once
                if ($command === '%1POWR 1') {
                    Projector::updateTelemetry($id, 'warming', $projector['lamp_hours'], $projector['error_state']);
                } elseif ($command === '%1POWR 0') {
                    Projector::updateTelemetry($id, 'cooling', $projector['lamp_hours'], $projector['error_state']);
                }
                $this->json(['status' => "Command '$command' sent successfully."]);
            } else {
                $this->json(['error' => $result], 400);
            }
        } catch (Exception $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    public function powerOn($params) {
        $this->sendPJLinkCommand($params['id'] ?? 0, '%1POWR 1');
    }

    public function powerOff($params) {
        $this->sendPJLinkCommand($params['id'] ?? 0, '%1POWR 0');
    }

    public function switchInput($params) {
        Auth::checkRole(['Admin', 'Technician']);
        $inputCode = $_POST['input'] ?? '';
        
        // Typical codes: 31 (HDMI 1), 32 (HDMI 2), 11 (VGA/RGB)
        if (!preg_match('/^[0-9]{2}$/', $inputCode)) {
            $this->json(['error' => 'Invalid input code provided. Use 2 digits (e.g. 31).'], 400);
        }
        
        $this->sendPJLinkCommand($params['id'] ?? 0, "%1INPT $inputCode");
    }

    public function rawCommand($params) {
        Auth::checkRole(['Admin', 'Technician']);
        $command = $_POST['_raw'] ?? '';
        if (!$command) { $this->json(['error' => 'No command provided'], 400); }
        $this->sendPJLinkCommand($params['id'] ?? 0, $command);
    }

    public function pollStatus($params) {
        Auth::checkRole(['Admin', 'Technician', 'Viewer']);
        $id = $params['id'] ?? 0;
        $projector = Projector::find($id);
        if (!$projector) { $this->json(['error' => 'Projector not found'], 404); }
        try {
            $pjlink = new PJLink($projector['ip_address'], $projector['password'] ?? '', 4352, 2); // 2 second timeout
            
            // Power
            $powerResp = $pjlink->sendCommand('%1POWR ?');
            $ps = 'error';
            if (strpos($powerResp, '%1POWR=') !== false) {
                $map = ['0' => 'offline', '1' => 'on', '2' => 'cooling', '3' => 'warming'];
                $ps  = $map[trim(explode('=', $powerResp)[1])] ?? 'error';
            }
            
            // Lamp
            $lampResp = $pjlink->sendCommand('%1LAMP ?');
            $lampHours = $projector['lamp_hours'];
            if (strpos($lampResp, '%1LAMP=') !== false) {
                $parts = explode(' ', trim(explode('=', $lampResp)[1]));
                if (isset($parts[0]) && is_numeric($parts[0])) $lampHours = (int)$parts[0];
            }
            
            // Errors
            $errResp = $pjlink->sendCommand('%1ERST ?');
            $errState = strpos($errResp, '%1ERST=') !== false ? trim(explode('=', $errResp)[1]) : ($projector['error_state'] ?? 'OK');

            // Input
            $inputResp = $pjlink->sendCommand('%1INPT ?');
            $currentInput = $projector['current_input'];
            if (strpos($inputResp, '%1INPT=') !== false) {
                $val = trim(explode('=', $inputResp)[1]);
                if ($val !== 'ERR3' && $val !== 'ERR4') {
                    $currentInput = $val;
                }
            }

            // AV Mute
            $avmtResp = $pjlink->sendCommand('%1AVMT ?');
            $avMute = $projector['av_mute'] ?? 0;
            if (strpos($avmtResp, '%1AVMT=') !== false) {
                $val = trim(explode('=', $avmtResp)[1]);
                if ($val === '31') { // Muted video & audio
                    $avMute = 1;
                } elseif ($val === '30') { // Unmuted
                    $avMute = 0;
                } elseif ($val === '11' || $val === '21') { // Partially muted
                    $avMute = 1;
                }
            }

            Projector::updateTelemetry($id, $ps, $lampHours, $errState, $currentInput, $avMute);
            $this->json(['status' => "Power: $ps | Lamp: {$lampHours}h | Mute: $avMute | Input: $currentInput"]);
        } catch (Exception $e) {
            // Connection timeout or failure: projector is unreachable. Mark as offline.
            Projector::updateTelemetry($id, 'offline', $projector['lamp_hours'] ?? 0, 'TIMEOUT', $projector['current_input'] ?? null, $projector['av_mute'] ?? 0);
            $this->json(['error' => "Connection failed: " . $e->getMessage()], 500);
        }
    }

    public function hardwareInfo($params) {
        Auth::checkRole(['Admin', 'Technician', 'Viewer']);
        $id = $params['id'] ?? 0;
        $projector = Projector::find($id);
        if (!$projector) { $this->json(['error' => 'Projector not found'], 404); }
        
        try {
            $pjlink = new PJLink($projector['ip_address'], $projector['password'] ?? '', 4352, 4); 
            
            $clss = $pjlink->sendCommand('%1CLSS ?');
            $inf1 = $pjlink->sendCommand('%1INF1 ?');
            $inf2 = $pjlink->sendCommand('%1INF2 ?');
            $info = $pjlink->sendCommand('%1INFO ?');

            $data = [
                'class' => strpos($clss, '%1CLSS=') !== false ? trim(explode('=', $clss)[1]) : 'Unknown',
                'manufacturer' => strpos($inf1, '%1INF1=') !== false ? trim(explode('=', $inf1)[1]) : 'Unknown',
                'product' => strpos($inf2, '%1INF2=') !== false ? trim(explode('=', $inf2)[1]) : 'Unknown',
                'other' => strpos($info, '%1INFO=') !== false ? trim(explode('=', $info)[1]) : 'None',
            ];

            $this->json(['status' => 'success', 'info' => $data]);
        } catch (Exception $e) {
            $this->json(['error' => "Hardware ping failed: " . $e->getMessage()], 500);
        }
    }

    public function destroy($params) {
        Auth::checkRole(['Admin']);
        $id = $params['id'] ?? null;
        
        if ($id) {
            Projector::delete($id);
        }
        $this->redirect('/projectors');
    }
}
