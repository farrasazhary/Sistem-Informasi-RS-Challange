import pool, { withTransaction } from '../config/db.js';
import { AppError } from '../utils/errors.js';

/**
 * Menggabungkan kebutuhan kuantitas per medicine_id untuk validasi stok yang akurat.
 */
export function aggregateRequestedQuantities(items) {
  const totals = new Map();
  for (const item of items) {
    const medId = Number(item.medicineId);
    totals.set(medId, (totals.get(medId) || 0) + Number(item.quantity));
  }
  return totals;
}

function validatePrescriptionInput({ patientId, diagnosis, items }) {
  if (!patientId || !diagnosis?.trim()) {
    throw new AppError(400, 'Pasien dan diagnosa wajib diisi.', 'VALIDATION_ERROR');
  }
  if (!Array.isArray(items) || items.length === 0) {
    throw new AppError(400, 'Minimal harus ada 1 item obat dalam resep.', 'VALIDATION_ERROR');
  }

  for (const item of items) {
    const qty = Number(item.quantity);
    if (!item.medicineId || !Number.isInteger(qty) || qty <= 0) {
      throw new AppError(400, 'Setiap obat harus memiliki jumlah bulat > 0.', 'VALIDATION_ERROR');
    }
    if (!item.dosage?.trim()) {
      throw new AppError(400, 'Aturan pakai / dosis obat wajib diisi.', 'VALIDATION_ERROR');
    }
  }
}

async function lockAndVerifyMedicines(conn, items) {
  const totalsMap = aggregateRequestedQuantities(items);
  const medicineIds = Array.from(totalsMap.keys()).sort((a, b) => a - b);

  // Lock berurutan berdasarkan ID untuk mencegah deadlock transaksi
  const [lockedMedicines] = await conn.query(
    'SELECT id, code, name, unit, stock FROM medicines WHERE id IN (?) ORDER BY id ASC FOR UPDATE',
    [medicineIds]
  );

  const medicineById = new Map(lockedMedicines.map((m) => [Number(m.id), m]));
  const shortages = [];

  for (const [medId, requiredQty] of totalsMap.entries()) {
    const med = medicineById.get(medId);
    if (!med) {
      throw new AppError(404, `Obat dengan ID ${medId} tidak ditemukan.`, 'MEDICINE_NOT_FOUND');
    }
    const availableStock = Number(med.stock);
    if (availableStock < requiredQty) {
      shortages.push({
        medicine_id: med.id,
        medicine_code: med.code,
        medicine_name: med.name,
        unit: med.unit,
        available_stock: availableStock,
        requested_quantity: requiredQty,
        shortage_quantity: requiredQty - availableStock,
      });
    }
  }

  if (shortages.length > 0) {
    throw new AppError(
      409,
      'Stok obat tidak mencukupi. Lakukan follow up ke farmasi untuk penambahan stok.',
      'INSUFFICIENT_STOCK',
      { shortages }
    );
  }

  return medicineById;
}

async function saveItemsAndDeductStock(conn, { prescriptionId, rxCode, items, medicineById, actorUserId }) {
  for (const item of items) {
    const medId = Number(item.medicineId);
    const qty = Number(item.quantity);
    const med = medicineById.get(medId);
    const stockBefore = Number(med.stock);
    const stockAfter = stockBefore - qty;
    med.stock = stockAfter;

    await conn.query(
      `INSERT INTO prescription_items (prescription_id, medicine_id, quantity, dosage, notes)
       VALUES (?, ?, ?, ?, ?)`,
      [prescriptionId, medId, qty, item.dosage.trim(), item.notes || null]
    );

    await conn.query('UPDATE medicines SET stock = ? WHERE id = ?', [stockAfter, medId]);

    await conn.query(
      `INSERT INTO stock_movements (medicine_id, type, quantity, stock_before, stock_after, reference_type, reference_id, actor_user_id, notes)
       VALUES (?, 'keluar', ?, ?, ?, 'prescription', ?, ?, ?)`,
      [medId, qty, stockBefore, stockAfter, prescriptionId, actorUserId, `Resep ${rxCode}`]
    );
  }
}

/**
 * Membuat resep baru oleh dokter secara atomik.
 * Jika ada obat yang stoknya kurang/habis, mengembalikan 409 INSUFFICIENT_STOCK.
 */
