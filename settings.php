<?php
require_once __DIR__ . '/config.php';
require_login();

try {
    $pdo = db();
    $sid = store_id();
    $task = action();
    $data = input();

    if ($task === 'get') {
        $stmt = $pdo->prepare('SELECT id,name,location,currency,receipt_header,updated_at FROM stores WHERE id=?');
        $stmt->execute([$sid]);
        $store = $stmt->fetch();
        if (!$store) respond(['success'=>false,'message'=>'Store not found.'], 404);
        respond(['success'=>true,'settings'=>$store]);
    }

    if ($task === 'update' && method() === 'POST') {
        $name = trim((string)($data['name'] ?? ''));
        $location = trim((string)($data['location'] ?? ''));
        $currency = trim((string)($data['currency'] ?? 'PHP'));
        $receipt = trim((string)($data['receipt_header'] ?? ''));

        if ($name === '') respond(['success'=>false,'message'=>'Store name is required.'], 422);
        if (!in_array($currency, ['PHP','USD'], true)) {
            respond(['success'=>false,'message'=>'Unsupported currency.'], 422);
        }

        $pdo->prepare('UPDATE stores SET name=?,location=?,currency=?,receipt_header=? WHERE id=?')
            ->execute([$name,$location,$currency,$receipt,$sid]);
        $_SESSION['store_name'] = $name;
        respond(['success'=>true,'message'=>'Store settings saved.']);
    }

    respond(['success'=>false,'message'=>'Unknown action. Use action=get or action=update.'], 400);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(['success'=>false,'message'=>'Settings request failed.'], 500);
}
