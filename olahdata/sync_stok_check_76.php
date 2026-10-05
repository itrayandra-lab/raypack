<?php
/**
 * Sinkronisasi stok + notes utk Material Check #76 (Production #60, batch 0926 025).
 *
 * 1) Cancel booking "hantu" (Pending, tidak pernah dikonsumsi) utk ingredient yang
 *    ternyata diturunkan manual (ref= batch produksi):
 *    - reserve 2296 : REGREASE ININ     220.5 gr @ stock 17  (BB0626-060B)
 *    - reserve 2785 : SP POLAWAX GP-200 525.0 gr @ stock 1104 (BB0926-020)
 *    -> qty_available += qty ; qty_reserved -= qty ; hapus reserve.
 * 2) Isi notes t_stock_movement manual (ref batch) dengan:
 *    Nama Produk : Inerme Beaute Daylight Glow Sunscreen
 *    No. Batch   : 0926 025
 *    No. PO      : 114/PO-FG/MYK-IMB/VIII/2026 | 115/PO-FG/MYK-IMB/VIII/2026
 *
 * Aman & idempotent: skip bila reserve sudah tidak ada / notes sudah terisi.
 */

require 'koneksi.php';
$db = koneksi();

$CHECK_ID = 76;
$PROD_BATCH = '0926 025';
$RESERVE_IDS = [2296, 2785];

// --- Ambil metadata produksi (produk + batch + PO ter-merge) ---
$prodItem = $db->query(
    "SELECT pi.production_id, pi.batch_no, p.product_id, p.formula_id, p.total_production
     FROM t_production_items pi
     LEFT JOIN t_production p ON p.id = pi.production_id
     WHERE pi.production_id = 60 AND pi.batch_no = '0926 025'
     ORDER BY pi.id LIMIT 1"
)->fetch();

if (!$prodItem) {
    fwrite(STDERR, "Production item (batch 0926 025) tidak ditemukan.\n");
    exit(1);
}

$product = $db->query(
    "SELECT p.name, b.brand_name
     FROM m_products p LEFT JOIN m_brand b ON b.id = p.brand_id
     WHERE p.id = " . (int) $prodItem['product_id']
)->fetch();

$poNumbers = $db->query(
    "SELECT po.po_number
     FROM t_production_po_items ppi
     LEFT JOIN t_purchase_orders po ON po.id = ppi.po_id
     WHERE ppi.production_id = " . (int) $prodItem['production_id'] . "
     ORDER BY ppi.id"
)->fetchAll(PDO::FETCH_COLUMN);

$namaProduk  = trim(($product['brand_name'] ?? '') . ' ' . ($product['name'] ?? '-'));
$batchNo     = $prodItem['batch_no'] ?? '-';
$poJoined    = implode(' | ', array_values(array_filter($poNumbers)));
$noteText    = "Nama Produk : {$namaProduk}\nNo. Batch   : {$batchNo}\nNo. PO      : {$poJoined}";

echo "=== INFO PRODUKSI ===\n";
echo "Produk : {$namaProduk}\n";
echo "Batch  : {$batchNo}\n";
echo "No.PO  : {$poJoined}\n";
echo "Notes  :\n" . $noteText . "\n\n";

// --- SNAPSHOT sebelum (backup json) ---
$snapBefore = [
    'reserves' => $db->query("SELECT * FROM t_stock_reserve WHERE id IN (" . implode(',', $RESERVE_IDS) . ")")->fetchAll(),
    'stocks'   => $db->query("SELECT id, qty_total, qty_available, qty_reserved FROM t_stock WHERE id IN (17, 1104)")->fetchAll(),
    'movements'=> $db->query("SELECT id, notes FROM t_stock_movement WHERE id BETWEEN 4435 AND 4441")->fetchAll(),
];

