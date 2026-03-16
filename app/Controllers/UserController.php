<?php
// app/Controllers/UserController.php

class UserController extends BaseController {

    public function index(): void {
        Auth::checkRole(['Admin']);
        $db    = Database::getConnection();
        $users = $db->query(
            "SELECT id, username, email, role, active, created_at FROM users ORDER BY created_at DESC"
        )->fetchAll();

        $this->view('users/index', [
            'title'      => 'User Management',
            'users'      => $users,
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function create(): void {
        Auth::checkRole(['Admin']);
        $this->view('users/form', [
            'title'      => 'Add User',
            'user'       => Auth::user(),
            'editUser'   => null,
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function store(): void {
        Auth::checkRole(['Admin']);
        $this->verifyCsrf();

        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email']    ?? '');
        $password = $_POST['password']      ?? '';
        $role     = in_array($_POST['role'] ?? '', ['Admin', 'Technician', 'Viewer'], true)
                        ? $_POST['role'] : 'Viewer';

        $error = null;
        if (empty($username) || empty($email) || empty($password)) {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        }

        if ($error) {
            $this->view('users/form', [
                'title'      => 'Add User',
                'user'       => Auth::user(),
                'editUser'   => null,
                'error'      => $error,
                'csrf_token' => $this->getCsrfToken(),
            ]);
            return;
        }

        try {
            $db   = Database::getConnection();
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $db->prepare(
                "INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)"
            )->execute([$username, $email, $hash, $role]);
            $this->redirect('/users');
        } catch (Exception $e) {
            $this->view('users/form', [
                'title'      => 'Add User',
                'user'       => Auth::user(),
                'editUser'   => null,
                'error'      => 'Username or email already exists.',
                'csrf_token' => $this->getCsrfToken(),
            ]);
        }
    }

    public function edit(array $params): void {
        Auth::checkRole(['Admin']);
        $db   = Database::getConnection();
        $stmt = $db->prepare("SELECT id, username, email, role, active FROM users WHERE id = ?");
        $stmt->execute([$params['id']]);
        $editUser = $stmt->fetch();

        if (!$editUser) {
            $this->redirect('/users');
            return;
        }

        $this->view('users/form', [
            'title'      => 'Edit User',
            'user'       => Auth::user(),
            'editUser'   => $editUser,
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function update(array $params): void {
        Auth::checkRole(['Admin']);
        $this->verifyCsrf();

        $id     = (int) $params['id'];
        $email  = trim($_POST['email'] ?? '');
        $role   = in_array($_POST['role'] ?? '', ['Admin', 'Technician', 'Viewer'], true)
                    ? $_POST['role'] : 'Viewer';
        $active = isset($_POST['active']) ? 1 : 0;

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $db   = Database::getConnection();
            $stmt = $db->prepare("SELECT id, username, email, role, active FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $this->view('users/form', [
                'title'      => 'Edit User',
                'user'       => Auth::user(),
                'editUser'   => $stmt->fetch(),
                'error'      => 'Invalid email address.',
                'csrf_token' => $this->getCsrfToken(),
            ]);
            return;
        }

        try {
            $db = Database::getConnection();
            $db->prepare(
                "UPDATE users SET email = ?, role = ?, active = ? WHERE id = ?"
            )->execute([$email, $role, $active, $id]);

            if (!empty($_POST['password'])) {
                if (strlen($_POST['password']) < 8) {
                    $stmt = $db->prepare("SELECT id, username, email, role, active FROM users WHERE id = ?");
                    $stmt->execute([$id]);
                    $this->view('users/form', [
                        'title'      => 'Edit User',
                        'user'       => Auth::user(),
                        'editUser'   => $stmt->fetch(),
                        'error'      => 'Password must be at least 8 characters.',
                        'csrf_token' => $this->getCsrfToken(),
                    ]);
                    return;
                }
                $hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
                $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, $id]);
            }

            $this->redirect('/users');
        } catch (Exception $e) {
            $this->redirect('/users');
        }
    }

    public function destroy(array $params): void {
        Auth::checkRole(['Admin']);
        $this->verifyCsrf();

        $id = (int) $params['id'];

        // Prevent self-deletion
        if ($id === (int) $_SESSION['user_id']) {
            $this->redirect('/users');
            return;
        }

        $db = Database::getConnection();
        $db->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        $this->redirect('/users');
    }
}