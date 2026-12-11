<?php
require_once __DIR__ . '/config.php';
require_login();

try {
    $pdo = db();
    $sid = store_id();
    $task = action();
    $data = input();

    if ($task === 'list') {
        $stmt = $pdo->prepare('SELECT id,name,category,sku,cost_price,selling_price,stock_quantity,reorder_level,status,created_at
                               FROM products WHERE store_id=? ORDER BY name');
        $stmt->execute([$sid]);
        respond(['success'=>true,'products'=>$stmt->fetchAll()]);
    }

    if ($task === 'create' && method() === 'POST') {
        $name = trim((string)($data['name'] ?? ''));
        $category = trim((string)($data['category'] ?? ''));
        $sku = trim((string)($data['sku'] ?? ''));
        $cost = (float)($data['cost_price'] ?? 0);
        $selling = (float)($data['selling_price'] ?? 0);
        $stock = nonnegative_int($data['stock_quantity'] ?? 0, 'Stock quantity');
        $reorder = nonnegative_int($data['reorder_level'] ?? 5, 'Reorder level');

        if ($name === '' || $cost < 0 || $selling < 0) {
            respond(['success'=>false,'message'=>'Product name is required and prices cannot be negative.'], 422);
        }
        $stmt = $pdo->prepare('INSERT INTO products
            (store_id,name,category,sku,cost_price,selling_price,stock_quantity,reorder_level)
            VALUES (?,?,?,?,?,?,?,?)');
        $stmt->execute([$sid,$name,$category,$sku ?: null,$cost,$selling,$stock,$reorder]);
        respond(['success'=>true,'message'=>'Product added.','id'=>(int)$pdo->lastInsertId()], 201);
    }

    if ($task === 'update' && method() === 'POST') {
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !ensure_same_store($pdo,'products','id',$id,$sid)) {
            respond(['success'=>false,'message'=>'Product not found.'], 404);
        }
        $name = trim((string)($data['name'] ?? ''));
        $category = trim((string)($data['category'] ?? ''));
        $sku = trim((string)($data['sku'] ?? ''));
        $cost = (float)($data['cost_price'] ?? 0);
        $selling = (float)($data['selling_price'] ?? 0);
        $stock = nonnegative_int($data['stock_quantity'] ?? 0, 'Stock quantity');
        $reorder = nonnegative_int($data['reorder_level'] ?? 5, 'Reorder level');
        if ($name === '' || $cost < 0 || $selling < 0) {
            respond(['success'=>false,'message'=>'Invalid product details.'], 422);
        }
        $stmt = $pdo->prepare('UPDATE products SET name=?,category=?,sku=?,cost_price=?,selling_price=?,
                               stock_quantity=?,reorder_level=? WHERE id=? AND store_id=?');
        $stmt->execute([$name,$category,$sku ?: null,$cost,$selling,$stock,$reorder,$id,$sid]);
        respond(['success'=>true,'message'=>'Product updated.']);
    }

    if ($task === 'delete' && method() === 'POST') {
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || !ensure_same_store($pdo,'products','id',$id,$sid)) {
            respond(['success'=>false,'message'=>'Product not found.'], 404);
        }
        $pdo->prepare("UPDATE products SET status='archived' WHERE id=? AND store_id=?")->execute([$id,$sid]);
        respond(['success'=>true,'message'=>'Product archived.']);
    }

    respond(['success'=>false,'message'=>'Unknown action.'], 400);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $msg = $e->getCode() === '23000' ? 'That SKU already exists in this store.' : 'Inventory request failed.';
    respond(['success'=>false,'message'=>$msg], 500);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(['success'=>false,'message'=>'Inventory request failed.'], 500);
}
