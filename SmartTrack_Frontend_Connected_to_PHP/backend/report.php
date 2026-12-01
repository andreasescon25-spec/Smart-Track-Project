<?php
require_once __DIR__ . '/config.php';
require_login();

try {
    $pdo = db();
    $sid = store_id();
    $from = $_GET['from'] ?? date('Y-m-01');
    $to = $_GET['to'] ?? date('Y-m-d');

    $validDate = static function($d): bool {
        $dt = DateTime::createFromFormat('Y-m-d', (string)$d);
        return $dt && $dt->format('Y-m-d') === $d;
    };
    if (!$validDate($from) || !$validDate($to) || $from > $to) {
        respond(['success'=>false,'message'=>'Use valid from/to dates in YYYY-MM-DD format.'], 422);
    }

    $stmt = $pdo->prepare("SELECT
        COALESCE(SUM(CASE WHEN type='income' THEN amount ELSE 0 END),0) AS total_income,
        COALESCE(SUM(CASE WHEN type='expense' THEN amount ELSE 0 END),0) AS total_expenses,
        COUNT(*) AS transaction_count
        FROM transactions WHERE store_id=? AND DATE(transaction_date) BETWEEN ? AND ?");
    $stmt->execute([$sid,$from,$to]);
    $summary = $stmt->fetch();
    $summary['net_cashflow'] = (float)$summary['total_income'] - (float)$summary['total_expenses'];

    $stmt = $pdo->prepare("SELECT DATE(transaction_date) AS day,
        SUM(CASE WHEN type='income' THEN amount ELSE 0 END) AS income,
        SUM(CASE WHEN type='expense' THEN amount ELSE 0 END) AS expenses
        FROM transactions WHERE store_id=? AND DATE(transaction_date) BETWEEN ? AND ?
        GROUP BY DATE(transaction_date) ORDER BY day");
    $stmt->execute([$sid,$from,$to]);
    $daily = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT category, SUM(amount) AS total, COUNT(*) AS entries
        FROM transactions WHERE store_id=? AND type='expense' AND DATE(transaction_date) BETWEEN ? AND ?
        GROUP BY category ORDER BY total DESC");
    $stmt->execute([$sid,$from,$to]);
    $expensesByCategory = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(balance),0) FROM store_credits WHERE store_id=? AND status <> "Paid"');
    $stmt->execute([$sid]);
    $summary['outstanding_credit'] = (float)$stmt->fetchColumn();

    respond(['success'=>true,'period'=>['from'=>$from,'to'=>$to],
             'summary'=>$summary,'daily'=>$daily,'expenses_by_category'=>$expensesByCategory]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(['success'=>false,'message'=>'Report could not be generated.'], 500);
}
