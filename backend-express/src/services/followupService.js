import pool from '../config/db.js';
import { AppError } from '../utils/errors.js';

/**
 * Dokter mengirim permintaan follow up ke farmasi saat obat tidak tersedia atau stok kurang.
 */
export async function createFollowup(
  { doctorId, patientId = null, medicineId, requestedQty, doctorNote = null },
  dbPool = pool
) {
  const qty = Number(requestedQty);
  if (!medicineId || !Number.isInteger(qty) || qty <= 0) {
    throw new AppError(400, 'Obat dan jumlah kebutuhan (> 0) wajib diisi.', 'VALIDATION_ERROR');
  }

  const [medRows] = await dbPool.query(
    'SELECT id, name, stock FROM medicines WHERE id = ? LIMIT 1',
    [medicineId]
  );
  if (medRows.length === 0) {
    throw new AppError(404, 'Obat tidak ditemukan.', 'MEDICINE_NOT_FOUND');
  }

  if (patientId) {
    const [patRows] = await dbPool.query('SELECT id FROM patients WHERE id = ? LIMIT 1', [patientId]);
    if (patRows.length === 0) {
      throw new AppError(404, 'Pasien tidak ditemukan.', 'PATIENT_NOT_FOUND');
    }
  }

  const [result] = await dbPool.query(
    `INSERT INTO stock_followups (doctor_id, patient_id, medicine_id, requested_qty, doctor_note, status)
     VALUES (?, ?, ?, ?, ?, 'menunggu_farmasi')`,
    [doctorId, patientId || null, medicineId, qty, doctorNote]
  );

  const [rows] = await dbPool.query(
    `SELECT sf.*, m.code AS medicine_code, m.name AS medicine_name, m.unit, m.stock AS current_stock,
            p.full_name AS patient_name, p.medical_record_number
     FROM stock_followups sf
     JOIN medicines m ON m.id = sf.medicine_id
     LEFT JOIN patients p ON p.id = sf.patient_id
     WHERE sf.id = ? LIMIT 1`,
    [result.insertId]
  );

  return rows[0];
}

/**
 * Mengambil daftar follow up stok antara dokter dan farmasi.
 */
export async function listFollowups({ role, profileId, status = null }, dbPool = pool) {
  const conditions = [];
  const params = [];

  if (role === 'dokter') {
    conditions.push('sf.doctor_id = ?');
    params.push(profileId);
  }

  if (status) {
    conditions.push('sf.status = ?');
    params.push(status);
  }

  const whereClause = conditions.length > 0 ? `WHERE ${conditions.join(' AND ')}` : '';

  const [rows] = await dbPool.query(
    `SELECT sf.id, sf.doctor_id, sf.patient_id, sf.medicine_id, sf.requested_qty, sf.doctor_note,
            sf.status, sf.pharmacy_note, sf.fulfilled_at, sf.created_at,
            m.code AS medicine_code, m.name AS medicine_name, m.unit, m.stock AS current_stock,
            p.medical_record_number, p.full_name AS patient_name,
            du.name AS doctor_name, d.specialization AS doctor_specialization,
            pu.name AS pharmacist_name
     FROM stock_followups sf
     JOIN medicines m ON m.id = sf.medicine_id
     JOIN doctors d ON d.id = sf.doctor_id
     JOIN users du ON du.id = d.user_id
     LEFT JOIN patients p ON p.id = sf.patient_id
     LEFT JOIN pharmacists ph ON ph.id = sf.handled_by
     LEFT JOIN users pu ON pu.id = ph.user_id
     ${whereClause}
     ORDER BY FIELD(sf.status, 'menunggu_farmasi', 'stok_tersedia', 'sudah_diresepkan', 'dibatalkan'),
              sf.created_at DESC`,
    params
  );

  return rows;
}
