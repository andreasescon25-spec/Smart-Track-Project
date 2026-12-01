<?php
require_once __DIR__ . '/config.php';

try {
    $pdo = db();
    $data = input();
    $task = action();

    if ($task === 'register' && method() === 'POST') {
        $fullName = trim((string)($data['full_name'] ?? ''));
        $username = trim((string)($data['username'] ?? ''));
        $password = (string)($data['password'] ?? '');
        $storeName = trim((string)($data['store_name'] ?? ''));
        $location = trim((string)($data['location'] ?? ''));

        if ($fullName === '' || $username === '' || strlen($password) < 8 || $storeName === '') {
            respond(['success'=>false, 'message'=>'Full name, username, store name, and a password of at least 8 characters are required.'], 422);
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO stores (name, location) VALUES (?, ?)');
        $stmt->execute([$storeName, $location]);
        $newStoreId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare('INSERT INTO store_assistants (store_id, full_name, username, password) VALUES (?, ?, ?, ?)');
        $stmt->execute([$newStoreId, $fullName, $username, password_hash($password, PASSWORD_DEFAULT)]);
        $newAssistantId = (int)$pdo->lastInsertId();

        $pdo->prepare("INSERT INTO cash_accounts (store_id, type, balance) VALUES (?, 'Cash', 0.00)")->execute([$newStoreId]);
        $pdo->commit();

        session_regenerate_id(true);
        $_SESSION['assistant_id'] = $newAssistantId;
        $_SESSION['store_id'] = $newStoreId;
        $_SESSION['full_name'] = $fullName;
        $_SESSION['store_name'] = $storeName;

        respond(['success'=>true, 'message'=>'Account and store created.', 'redirect'=>'../dashboard.html']);
    }

    if ($task === 'login' && method() === 'POST') {
        $username = trim((string)($data['username'] ?? ''));
        $password = (string)($data['password'] ?? '');

        $stmt = $pdo->prepare(
            'SELECT a.assistant_id, a.store_id, a.full_name, a.password, s.name AS store_name
             FROM store_assistants a JOIN stores s ON s.id = a.store_id
             WHERE a.username = ? LIMIT 1'
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            respond(['success'=>false, 'message'=>'Incorrect username or password.'], 401);
        }

        session_regenerate_id(true);
        $_SESSION['assistant_id'] = (int)$user['assistant_id'];
        $_SESSION['store_id'] = (int)$user['store_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['store_name'] = $user['store_name'];

        respond(['success'=>true, 'message'=>'Login successful.', 'redirect'=>'../dashboard.html']);
    }

    if ($task === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        respond(['success'=>true, 'message'=>'Logged out.', 'redirect'=>'../index.html']);
    }

    if ($task === 'me') {
        require_login();
        respond(['success'=>true, 'user'=>[
            'assistant_id'=>(int)$_SESSION['assistant_id'],
            'store_id'=>(int)$_SESSION['store_id'],
            'full_name'=>$_SESSION['full_name'] ?? '',
            'store_name'=>$_SESSION['store_name'] ?? ''
        ]]);
    }

    respond(['success'=>false, 'message'=>'Unknown action. Use action=login, register, logout, or me.'], 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    respond(['success'=>false, 'message'=>'Authentication request failed. Check the server error log.'], 500);
}
