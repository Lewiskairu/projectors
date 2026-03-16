<?php
// app/Controllers/UserController.php

class UserController extends BaseController {

    public function index() {
        Auth::checkRole(['Admin']);
        $db = Database::getConnection();
        $stmt = $db->query("SELECT id, username, email, role, active, created_at FROM users ORDER BY created_at DESC");
        $users = $stmt->fetchAll();
        $this->view('users/index', ['title' => 'User Management', 'users' => $users, 'user' => Auth::user()]);
    }

    public function create() {
        Auth::checkRole(['Admin']);
        $this->view('users/form', ['title' => 'Add User', 'user' => Auth::user(), 'editUser' => null]);
    }

    public function store() {
        Auth::checkRole(['Admin']);
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = $_POST['role'] ?? 'Viewer';
        if (empty($username) || empty($email) || empty($password)) {
            $this->view('users/form', ['title' => 'Add User', 'user' => Auth::user(), 'editUser' => null, 'error' => 'All fields are required.']);
            return;
        }
        try {
            $db = Database::getConnection();
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $db->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)")->execute([$username, $email, $hash, $role]);
            $this->redirect('/users');
        } catch (Exception $e) {
            $this->view('users/form', ['title' => 'Add User', 'user' => Auth::user(), 'editUser' => null, 'error' => 'Username or email already exists.']);
        }
    }

    public function edit($params) {
        Auth::checkRole(['Admin']);
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, username, email, role, active FROM users WHERE id = ?");
        $stmt->execute([$params['id']]);
        $editUser = $stmt->fetch();
        if (!$editUser) $this->redirect('/users');
        $this->view('users/form', ['title' => 'Edit User', 'user' => Auth::user(), 'editUser' => $editUser]);
    }

    public function update($params) {
        Auth::checkRole(['Admin']);
        $id     = $params['id'];
        $email  = trim($_POST['email'] ?? '');
        $role   = $_POST['role'] ?? 'Viewer';
        $active = isset($_POST['active']) ? 1 : 0;
        try {
            $db = Database::getConnection();
            $db->prepare("UPDATE users SET email = ?, role = ?, active = ? WHERE id = ?")->execute([$email, $role, $active, $id]);
            // Optionally update password if provided
            if (!empty($_POST['password'])) {
                $hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
                $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, $id]);
            }
            $this->redirect('/users');
        } catch (Exception $e) {
            $this->redirect('/users');
        }
    }

    public function destroy($params) {
        Auth::checkRole(['Admin']);
        $id = $params['id'];
        // Prevent self-deletion
        if ((int)$id === (int)$_SESSION['user_id']) $this->redirect('/users');
        $db = Database::getConnection();
        $db->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        $this->redirect('/users');
    }
}
