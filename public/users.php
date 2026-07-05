<?php

require_once __DIR__ . '/../src/includes/auth.php';
require_once __DIR__ . '/../src/includes/layout.php';
require_once __DIR__ . '/../src/config/database.php';

require_admin();

$db = get_db_connection();
$me = current_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) $me['id']) {
            set_flash('error', 'You cannot delete your own account.');
        } else {
            $db->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            set_flash('success', 'User deleted.');
        }
        header('Location: users.php');
        exit;
    }

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? '';

        if ($name === '') $errors[] = 'Name is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if (!in_array($role, ['administrator', 'nutrition_officer'], true)) $errors[] = 'Invalid role.';

        if (!$errors) {
            try {
                $stmt = $db->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_BCRYPT), $role]);
                set_flash('success', 'User created.');
                header('Location: users.php');
                exit;
            } catch (PDOException $e) {
                $errors[] = str_contains($e->getMessage(), 'Duplicate') ? 'Email already in use.' : 'Could not create user.';
            }
        }
    }
}

$users = $db->query('SELECT id, name, email, role, created_at FROM users ORDER BY id')->fetchAll();

render_header('User Management');
render_flash();
foreach ($errors as $error) {
    flash_message('error', $error);
}
?>

<table>
    <thead>
        <tr><th>Name</th><th>Email</th><th>Role</th><th>Created</th><th>Actions</th></tr>
    </thead>
    <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= htmlspecialchars($u['name']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= htmlspecialchars($u['role']) ?></td>
                <td><?= htmlspecialchars($u['created_at']) ?></td>
                <td>
                    <?php if ((int) $u['id'] !== (int) $me['id']): ?>
                        <form class="inline" method="post" onsubmit="return confirm('Delete this user?');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button type="submit" style="background:none;border:none;color:#b3261e;cursor:pointer;padding:0;">Delete</button>
                        </form>
                    <?php else: ?>
                        <em>you</em>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h2 style="margin-top:2rem;">Add User</h2>
<form method="post">
    <input type="hidden" name="action" value="create">
    <div class="field">
        <label for="name">Name</label>
        <input type="text" id="name" name="name" required>
    </div>
    <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" minlength="6" required>
    </div>
    <div class="field">
        <label for="role">Role</label>
        <select id="role" name="role">
            <option value="nutrition_officer">Nutrition Officer</option>
            <option value="administrator">Administrator</option>
        </select>
    </div>
    <button type="submit" class="btn">Create User</button>
</form>

<?php render_footer(); ?>
