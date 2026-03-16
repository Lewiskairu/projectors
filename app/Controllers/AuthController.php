<?php
// app/Controllers/AuthController.php - Full Auth System

class AuthController extends BaseController {

    public function showLogin() {
        if (isset($_SESSION['user_id'])) $this->redirect('/');
        $this->view('auth/login', ['title' => 'Login - OptiTrack Pro']);
    }

    public function login() {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if (empty($username) || empty($password)) {
            $this->view('auth/login', ['title' => 'Login', 'error' => 'Enter username and password.']);
            return;
        }
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND active = 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            // Log login attempt
            $logStmt = $db->prepare("INSERT INTO login_logs (user_id, username, ip_address, user_agent, success) VALUES (?, ?, ?, ?, ?)");

            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['user_role'] = $user['role'];
                $logStmt->execute([$user['id'], $username, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', 1]);
                $db->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, 'login', 'User logged in', ?)")->execute([$user['id'], $_SERVER['REMOTE_ADDR'] ?? '']);
                $this->redirect('/');
            } else {
                $logStmt->execute([null, $username, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', 0]);
                $this->view('auth/login', ['title' => 'Login', 'error' => 'Invalid credentials or inactive account.']);
            }
        } catch (Exception $e) {
            $this->view('auth/login', ['title' => 'Login', 'error' => 'System error. Please try again.']);
        }
    }

    public function logout() {
        if (isset($_SESSION['user_id'])) {
            try {
                $db = Database::getConnection();
                $db->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, 'logout', 'User logged out', ?)")->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR'] ?? '']);
            } catch (Exception $e) {}
        }
        session_destroy();
        $this->redirect('/login');
    }

    public function showRegister() {
        if (isset($_SESSION['user_id'])) $this->redirect('/');
        $this->view('auth/register', ['title' => 'Register - OptiTrack Pro']);
    }

    public function register() {
        $username  = trim($_POST['username'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';
        $password2 = $_POST['password2'] ?? '';
        $error = null;
        if (empty($username) || empty($email) || empty($password)) $error = 'All fields are required.';
        elseif ($password !== $password2) $error = 'Passwords do not match.';
        elseif (strlen($password) < 8) $error = 'Password must be at least 8 characters.';
        if ($error) { $this->view('auth/register', ['title' => 'Register', 'error' => $error]); return; }
        try {
            $db = Database::getConnection();
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $db->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, 'Viewer')")->execute([$username, $email, $hash]);
            $this->view('auth/login', ['title' => 'Login', 'success' => 'Account created! You can now log in.']);
        } catch (Exception $e) {
            $this->view('auth/register', ['title' => 'Register', 'error' => 'That username or email already exists.']);
        }
    }

    public function showForgotPassword() {
        $this->view('auth/forgot_password', ['title' => 'Forgot Password - OptiTrack Pro']);
    }

    public function forgotPassword() {
        $email = trim($_POST['email'] ?? '');
        try {
            $db = Database::getConnection();
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $db->prepare("UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE email = ?")->execute([$token, $expires, $email]);
        } catch (Exception $e) {}
        // Always show success to avoid email enumeration
        $this->view('auth/forgot_password', ['title' => 'Forgot Password', 'success' => 'If that email exists, a reset link will be sent.']);
    }

    public function showResetPassword() {
        $token = $_GET['token'] ?? '';
        $this->view('auth/reset_password', ['title' => 'Reset Password - OptiTrack Pro', 'token' => $token]);
    }

    public function resetPassword() {
        $token    = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';
        $password2 = $_POST['password2'] ?? '';
        if ($password !== $password2 || strlen($password) < 8) {
            $this->view('auth/reset_password', ['title' => 'Reset Password', 'error' => 'Password mismatch or too short.', 'token' => $token]);
            return;
        }
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_token_expires > NOW()");
            $stmt->execute([$token]);
            $user = $stmt->fetch();
            if (!$user) { $this->view('auth/reset_password', ['title' => 'Reset Password', 'error' => 'Invalid or expired reset link.', 'token' => '']); return; }
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $db->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_token_expires = NULL WHERE id = ?")->execute([$hash, $user['id']]);
            $this->view('auth/login', ['title' => 'Login', 'success' => 'Password updated! Please log in.']);
        } catch (Exception $e) {
            $this->view('auth/reset_password', ['title' => 'Reset Password', 'error' => 'Error updating password.', 'token' => $token]);
        }
    }

    public function show2FA() {
        $this->view('auth/2fa', ['title' => '2FA Verification - OptiTrack Pro']);
    }

    public function verify2FA() {
        // Placeholder — real 2FA requires TOTP (e.g. GoogleAuthenticator OTPLIB)
        $code = $_POST['code'] ?? '';
        $this->view('auth/2fa', ['title' => '2FA', 'error' => '2FA verification not yet configured on this server.']);
    }
}
