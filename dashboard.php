<?php
require_once __DIR__ . '/config.php';
require_login();

try {
    $pdo = db();
    $sid = store_id();

    $stmt = $pdo->prepare("SELECT
        COALESCE(SUM(CASE WHEN type='income' AND DATE(transaction_date)=CURDATE() THEN amount ELSE 0 END),0) AS today_income,
        COALESCE(SUM(CASE WHEN type='expense' AND DATE(transaction_date)=CURDATE() THEN amount ELSE 0 END),0) AS today_expense,
        COUNT(CASE WHEN DATE(transaction_date)=CURDATE() THEN 1 END) AS today_transactions
        FROM transactions WHERE store_id=?");
    $stmt->execute([$sid]);
    $summary = $stmt->fetch();
    $summary['today_net_cashflow'] = (float)$summary['today_income'] - (float)$summary['today_expense'];

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(balance),0) FROM store_credits WHERE store_id=? AND status <> "Paid"');
    $stmt->execute([$sid]);
    $summary['outstanding_credit'] = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(balance),0) FROM cash_accounts WHERE store_id=?');
    $stmt->execute([$sid]);
    $summary['cash_on_hand_total'] = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE store_id=? AND status="active"');
    $stmt->execute([$sid]);
    $summary['product_count'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(stock_quantity * cost_price),0) FROM products WHERE store_id=? AND status="active"');
    $stmt->execute([$sid]);
    $summary['inventory_asset_value'] = (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(stock_quantity),0) FROM products WHERE store_id=? AND status="active"');
    $stmt->execute([$sid]);
    $summary['total_stock_count'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT id,name,category,stock_quantity,reorder_level
                           FROM products WHERE store_id=? AND status="active"
                           AND stock_quantity <= reorder_level ORDER BY stock_quantity ASC');
    $stmt->execute([$sid]);
    $lowStock = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT id,type,amount,category,payment_method,description,transaction_date
                           FROM transactions WHERE store_id=? ORDER BY transaction_date DESC,id DESC LIMIT 10');
    $stmt->execute([$sid]);
    $recent = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT DATE(transaction_date) AS day,
        SUM(CASE WHEN type='income' THEN amount ELSE 0 END) AS income,
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS expense
        FROM transactions WHERE store_id=? AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
        GROUP BY DATE(transaction_date) ORDER BY day");
    $stmt->execute([$sid]);

    respond(['success'=>true,'summary'=>$summary,'low_stock'=>$lowStock,
             'recent_transactions'=>$recent,'daily_cashflow'=>$stmt->fetchAll()]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(['success'=>false,'message'=>'Dashboard data could not be loaded.'], 500);
}
