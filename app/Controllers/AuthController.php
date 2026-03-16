<?php
// app/Controllers/AuthController.php

class AuthController extends BaseController {

    // ── CSRF Helpers ──────────────────────────────────────────

    /**
     * Generate (or reuse) a CSRF token for the current session.
     */
    private function getCsrfToken(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Abort with 403 if the submitted CSRF token doesn't match the session token.
     */
    private function verifyCsrf(): void {
        $submitted = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $submitted)) {
            http_response_code(403);
            die('Invalid or missing CSRF token. Please go back and try again.');
        }
        // Rotate token after each successful verification
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    // ── Rate Limiting Helper ──────────────────────────────────

    /**
     * Returns true if the current IP is temporarily locked out due to too many
     * failed login attempts (5 failures within 10 minutes).
     */
    private function isRateLimited(object $db): bool {
        $ip   = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM login_logs
             WHERE ip_address = ? AND success = 0
             AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)"
        );
        $stmt->execute([$ip]);
        return (int) $stmt->fetchColumn() >= 5;
    }

    // ── Login ─────────────────────────────────────────────────

    public function showLogin(): void {
        if (isset($_SESSION['user_id'])) $this->redirect('/');
        $this->view('auth/login', [
            'title'      => 'Login - OptiTrack Pro',
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function login(): void {
        $this->verifyCsrf();

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $this->view('auth/login', [
                'title'      => 'Login',
                'error'      => 'Enter username and password.',
                'csrf_token' => $this->getCsrfToken(),
            ]);
            return;
        }

        try {
            $db = Database::getConnection();

            // ── Rate limiting ──────────────────────────────────
            if ($this->isRateLimited($db)) {
                $this->view('auth/login', [
                    'title'      => 'Login',
                    'error'      => 'Too many failed attempts. Please wait 10 minutes before trying again.',
                    'csrf_token' => $this->getCsrfToken(),
                ]);
                return;
            }

            $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND active = 1");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            $logStmt = $db->prepare(
                "INSERT INTO login_logs (user_id, username, ip_address, user_agent, success)
                 VALUES (?, ?, ?, ?, ?)"
            );

            if ($user && password_verify($password, $user['password_hash'])) {

                // ── 2FA gate ───────────────────────────────────
                // If the user has 2FA enabled, hold their details in a pending
                // session key and redirect to the 2FA verification screen.
                // Only grant full access after verification passes.
                if (!empty($user['two_factor_enabled'])) {
                    $_SESSION['2fa_pending_user_id'] = $user['id'];
                    $logStmt->execute([$user['id'], $username, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', 0]);
                    $this->redirect('/2fa');
                    return;
                }

                // Full login
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['user_role'] = $user['role'];

                $logStmt->execute([$user['id'], $username, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', 1]);
                $db->prepare(
                    "INSERT INTO activity_logs (user_id, action, description, ip_address)
                     VALUES (?, 'login', 'User logged in', ?)"
                )->execute([$user['id'], $_SERVER['REMOTE_ADDR'] ?? '']);

                $this->redirect('/');

            } else {
                $logStmt->execute([null, $username, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', 0]);
                $this->view('auth/login', [
                    'title'      => 'Login',
                    'error'      => 'Invalid credentials or inactive account.',
                    'csrf_token' => $this->getCsrfToken(),
                ]);
            }

        } catch (Exception $e) {
            $this->view('auth/login', [
                'title'      => 'Login',
                'error'      => 'System error. Please try again.',
                'csrf_token' => $this->getCsrfToken(),
            ]);
        }
    }

    // ── Logout ────────────────────────────────────────────────

    public function logout(): void {
        if (isset($_SESSION['user_id'])) {
            try {
                $db = Database::getConnection();
                $db->prepare(
                    "INSERT INTO activity_logs (user_id, action, description, ip_address)
                     VALUES (?, 'logout', 'User logged out', ?)"
                )->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR'] ?? '']);
            } catch (Exception $e) {}
        }
        session_destroy();
        $this->redirect('/login');
    }

    // ── Register ──────────────────────────────────────────────

    public function showRegister(): void {
        if (isset($_SESSION['user_id'])) $this->redirect('/');
        $this->view('auth/register', [
            'title'      => 'Register - OptiTrack Pro',
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function register(): void {
        $this->verifyCsrf();

        $username  = trim($_POST['username'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';
        $password2 = $_POST['password2'] ?? '';
        $error     = null;

        if (empty($username) || empty($email) || empty($password)) {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif ($password !== $password2) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        }

        if ($error) {
            $this->view('auth/register', [
                'title'      => 'Register',
                'error'      => $error,
                'csrf_token' => $this->getCsrfToken(),
            ]);
            return;
        }

        try {
            $db   = Database::getConnection();
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $db->prepare(
                "INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, 'Viewer')"
            )->execute([$username, $email, $hash]);

            $this->view('auth/login', [
                'title'      => 'Login',
                'success'    => 'Account created! You can now log in.',
                'csrf_token' => $this->getCsrfToken(),
            ]);
        } catch (Exception $e) {
            $this->view('auth/register', [
                'title'      => 'Register',
                'error'      => 'That username or email already exists.',
                'csrf_token' => $this->getCsrfToken(),
            ]);
        }
    }

    // ── Forgot Password ───────────────────────────────────────

    public function showForgotPassword(): void {
        $this->view('auth/forgot_password', [
            'title'      => 'Forgot Password - OptiTrack Pro',
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function forgotPassword(): void {
        $this->verifyCsrf();

        $email = trim($_POST['email'] ?? '');

        // Always show the same success message to avoid email enumeration.
        $successView = fn() => $this->view('auth/forgot_password', [
            'title'      => 'Forgot Password',
            'success'    => 'If that email exists, a reset link will be sent.',
            'csrf_token' => $this->getCsrfToken(),
        ]);

        // Validate format before touching the DB
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            ($successView)();
            return;
        }

        try {
            $db      = Database::getConnection();
            $token   = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $db->prepare(
                "UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE email = ?"
            )->execute([$token, $expires, $email]);

            // TODO: Send email with reset link:
            // $resetUrl = ($_ENV['APP_URL'] ?? '') . '/reset-password?token=' . $token;
            // Mail::send($email, 'Password Reset', "Click here: $resetUrl");
        } catch (Exception $e) {
            // Fail silently — still show success message to prevent enumeration
        }

        ($successView)();
    }

    // ── Reset Password ────────────────────────────────────────

    public function showResetPassword(): void {
        $token = $_GET['token'] ?? '';
        $this->view('auth/reset_password', [
            'title'      => 'Reset Password - OptiTrack Pro',
            'token'      => htmlspecialchars($token, ENT_QUOTES, 'UTF-8'),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function resetPassword(): void {
        $this->verifyCsrf();

        $token     = $_POST['token'] ?? '';
        $password  = $_POST['password'] ?? '';
        $password2 = $_POST['password2'] ?? '';

        if ($password !== $password2 || strlen($password) < 8) {
            $this->view('auth/reset_password', [
                'title'      => 'Reset Password',
                'error'      => 'Password mismatch or too short.',
                'token'      => htmlspecialchars($token, ENT_QUOTES, 'UTF-8'),
                'csrf_token' => $this->getCsrfToken(),
            ]);
            return;
        }

        try {
            $db   = Database::getConnection();
            $stmt = $db->prepare(
                "SELECT id FROM users WHERE reset_token = ? AND reset_token_expires > NOW()"
            );
            $stmt->execute([$token]);
            $user = $stmt->fetch();

            if (!$user) {
                $this->view('auth/reset_password', [
                    'title'      => 'Reset Password',
                    'error'      => 'Invalid or expired reset link.',
                    'token'      => '',
                    'csrf_token' => $this->getCsrfToken(),
                ]);
                return;
            }

            $hash = password_hash($password, PASSWORD_BCRYPT);
            $db->prepare(
                "UPDATE users SET password_hash = ?, reset_token = NULL, reset_token_expires = NULL WHERE id = ?"
            )->execute([$hash, $user['id']]);

            $this->view('auth/login', [
                'title'      => 'Login',
                'success'    => 'Password updated! Please log in.',
                'csrf_token' => $this->getCsrfToken(),
            ]);
        } catch (Exception $e) {
            $this->view('auth/reset_password', [
                'title'      => 'Reset Password',
                'error'      => 'Error updating password.',
                'token'      => htmlspecialchars($token, ENT_QUOTES, 'UTF-8'),
                'csrf_token' => $this->getCsrfToken(),
            ]);
        }
    }

    // ── 2FA ───────────────────────────────────────────────────

    public function show2FA(): void {
        // Guard: only show 2FA screen if a pending user is waiting
        if (empty($_SESSION['2fa_pending_user_id']) && empty($_SESSION['user_id'])) {
            $this->redirect('/login');
            return;
        }
        $this->view('auth/2fa', [
            'title'      => '2FA Verification - OptiTrack Pro',
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function verify2FA(): void {
        $this->verifyCsrf();

        // 2FA is not yet fully wired up. Once you install RobThree/TwoFactorAuth
        // via Composer, replace this method body with the TOTP verification logic.
        //
        // Example with RobThree/TwoFactorAuth:
        //
        //   $tfa    = new RobThree\Auth\TwoFactorAuth('OptiTrack Pro');
        //   $userId = $_SESSION['2fa_pending_user_id'] ?? null;
        //   if (!$userId) { $this->redirect('/login'); return; }
        //
        //   $db     = Database::getConnection();
        //   $stmt   = $db->prepare("SELECT * FROM users WHERE id = ?");
        //   $stmt->execute([$userId]);
        //   $user   = $stmt->fetch();
        //
        //   if ($tfa->verifyCode($user['two_factor_secret'], $_POST['code'] ?? '')) {
        //       unset($_SESSION['2fa_pending_user_id']);
        //       $_SESSION['user_id']   = $user['id'];
        //       $_SESSION['username']  = $user['username'];
        //       $_SESSION['user_role'] = $user['role'];
        //       $this->redirect('/');
        //   } else {
        //       $this->view('auth/2fa', ['error' => 'Invalid code.', 'csrf_token' => $this->getCsrfToken()]);
        //   }

        $this->view('auth/2fa', [
            'title'      => '2FA',
            'error'      => '2FA verification is not yet configured on this server.',
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }
}