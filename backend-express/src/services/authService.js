import bcrypt from 'bcryptjs';
import jwt from 'jsonwebtoken';
import pool, { withTransaction } from '../config/db.js';
import { AppError } from '../utils/errors.js';

/**
 * Menghasilkan JWT token untuk sesi autentikasi user.
 */
function signAuthToken(payload) {
  return jwt.sign(payload, process.env.JWT_SECRET || 'dev_secret_change_me', {
    expiresIn: process.env.JWT_EXPIRES_IN || '1d',
  });
}

/**
 * Mengambil profil spesifik berdasarkan role user.
 */
async function fetchRoleProfile(conn, userId, role) {
  if (role === 'dokter') {
    const [rows] = await conn.query(
      'SELECT id, str_number, specialization, phone FROM doctors WHERE user_id = ? LIMIT 1',
      [userId]
    );
    return rows[0] || null;
  }
  if (role === 'farmasi') {
    const [rows] = await conn.query(
      'SELECT id, sipa_number, phone FROM pharmacists WHERE user_id = ? LIMIT 1',
      [userId]
    );
    return rows[0] || null;
  }
  if (role === 'pasien') {
    const [rows] = await conn.query(
      'SELECT id, medical_record_number, full_name, birth_date, gender, phone, address FROM patients WHERE user_id = ? LIMIT 1',
      [userId]
    );
    return rows[0] || null;
  }
  return null;
}

/**
 * Autentikasi user dan menghasilkan JWT beserta informasi profil role.
 */
export async function loginUser({ email, password }, dbPool = pool) {
  if (!email || !password) {
    throw new AppError(400, 'Email dan password wajib diisi.', 'VALIDATION_ERROR');
  }

  const [users] = await dbPool.query(
    'SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1',
    [email.trim().toLowerCase()]
  );

  const user = users[0];
  if (!user) {
    throw new AppError(401, 'Email atau password salah.', 'INVALID_CREDENTIALS');
  }

  const validPassword = await bcrypt.compare(password, user.password_hash);
  if (!validPassword) {
    throw new AppError(401, 'Email atau password salah.', 'INVALID_CREDENTIALS');
  }

  const profile = await fetchRoleProfile(dbPool, user.id, user.role);
  if (!profile) {
    throw new AppError(403, 'Profil role belum terdaftar untuk akun ini.', 'PROFILE_NOT_FOUND');
  }

  const payload = {
    userId: user.id,
    name: user.name,
    email: user.email,
    role: user.role,
    profileId: profile.id,
  };

  const token = signAuthToken(payload);

  return {
    token,
    user: {
      ...payload,
      profile,
    },
  };
}

/**
 * Registrasi akun pasien baru sekaligus membuat nomor rekam medis.
 */
export async function registerPatient(
  { name, email, password, birthDate, gender = 'L', phone = null, address = null },
  runTx = withTransaction
) {
  if (!name || !email || !password) {
    throw new AppError(400, 'Nama, email, dan password wajib diisi.', 'VALIDATION_ERROR');
  }
  if (password.length < 6) {
    throw new AppError(400, 'Password minimal 6 karakter.', 'VALIDATION_ERROR');
  }

  const normalizedEmail = email.trim().toLowerCase();
  const passwordHash = await bcrypt.hash(password, 10);

  return runTx(async (conn) => {
    const [existing] = await conn.query('SELECT id FROM users WHERE email = ? LIMIT 1', [
      normalizedEmail,
    ]);
    if (existing.length > 0) {
      throw new AppError(409, 'Email sudah terdaftar.', 'EMAIL_EXISTS');
    }

    const [userResult] = await conn.query(
      'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)',
      [name.trim(), normalizedEmail, passwordHash, 'pasien']
    );
    const userId = userResult.insertId;

    const mrn = `RM-${String(userId).padStart(4, '0')}${Math.floor(10 + Math.random() * 90)}`;
    const [patientResult] = await conn.query(
      `INSERT INTO patients (user_id, medical_record_number, full_name, birth_date, gender, phone, address)
       VALUES (?, ?, ?, ?, ?, ?, ?)`,
      [userId, mrn, name.trim(), birthDate || null, gender === 'P' ? 'P' : 'L', phone, address]
    );

    const profile = {
      id: patientResult.insertId,
      medical_record_number: mrn,
      full_name: name.trim(),
      birth_date: birthDate || null,
      gender: gender === 'P' ? 'P' : 'L',
      phone,
      address,
    };

    const payload = {
      userId,
      name: name.trim(),
      email: normalizedEmail,
      role: 'pasien',
      profileId: profile.id,
    };

    const token = signAuthToken(payload);

    return {
      token,
      user: {
        ...payload,
        profile,
      },
    };
  });
}

/**
 * Mengambil detail user & profil saat ini.
 */
export async function getCurrentUser(user, dbPool = pool) {
  const [users] = await dbPool.query(
    'SELECT id, name, email, role, created_at FROM users WHERE id = ? LIMIT 1',
    [user.userId]
  );
  const account = users[0];
  if (!account) {
    throw new AppError(404, 'Akun tidak ditemukan.', 'USER_NOT_FOUND');
  }
  const profile = await fetchRoleProfile(dbPool, account.id, account.role);
  return {
    userId: account.id,
    name: account.name,
    email: account.email,
    role: account.role,
    profileId: profile?.id || null,
    profile,
  };
}
