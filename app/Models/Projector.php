<?php

// app/Models/Projector.php

class Projector {
    
    public static function all() {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM projectors ORDER BY name ASC");
        return $stmt->fetchAll();
    }

    public static function find($id) {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM projectors WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public static function create($data) {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            INSERT INTO projectors (name, room, ip_address, mac_address, model, password, lamp_life_max)
            VALUES (:name, :room, :ip_address, :mac_address, :model, :password, :lamp_life_max)
        ");
        
        return $stmt->execute([
            'name' => $data['name'],
            'room' => $data['room'],
            'ip_address' => $data['ip_address'],
            'mac_address' => $data['mac_address'] ?? null,
            'model' => $data['model'] ?? null,
            'password' => $data['password'] ?? null,
            'lamp_life_max' => $data['lamp_life_max'] ?? 2000
        ]);
    }

    public static function update($id, $data) {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            UPDATE projectors 
            SET name = :name, 
                room = :room, 
                ip_address = :ip_address, 
                mac_address = :mac_address, 
                model = :model, 
                password = :password,
                lamp_life_max = :lamp_life_max
            WHERE id = :id
        ");
        
        return $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'room' => $data['room'],
            'ip_address' => $data['ip_address'],
            'mac_address' => $data['mac_address'] ?? null,
            'model' => $data['model'] ?? null,
            'password' => $data['password'] ?? null,
            'lamp_life_max' => $data['lamp_life_max'] ?? 2000
        ]);
    }

    public static function delete($id) {
        $db = Database::getConnection();
        $stmt = $db->prepare("DELETE FROM projectors WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public static function updateTelemetry($id, $status, $hours, $errors = null, $currentInput = null, $avMute = 0) {
        $db = Database::getConnection();
        
        // Update projector current state
        $stmt = $db->prepare("
            UPDATE projectors 
            SET power_status = ?, lamp_hours = ?, error_state = ?, current_input = ?, av_mute = ?, last_scanned_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$status, $hours, $errors, $currentInput, $avMute, $id]);

        // Insert history record
        $histStmt = $db->prepare("
            INSERT INTO telemetry_history (projector_id, power_status, lamp_hours)
            VALUES (?, ?, ?)
        ");
        $histStmt->execute([$id, $status, $hours]);
    }
}
