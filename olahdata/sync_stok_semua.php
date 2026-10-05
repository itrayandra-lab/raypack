<?php
/**
 * SYNC STOK SEMUA MATERIAL CHECK — Penurunan Manual -> Consumed Reserve
 *
 * Mencari semua t_ppic_material_check yang memiliki movement Keluar manual
 * (stock_reserve_id IS NULL, reference_no = batch produksi) dan belum punya
 * reserve Consumed utk ingredient tsb, lalu:
 *  1. Buat reserve 'Consumed' (qty = kebutuhan check per ingredient,
 *     dipecah proporsional per batch sesuai qty fisik movement).
 *  2. LINK movement manual ke reserve (isi stock_reserve_id).
 *  3. TIDAK menyentuh t_stock (fisik sudah keluar duluan via movement).
 *
 * Idempotent: skip ingredient yang sudah punya reserve Consumed utk check tsb.
 *
 * Usage:
 *   php sync_stok_semua.php            -> DRY RUN (hanya simulasi, tidak ubah apa2)
 *   php sync_stok_semua.php --run      -> EKSEKUSI (commit perubahan)
 *
 * Logika identik dengan link_stok_check_76.php dan controller syncStock().
 */

require 'koneksi.php';
$db = koneksi();

$RUN = in_array('--run', $argv);
echo $RUN ? "MODE: EKSEKUSI (--run)\n" : "MODE: DRY-RUN (tambahkan --run utk eksekusi)\n";
echo "=====================================================\n\n";

// ── PO / PRODUCT / UOM utk keterangan reserve ──────────────
$UOM_ID = 3; // gram (pola olahdata check 76)
$REQUESTER_ID = 41; // requester PPIC yg dipakai pola reserve lama

