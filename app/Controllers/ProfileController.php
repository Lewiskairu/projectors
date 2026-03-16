<?php
// app/Controllers/ProfileController.php

class ProfileController extends BaseController {

    public function index() {
        Auth::check();
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, username, email, role, created_at FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $profile = $stmt->fetch();
        $this->view('profile/index', ['title' => 'My Profile', 'profile' => $profile, 'user' => Auth::user()]);
    }

    public function update() {
        Auth::check();
        $email = trim($_POST['email'] ?? '');
        if (!empty($email)) {
            $db = Database::getConnection();
            $db->prepare("UPDATE users SET email = ? WHERE id = ?")->execute([$email, $_SESSION['user_id']]);
        }
        $this->redirect('/profile');
    }

    public function showPassword() {
        Auth::check();
        $this->view('profile/password', ['title' => 'Change Password', 'user' => Auth::user()]);
    }

    public function changePassword() {
        Auth::check();
        $current  = $_POST['current_password'] ?? '';
        $new      = $_POST['new_password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        if ($new !== $confirm || strlen($new) < 8) {
            $this->view('profile/password', ['title' => 'Change Password', 'user' => Auth::user(), 'error' => 'Password mismatch or too short (min 8 chars).']);
            return;
        }
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $userData = $stmt->fetch();
        if (!password_verify($current, $userData['password_hash'])) {
            $this->view('profile/password', ['title' => 'Change Password', 'user' => Auth::user(), 'error' => 'Current password is incorrect.']);
            return;
        }
        $hash = password_hash($new, PASSWORD_BCRYPT);
        $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, $_SESSION['user_id']]);
        $this->view('profile/password', ['title' => 'Change Password', 'user' => Auth::user(), 'success' => 'Password updated successfully.']);
    }
}
