<?php
// app/Controllers/ProfileController.php

class ProfileController extends BaseController {

    public function index(): void {
        Auth::check();
        $db   = Database::getConnection();
        $stmt = $db->prepare(
            "SELECT id, username, email, role, created_at FROM users WHERE id = ?"
        );
        $stmt->execute([$_SESSION['user_id']]);
        $profile = $stmt->fetch();

        $this->view('profile/index', [
            'title'      => 'My Profile',
            'profile'    => $profile,
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function update(): void {
        Auth::check();
        $this->verifyCsrf();

        $email = trim($_POST['email'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $db   = Database::getConnection();
            $stmt = $db->prepare("SELECT id, username, email, role, created_at FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $this->view('profile/index', [
                'title'      => 'My Profile',
                'profile'    => $stmt->fetch(),
                'user'       => Auth::user(),
                'error'      => 'Please enter a valid email address.',
                'csrf_token' => $this->getCsrfToken(),
            ]);
            return;
        }

        $db = Database::getConnection();
        $db->prepare("UPDATE users SET email = ? WHERE id = ?")->execute([$email, $_SESSION['user_id']]);
        $this->redirect('/profile');
    }

    public function showPassword(): void {
        Auth::check();
        $this->view('profile/password', [
            'title'      => 'Change Password',
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function changePassword(): void {
        Auth::check();
        $this->verifyCsrf();

        $current = $_POST['current_password']  ?? '';
        $new     = $_POST['new_password']      ?? '';
        $confirm = $_POST['confirm_password']  ?? '';

        $error = null;
        if ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } elseif (strlen($new) < 8) {
            $error = 'New password must be at least 8 characters.';
        }

        if ($error) {
            $this->view('profile/password', [
                'title'      => 'Change Password',
                'user'       => Auth::user(),
                'error'      => $error,
                'csrf_token' => $this->getCsrfToken(),
            ]);
            return;
        }

        $db   = Database::getConnection();
        $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $userData = $stmt->fetch();

        if (!password_verify($current, $userData['password_hash'])) {
            $this->view('profile/password', [
                'title'      => 'Change Password',
                'user'       => Auth::user(),
                'error'      => 'Current password is incorrect.',
                'csrf_token' => $this->getCsrfToken(),
            ]);
            return;
        }

        $hash = password_hash($new, PASSWORD_BCRYPT);
        $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, $_SESSION['user_id']]);

        $this->view('profile/password', [
            'title'      => 'Change Password',
            'user'       => Auth::user(),
            'success'    => 'Password updated successfully.',
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }
}