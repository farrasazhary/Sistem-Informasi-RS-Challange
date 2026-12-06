import pool from '../config/db.js';
import { AppError } from '../utils/errors.js';

/**
 * Mengambil daftar pasien dengan opsi pencarian nama atau nomor rekam medis.
 */
export async function listPatients(search = '', dbPool = pool) {
  const q = `%${search.trim()}%`;
  const [rows] = await dbPool.query(
    `SELECT p.id, p.user_id, p.medical_record_number, p.full_name, p.birth_date, p.gender, p.phone, p.address,
            u.email, p.created_at
     FROM patients p
     LEFT JOIN users u ON u.id = p.user_id
     WHERE p.full_name LIKE ? OR p.medical_record_number LIKE ?
     ORDER BY p.created_at DESC`,
    [q, q]
  );
  return rows;
}

/**
 * Menambahkan data pasien baru (dapat dilakukan dokter/farmasi untuk pasien walk-in).
 */
export async function createPatient(
  { fullName, birthDate = null, gender = 'L', phone = null, address = null },
  dbPool = pool
) {
  if (!fullName || !fullName.trim()) {
    throw new AppError(400, 'Nama lengkap pasien wajib diisi.', 'VALIDATION_ERROR');
  }

  const timestampPart = Date.now().toString().slice(-4);
  const randomPart = Math.floor(10 + Math.random() * 90);
  const mrn = `RM-${timestampPart}${randomPart}`;

  const [result] = await dbPool.query(
    `INSERT INTO patients (medical_record_number, full_name, birth_date, gender, phone, address)
     VALUES (?, ?, ?, ?, ?, ?)`,
    [mrn, fullName.trim(), birthDate || null, gender === 'P' ? 'P' : 'L', phone, address]
  );

  const [rows] = await dbPool.query('SELECT * FROM patients WHERE id = ? LIMIT 1', [result.insertId]);
  return rows[0];
}