// ── Kumpulkan semua check + production + batch ─────────────
$checks = $db->query("
  SELECT c.id check_id, c.po_id, c.po_item_id, c.formula_id, c.total_produksi,
         c.qty_produksi, c.uom_id,
         po.po_number, poi.product_id, p.name p_name, b.brand_name,
         prod.id prod_id, prod.total_production, pi.id pi_id, pi.batch_no
  FROM t_ppic_material_check c
  LEFT JOIN t_purchase_orders po ON po.id = c.po_id
  LEFT JOIN t_purchase_orders_items poi ON poi.id = c.po_item_id
  LEFT JOIN m_products p ON p.id = poi.product_id
  LEFT JOIN m_brand b ON b.id = p.brand_id
  LEFT JOIN t_production_po_items ppi ON ppi.check_id = c.id
  LEFT JOIN t_production prod ON prod.id = ppi.production_id
  LEFT JOIN t_production_items pi ON pi.production_id = prod.id
  WHERE ppi.check_id IS NOT NULL
  ORDER BY c.id, pi.id
")->fetchAll();

// Group: satu check -> satu baris (ambil batch pertama saja)
$checkMap = [];
foreach ($checks as $ck) {
    if (isset($checkMap[$ck['check_id']])) continue;
    $checkMap[$ck['check_id']] = $ck;
}

// ── Kumpulkan semua movement manual (Keluar, tanpa reserve) ──
//     hanya utk batch yang dipakai check mana pun
$batchList = [];
foreach ($checkMap as $ck) if ($ck['batch_no']) $batchList[] = "'" . addslashes($ck['batch_no']) . "'";
$batchList = array_unique($batchList);
$inBatch = implode(',', $batchList);

if (!$inBatch) die("Tidak ada batch.\n");

$moves = $db->query("
  SELECT m.id, m.reference_no, m.stock_id, m.converted_qty, m.converted_uom_id,
         m.transaction_date, s.batch_number, it.ingredient_master_id AS mid
  FROM t_stock_movement m
  JOIN t_stock s ON s.id = m.stock_id
  LEFT JOIN m_ingredients_technical it ON it.id = s.item_id
  WHERE m.movement_type='Keluar'
    AND m.reference_no IN ($inBatch)
    AND m.stock_reserve_id IS NULL
    AND it.ingredient_master_id IS NOT NULL
  ORDER BY m.reference_no, m.id
")->fetchAll();

$movByBatch = [];
foreach ($moves as $m) $movByBatch[$m['reference_no']][] = $m;

// ── Pre-load kebutuhan per check per ingredient (SUM % per master) ──
$formulaIds = [];
foreach ($checkMap as $ck) if ($ck['formula_id']) $formulaIds[(int)$ck['formula_id']] = 1;
$needByFormula = []; // formula_id -> mid -> need (percent total)
if ($formulaIds) {
    $inF = implode(',', array_keys($formulaIds));
    $fds = $db->query("
      SELECT formula_id, ingredient_master_id, SUM(percentage) total_pct
      FROM t_formula_detail
      WHERE formula_id IN ($inF)
      GROUP BY formula_id, ingredient_master_id
    ")->fetchAll();
    foreach ($fds as $f) {
        $needByFormula[$f['formula_id']][(int)$f['ingredient_master_id']] = (float)$f['total_pct'];
    }
}

// ── Proses per check ───────────────────────────────────────
$summary = [];       // per check => list aksi
$grandCreated = 0;
$grandLinked = 0;
$grandSkippedNoNeed = 0;
$grandSkippedExists = 0;
$grandChecks = 0;

foreach ($checkMap as $ck) {
    $batch = $ck['batch_no'];
    if (!$batch) continue;
    $mv = $movByBatch[$batch] ?? [];
    if (!$mv) continue; // tidak ada movement manual utk batch ini

    $checkId = (int)$ck['check_id'];
    $checkTotal = (float)$ck['total_produksi'];
    $prodTotal = (float)($ck['total_production'] ?? 0);
    $formulaId = (int)$ck['formula_id'];
    $poNumber = $ck['po_number'] ?: '-';
    $productName = $ck['p_name'] ?: '-';
    $productFull = trim(($ck['brand_name'] ?? '') . ' ' . $productName);
    $productId = $ck['product_id'] ? null : (int)$ck['product_id'];

    $needByMid = [];
    if (isset($needByFormula[$formulaId])) {
        foreach ($needByFormula[$formulaId] as $mid => $pct) {
            $needByMid[$mid] = round($pct / 100 * $checkTotal, 3);
        }
    }

    // Group movement oleh ingredient
    $byMid = [];
    foreach ($mv as $m) $byMid[(int)$m['mid']][] = $m;

    $actions = [];
    $created = 0;
    $linked = 0;
    $skipNoNeed = 0;
    $skipExists = 0;

    foreach ($byMid as $mid => $rows) {
        $need = $needByMid[$mid] ?? null;
        if (!$need || $need <= 0) {
            $actions[] = "  SKIP ingredient#$mid: tidak ada di formula (master id beda / dihapus).";
            $skipNoNeed++;
            continue;
        }

        // Cek sudah ada reserve Consumed utk check + ingredient ini?
        $exists = $db->query("SELECT COUNT(*) FROM t_stock_reserve r
          JOIN t_stock s ON s.id = r.stock_id
          JOIN m_ingredients_technical it ON it.id = s.item_id
          WHERE r.ppic_material_check_id = $checkId AND r.status='Consumed'
            AND it.ingredient_master_id = $mid")->fetchColumn();
        if ($exists > 0) {
            $actions[] = "  SKIP ingredient#$mid: sudah ada reserve Consumed utk check ini.";
            $skipExists++;
            continue;
        }

        $manualTotal = 0.0;
        foreach ($rows as $r) $manualTotal += (float)$r['converted_qty'];

        $allocated = 0.0;
        $count = count($rows);
        foreach ($rows as $i => $r) {
            $qty = ($i === $count - 1)
                ? round($need - $allocated, 3)
                : round(((float)$r['converted_qty']) / $manualTotal * $need, 3);
            $allocated += $qty;
            if ($qty <= 0) {
                $actions[] = "  SKIP mov#{$r['id']}: qty alokasi 0.";
                continue;
            }

            if (!$RUN) {
                $actions[] = sprintf("  [PLAN] create reserve (need=%s) + link mov#%s -> stock %s (%s) qty=%s",
                    $need, $r['id'], $r['stock_id'], $r['batch_number'] ?? '-', $qty);
            } else {
                $stmt = $db->prepare("INSERT INTO t_stock_reserve
                  (stock_id, qty_number, original_uom_id, converted_uom_id, original_qty, converted_qty,
                   requester_id, status, reference_no, referensi_product, product_id, ppic_material_check_id,
                   keterangan, created_at, updated_at)
                  VALUES (?, ?, ?, ?, ?, ?, ?, 'Consumed', ?, ?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([
                    $r['stock_id'], $qty, $UOM_ID, $UOM_ID, $qty, $qty,
                    $REQUESTER_ID, $poNumber, $productName, $productId, $checkId,
                    'Booking dari PPIC untuk ' . $productFull,
                ]);
                $rid = (int)$db->lastInsertId();

                $db->prepare("UPDATE t_stock_movement SET stock_reserve_id = ? WHERE id = ?")
                   ->execute([$rid, $r['id']]);

                $actions[] = sprintf("  CREATE reserve#%-6s qty=%-10s + link mov#%-4s (stock %s %s) [PO %s]",
                    $rid, $qty, $r['id'], $r['stock_id'], $r['batch_number'] ?? '-', $poNumber);
                $created++;
                $linked++;
            }
        }
    }

    if ($actions) {
        $grandChecks++;
        $grandCreated += $created;
        $grandLinked += $linked;
        $grandSkippedNoNeed += $skipNoNeed;
        $grandSkippedExists += $skipExists;

        echo "CHECK #$checkId | batch='$batch' | produk=$productFull | PO=$poNumber | total_produksi=$checkTotal | prod_total=$prodTotal\n";
        foreach ($actions as $a) echo "$a\n";
        echo "\n";
        $summary[$checkId] = $actions;
    }
}

echo "=====================================================\n";
echo (!$RUN ? "DRY-RUN" : "EKSEKUSI") . " selesai.\n";
printf("  Check diproses : %d\n", $grandChecks);
printf("  Reserve dibuat : %d\n", $grandCreated);
printf("  Movement linked: %d\n", $grandLinked);
printf("  Skip (no need) : %d ingredient\n", $grandSkippedNoNeed);
printf("  Skip (exists)  : %d ingredient\n", $grandSkippedExists);
echo (!$RUN ? "\nJalankan: php sync_stok_semua.php --run\n" : "\nOK.\n");