export async function createPrescription(
  { doctorId, actorUserId, patientId, diagnosis, notes = null, items = [], followupId = null },
  runTx = withTransaction
) {
  validatePrescriptionInput({ patientId, diagnosis, items });

  return runTx(async (conn) => {
    const [patientRows] = await conn.query(
      'SELECT id, full_name, medical_record_number FROM patients WHERE id = ? LIMIT 1',
      [patientId]
    );
    if (patientRows.length === 0) {
      throw new AppError(404, 'Data pasien tidak ditemukan.', 'PATIENT_NOT_FOUND');
    }

    const medicineById = await lockAndVerifyMedicines(conn, items);
    const rxCode = `RX-${new Date().toISOString().slice(0, 10).replace(/-/g, '')}-${Math.floor(
      1000 + Math.random() * 9000
    )}`;

    const [rxResult] = await conn.query(
      `INSERT INTO prescriptions (prescription_code, doctor_id, patient_id, diagnosis, notes, status)
       VALUES (?, ?, ?, ?, ?, 'siap_diambil')`,
      [rxCode, doctorId, patientId, diagnosis.trim(), notes]
    );
    const prescriptionId = rxResult.insertId;

    await saveItemsAndDeductStock(conn, {
      prescriptionId,
      rxCode,
      items,
      medicineById,
      actorUserId,
    });

    if (followupId) {
      await conn.query(
        `UPDATE stock_followups
         SET status = 'sudah_diresepkan'
         WHERE id = ? AND doctor_id = ? AND status IN ('menunggu_farmasi', 'stok_tersedia')`,
        [followupId, doctorId]
      );
    }

    return {
      id: prescriptionId,
      prescription_code: rxCode,
      status: 'siap_diambil',
      patient: patientRows[0],
      diagnosis: diagnosis.trim(),
      notes,
      items_count: items.length,
    };
  });
}

/**
 * Mengambil daftar resep sesuai hak akses role.
 */
export async function listPrescriptions({ role, profileId, status = null }, dbPool = pool) {
  const conditions = [];
  const params = [];

  if (role === 'dokter') {
    conditions.push('pr.doctor_id = ?');
    params.push(profileId);
  } else if (role === 'pasien') {
    conditions.push('pr.patient_id = ?');
    params.push(profileId);
  }

  if (status) {
    conditions.push('pr.status = ?');
    params.push(status);
  }

  const whereClause = conditions.length > 0 ? `WHERE ${conditions.join(' AND ')}` : '';

  const [prescriptions] = await dbPool.query(
    `SELECT pr.id, pr.prescription_code, pr.diagnosis, pr.notes, pr.status, pr.dispensed_at, pr.created_at,
            p.id AS patient_id, p.medical_record_number, p.full_name AS patient_name,
            du.name AS doctor_name, d.specialization AS doctor_specialization,
            pu.name AS pharmacist_name
     FROM prescriptions pr
     JOIN patients p ON p.id = pr.patient_id
     JOIN doctors d ON d.id = pr.doctor_id
     JOIN users du ON du.id = d.user_id
     LEFT JOIN pharmacists ph ON ph.id = pr.dispensed_by
     LEFT JOIN users pu ON pu.id = ph.user_id
     ${whereClause}
     ORDER BY pr.created_at DESC, pr.id DESC`,
    params
  );

  if (prescriptions.length === 0) {
    return [];
  }

  const rxIds = prescriptions.map((r) => r.id);
  const [items] = await dbPool.query(
    `SELECT pi.id, pi.prescription_id, pi.medicine_id, m.code AS medicine_code, m.name AS medicine_name,
            m.unit, pi.quantity, pi.dosage, pi.notes
     FROM prescription_items pi
     JOIN medicines m ON m.id = pi.medicine_id
     WHERE pi.prescription_id IN (?)
     ORDER BY pi.id ASC`,
    [rxIds]
  );

  const itemsByRx = new Map();
  for (const item of items) {
    const list = itemsByRx.get(item.prescription_id) || [];
    list.push(item);
    itemsByRx.set(item.prescription_id, list);
  }

  return prescriptions.map((rx) => ({
    ...rx,
    items: itemsByRx.get(rx.id) || [],
  }));
}

/**
 * Farmasi menandai resep sudah diserahkan ke pasien.
 */
export async function dispensePrescription({ prescriptionId, pharmacistId }, runTx = withTransaction) {
  return runTx(async (conn) => {
    const [rows] = await conn.query(
      'SELECT id, prescription_code, status FROM prescriptions WHERE id = ? FOR UPDATE',
      [prescriptionId]
    );
    const rx = rows[0];
    if (!rx) {
      throw new AppError(404, 'Resep tidak ditemukan.', 'PRESCRIPTION_NOT_FOUND');
    }
    if (rx.status !== 'siap_diambil') {
      throw new AppError(
        409,
        `Resep dengan status '${rx.status}' tidak dapat diserahkan lagi.`,
        'INVALID_PRESCRIPTION_STATUS'
      );
    }

    await conn.query(
      `UPDATE prescriptions
       SET status = 'selesai', dispensed_by = ?, dispensed_at = NOW()
       WHERE id = ?`,
      [pharmacistId, prescriptionId]
    );

    return {
      id: rx.id,
      prescription_code: rx.prescription_code,
      status: 'selesai',
    };
  });
}