// --- EKSEKUSI ---
$db->beginTransaction();
try {
    // 1) Cancel booking hantu (per-check: hanya reserve milik check 76)
    $cancelled = [];
    foreach ($RESERVE_IDS as $rid) {
        $r = $db->query("SELECT * FROM t_stock_reserve WHERE id = $rid AND ppic_material_check_id = $CHECK_ID FOR UPDATE")->fetch();
        if (!$r) {
            echo "SKIP reserve #{$rid}: tidak ditemukan / bukan milik check {$CHECK_ID}.\n";
            continue;
        }
        if ($r['status'] !== 'Pending') {
            echo "SKIP reserve #{$rid}: status = {$r['status']} (bukan Pending).\n";
            continue;
        }

        $qty = (float) $r['qty_number'];
        $stock = $db->query("SELECT * FROM t_stock WHERE id = " . (int) $r['stock_id'] . " FOR UPDATE")->fetch();
        if (!$stock) {
            echo "SKIP reserve #{$rid}: stock " . $r['stock_id'] . " tidak ditemukan.\n";
            continue;
        }

        $upd = $db->prepare("UPDATE t_stock SET qty_reserved = qty_reserved - ?, qty_available = qty_available + ?, last_updated = NOW() WHERE id = ?");
        $upd->execute([$qty, $qty, $stock['id']]);

        $del = $db->prepare("DELETE FROM t_stock_reserve WHERE id = ?");
        $del->execute([$rid]);

        $cancelled[] = [
            'reserve_id' => $rid,
            'stock_id'   => $stock['id'],
            'batch'      => $stock['batch_number'],
            'qty'        => $qty,
        ];
    }

    // 2) Isi notes movement manual (ref = batch produksi)
    $updatedNotes = [];
    $movRows = $db->query(
        "SELECT id, converted_qty, reference_no
         FROM t_stock_movement
         WHERE movement_type = 'Keluar'
           AND DATE(transaction_date) = '2026-09-15'
           AND reference_no IN ('{$PROD_BATCH}', '0925 025')
           AND (notes IS NULL OR notes = '')"
    )->fetchAll();

    $updNote = $db->prepare("UPDATE t_stock_movement SET notes = ?, updated_at = NOW() WHERE id = ?");
    foreach ($movRows as $mv) {
        $updNote->execute([$noteText, $mv['id']]);
        $updatedNotes[] = ['movement_id' => $mv['id'], 'ref' => $mv['reference_no'], 'qty' => $mv['converted_qty']];
    }

    $db->commit();
} catch (Exception $e) {
    $db->rollBack();
    fwrite(STDERR, "GAGAL (rollback): " . $e->getMessage() . "\n");
    exit(1);
}

// --- HASIL ---
echo "=== RESULT: CANCEL BOOKING (hantu) ===\n";
if (!$cancelled) echo "Tidak ada yang dicancel.\n";
foreach ($cancelled as $c) {
    printf("  reserve#%-5s stock=%-5s (%-12s) qty=%s gr -> deleted. stok dikembalikan.\n", $c['reserve_id'], $c['stock_id'], $c['batch'], $c['qty']);
}

echo "\n=== RESULT: NOTES MOVEMENT ===\n";
if (!$updatedNotes) echo "Tidak ada movement yang diupdate.\n";
foreach ($updatedNotes as $n) {
    printf("  mov#%-5s ref=%-9s qty=%s gr -> notes terisi.\n", $n['movement_id'], $n['ref'], $n['qty']);
}

echo "\n=== VERIFIKASI SETELAH ===\n";
foreach (['17', '1104'] as $sid) {
    $s = $db->query("SELECT id, batch_number, qty_total, qty_available, qty_reserved FROM t_stock WHERE id = $sid")->fetch();
    printf("stock=%-5s %-14s qty_total=%-12s qty_available=%-12s qty_reserved=%-12s\n", $s['id'], $s['batch_number'], $s['qty_total'], $s['qty_available'], $s['qty_reserved']);
}

echo "\nSisa reserve Pending check 76:\n";
$res = $db->query("SELECT id, stock_id, qty_number, status FROM t_stock_reserve WHERE ppic_material_check_id = $CHECK_ID AND status='Pending'")->fetchAll();
if (!$res) echo "  (kosong)\n";
foreach ($res as $rr) {
    printf("  reserve#%-5s stock=%-5s qty=%s\n", $rr['id'], $rr['stock_id'], $rr['qty_number']);
}

echo "\nNotes movement 4435-4441:\n";
$mov = $db->query("SELECT id, reference_no, notes FROM t_stock_movement WHERE id BETWEEN 4435 AND 4441 ORDER BY id")->fetchAll();
foreach ($mov as $mm) {
    printf("  mov#%-5s ref=%-9s notes='%s'\n", $mm['id'], $mm['reference_no'], str_replace("\n", " | ", $mm['notes'] ?? ''));
}

// --- Simpan snapshot sebelum utk rollback manual bila perlu ---
file_put_contents(__DIR__ . '/output/sync_check_76_snapshot_before.json', json_encode($snapBefore, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "\nSnapshot sebelum disimpan: olahdata/output/sync_check_76_snapshot_before.json\n";