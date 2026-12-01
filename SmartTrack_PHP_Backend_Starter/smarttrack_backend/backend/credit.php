<?php
require_once __DIR__ . '/config.php';
require_login();

try {
    $pdo = db();
    $sid = store_id();
    $task = action();
    $data = input();

    if ($task === 'list') {
        $stmt = $pdo->prepare('SELECT id, customer_name, contact_number, amount_due, amount_paid,
                               balance, due_date, status, created_at
                               FROM store_credits WHERE store_id=? ORDER BY created_at DESC');
        $stmt->execute([$sid]);
        respond(['success'=>true,'credits'=>$stmt->fetchAll()]);
    }

    if ($task === 'create' && method() === 'POST') {
        $name = trim((string)($data['customer_name'] ?? ''));
        $contact = trim((string)($data['contact_number'] ?? ''));
        $amount = positive_number($data['amount_due'] ?? null, 'Total debt');
        $dueDate = $data['due_date'] ?? null;
        if ($name === '') respond(['success'=>false,'message'=>'Customer name is required.'], 422);

        $stmt = $pdo->prepare("INSERT INTO store_credits
            (store_id, customer_name, contact_number, amount_due, amount_paid, balance, due_date, status)
            VALUES (?, ?, ?, ?, 0, ?, ?, 'Unpaid')");
        $stmt->execute([$sid, $name, $contact, $amount, $amount, $dueDate ?: null]);
        respond(['success'=>true,'message'=>'Customer debt created.','id'=>(int)$pdo->lastInsertId()], 201);
    }

    if ($task === 'pay' && method() === 'POST') {
        $creditId = filter_var($data['credit_id'] ?? null, FILTER_VALIDATE_INT);
        $amount = positive_number($data['amount'] ?? null, 'Payment');
        $paymentMethod = trim((string)($data['payment_method'] ?? 'Cash'));
        if (!$creditId) respond(['success'=>false,'message'=>'A valid credit_id is required.'], 422);

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT * FROM store_credits WHERE id=? AND store_id=? FOR UPDATE');
        $stmt->execute([$creditId, $sid]);
        $credit = $stmt->fetch();

        if (!$credit) {
            $pdo->rollBack();
            respond(['success'=>false,'message'=>'Credit record not found.'], 404);
        }
        if ($amount > (float)$credit['balance']) {
            $pdo->rollBack();
            respond(['success'=>false,'message'=>'Payment cannot exceed the outstanding balance.'], 422);
        }

        $newPaid = (float)$credit['amount_paid'] + $amount;
        $newBalance = max(0, (float)$credit['balance'] - $amount);
        $status = $newBalance <= 0 ? 'Paid' : 'Partial';

        $pdo->prepare('INSERT INTO credit_payments (credit_id, amount, payment_method) VALUES (?,?,?)')
            ->execute([$creditId, $amount, $paymentMethod]);
        $pdo->prepare('UPDATE store_credits SET amount_paid=?, balance=?, status=? WHERE id=?')
            ->execute([$newPaid, $newBalance, $status, $creditId]);

        $pdo->prepare("INSERT INTO transactions (store_id,type,amount,category,payment_method,description)
                       VALUES (?,'income',?,'Credit payment',?,?)")
            ->execute([$sid, $amount, $paymentMethod, 'Payment from '.$credit['customer_name']]);

        $account = $pdo->prepare('SELECT id FROM cash_accounts WHERE store_id=? AND type=? LIMIT 1 FOR UPDATE');
        $account->execute([$sid, $paymentMethod]);
        $accountId = $account->fetchColumn();
        if (!$accountId) {
            $pdo->prepare('INSERT INTO cash_accounts (store_id,type,balance) VALUES (?,?,0)')
                ->execute([$sid, $paymentMethod]);
            $accountId = (int)$pdo->lastInsertId();
        }
        $pdo->prepare('UPDATE cash_accounts SET balance=balance+? WHERE id=?')->execute([$amount,$accountId]);

        $pdo->commit();
        respond(['success'=>true,'message'=>'Payment recorded.','balance'=>$newBalance,'status'=>$status]);
    }

    respond(['success'=>false,'message'=>'Unknown action.'], 400);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    respond(['success'=>false,'message'=>'Credit request failed.'], 500);
}
