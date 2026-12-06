import pool, { withTransaction } from '../config/db.js';
import { AppError } from '../utils/errors.js';

/**
 * Menentukan status ketersediaan obat berdasarkan stok dan batas minimum.
 */
export function computeAvailabilityStatus(stock, minStock) {
  if (stock <= 0) return 'habis';
  if (stock <= minStock) return 'menipis';
  return 'tersedia';
}

/**
 * Mengambil daftar obat beserta status ketersediaannya.
 */
export async function listMedicines(search = '', dbPool = pool) {
  const q = `%${search.trim()}%`;
  const [rows] = await dbPool.query(
    `SELECT id, code, name, category, unit, stock, min_stock, price, updated_at
     FROM medicines
     WHERE name LIKE ? OR code LIKE ? OR category LIKE ?
     ORDER BY name ASC`,
    [q, q, q]
  );

  return rows.map((item) => ({
    ...item,
    availability_status: computeAvailabilityStatus(item.stock, item.min_stock),
  }));
}

/**
 * Menghasilkan kode obat berurutan otomatis (format OBT-XXX).
 */
async function generateNextMedicineCode(dbPool) {
  const [rows] = await dbPool.query(
    "SELECT COALESCE(MAX(CAST(SUBSTRING(code, 5) AS UNSIGNED)), 0) AS max_num FROM medicines WHERE code REGEXP '^OBT-[0-9]+$'"
  );
  const nextNum = Number(rows[0]?.max_num || 0) + 1;
  return `OBT-${String(nextNum).padStart(3, '0')}`;
}

/**
 * Menambahkan master obat baru oleh role farmasi.
 * Jika kode obat tidak dikirim, kode dibuat otomatis (OBT-XXX).
 */
export async function createMedicine(
  { code = null, name, category, unit = 'tablet', stock = 0, minStock = 10, price = 0 },
  dbPool = pool
) {
  if (!name?.trim() || !category?.trim()) {
    throw new AppError(400, 'Nama dan kategori obat wajib diisi.', 'VALIDATION_ERROR');
  }

  const finalCode = code?.trim()
    ? code.trim().toUpperCase()
    : await generateNextMedicineCode(dbPool);
  const initialStock = Math.max(0, Number(stock) || 0);
  const safeMinStock = Math.max(0, Number(minStock ?? 10));
  const safePrice = Math.max(0, Number(price) || 0);

  const [result] = await dbPool.query(
    `INSERT INTO medicines (code, name, category, unit, stock, min_stock, price)
     VALUES (?, ?, ?, ?, ?, ?, ?)`,
    [finalCode, name.trim(), category.trim(), unit.trim(), initialStock, safeMinStock, safePrice]
  );

  const [rows] = await dbPool.query('SELECT * FROM medicines WHERE id = ? LIMIT 1', [result.insertId]);
  const med = rows[0];
  return {
    ...med,
    availability_status: computeAvailabilityStatus(med.stock, med.min_stock),
  };
}

/**
 * Menambahkan stok obat oleh farmasi, mencatat mutasi stok,
 * dan otomatis memenuhi permintaan follow up dokter yang stoknya kini mencukupi.
 */
export async function restockMedicine(
  { medicineId, quantity, actorUserId, pharmacistId, notes = 'Restock oleh farmasi' },
  runTx = withTransaction
) {
  const addQty = Number(quantity);
  if (!Number.isInteger(addQty) || addQty <= 0) {
    throw new AppError(400, 'Jumlah restock harus bilangan bulat lebih dari 0.', 'VALIDATION_ERROR');
  }

  return runTx(async (conn) => {
    const [medRows] = await conn.query(
      'SELECT id, code, name, unit, stock, min_stock FROM medicines WHERE id = ? FOR UPDATE',
      [medicineId]
    );
    const medicine = medRows[0];
    if (!medicine) {
      throw new AppError(404, 'Obat tidak ditemukan.', 'MEDICINE_NOT_FOUND');
    }

    const stockBefore = Number(medicine.stock);
    const stockAfter = stockBefore + addQty;

    await conn.query('UPDATE medicines SET stock = ? WHERE id = ?', [stockAfter, medicineId]);

    await conn.query(
      `INSERT INTO stock_movements (medicine_id, type, quantity, stock_before, stock_after, reference_type, reference_id, actor_user_id, notes)
       VALUES (?, 'masuk', ?, ?, ?, 'restock', NULL, ?, ?)`,
      [medicineId, addQty, stockBefore, stockAfter, actorUserId, notes]
    );

    const [pendingFollowups] = await conn.query(
      `SELECT id, requested_qty FROM stock_followups
       WHERE medicine_id = ? AND status = 'menunggu_farmasi' AND requested_qty <= ?`,
      [medicineId, stockAfter]
    );

    const fulfilledFollowupIds = pendingFollowups.map((f) => f.id);
    if (fulfilledFollowupIds.length > 0) {
      await conn.query(
        `UPDATE stock_followups
         SET status = 'stok_tersedia', handled_by = ?, pharmacy_note = ?, fulfilled_at = NOW()
         WHERE id IN (?)`,
        [pharmacistId, notes, fulfilledFollowupIds]
      );
    }

    return {
      medicine: {
        ...medicine,
        stock: stockAfter,
        availability_status: computeAvailabilityStatus(stockAfter, medicine.min_stock),
      },
      added_quantity: addQty,
      fulfilled_followup_ids: fulfilledFollowupIds,
    };
  });
}

/**
 * Mengambil riwayat mutasi stok obat terbaru.
 */
export async function listStockMovements(limit = 50, dbPool = pool) {
  const safeLimit = Math.min(200, Math.max(1, Number(limit) || 50));
  const [rows] = await dbPool.query(
    `SELECT sm.id, sm.medicine_id, m.code AS medicine_code, m.name AS medicine_name, m.unit,
            sm.type, sm.quantity, sm.stock_before, sm.stock_after, sm.reference_type, sm.reference_id,
            sm.notes, u.name AS actor_name, sm.created_at
     FROM stock_movements sm
     JOIN medicines m ON m.id = sm.medicine_id
     JOIN users u ON u.id = sm.actor_user_id
     ORDER BY sm.created_at DESC, sm.id DESC
     LIMIT ?`,
    [safeLimit]
  );
  return rows;
}
