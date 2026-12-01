<?php
require_once __DIR__ . '/config.php';
require_login();

try {
    $pdo = db();
    $sid = store_id();
    $task = action();
    $data = input();

    if ($task === 'list') {
        $stmt = $pdo->prepare('SELECT id, type, amount, category, payment_method, description, transaction_date
                               FROM transactions WHERE store_id = ? ORDER BY transaction_date DESC, id DESC');
        $stmt->execute([$sid]);
        respond(['success'=>true, 'transactions'=>$stmt->fetchAll()]);
    }

    if ($task === 'summary') {
        $stmt = $pdo->prepare("SELECT
            COALESCE(SUM(CASE WHEN type='income' THEN amount ELSE 0 END),0) AS cash_in,
            COALESCE(SUM(CASE WHEN type='expense' THEN amount ELSE 0 END),0) AS cash_out
            FROM transactions WHERE store_id=?");
        $stmt->execute([$sid]);
        $totals = $stmt->fetch();
        $totals['net_cashflow'] = (float)$totals['cash_in'] - (float)$totals['cash_out'];
        respond(['success'=>true, 'summary'=>$totals]);
    }

    if ($task === 'create' && method() === 'POST') {
        $type = strtolower(trim((string)($data['type'] ?? '')));
        if (!in_array($type, ['income','expense'], true)) {
            respond(['success'=>false,'message'=>'Type must be income or expense.'], 422);
        }
        $amount = positive_number($data['amount'] ?? null, 'Amount');
        $category = trim((string)($data['category'] ?? ''));
        $payment = trim((string)($data['payment_method'] ?? 'Cash'));
        $description = trim((string)($data['description'] ?? ''));

        if ($category === '') respond(['success'=>false,'message'=>'Category is required.'], 422);

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO transactions (store_id, type, amount, category, payment_method, description)
                               VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$sid, $type, $amount, $category, $payment, $description]);

        $account = $pdo->prepare('SELECT id FROM cash_accounts WHERE store_id=? AND type=? LIMIT 1 FOR UPDATE');
        $account->execute([$sid, $payment]);
        $accountId = $account->fetchColumn();
        if (!$accountId) {
            $pdo->prepare('INSERT INTO cash_accounts (store_id,type,balance) VALUES (?,?,0)')
                ->execute([$sid, $payment]);
            $accountId = (int)$pdo->lastInsertId();
        }
        $delta = $type === 'income' ? $amount : -$amount;
        $pdo->prepare('UPDATE cash_accounts SET balance = balance + ? WHERE id=?')->execute([$delta, $accountId]);
        $pdo->commit();

        respond(['success'=>true,'message'=>'Cashflow transaction saved.','id'=>(int)$pdo->lastInsertId()], 201);
    }

    respond(['success'=>false,'message'=>'Unknown action.'], 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    respond(['success'=>false,'message'=>'Cashflow request failed.'], 500);
}
