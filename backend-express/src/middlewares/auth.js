import jwt from 'jsonwebtoken';
import { AppError } from '../utils/errors.js';

/**
 * Memverifikasi JWT Bearer token pada header Authorization.
 */
export function authenticate(req, _res, next) {
  const authHeader = req.headers.authorization;
  if (!authHeader || !authHeader.startsWith('Bearer ')) {
    return next(new AppError(401, 'Token autentikasi tidak ditemukan.', 'UNAUTHORIZED'));
  }

  const token = authHeader.slice(7).trim();
  try {
    const payload = jwt.verify(token, process.env.JWT_SECRET || 'dev_secret_change_me');
    req.user = payload;
    return next();
  } catch {
    return next(new AppError(401, 'Token tidak valid atau sudah kedaluwarsa.', 'INVALID_TOKEN'));
  }
}

/**
 * Membatasi akses endpoint hanya untuk role tertentu.
 */
export function authorizeRoles(...allowedRoles) {
  return (req, _res, next) => {
    if (!req.user || !allowedRoles.includes(req.user.role)) {
      return next(
        new AppError(403, 'Anda tidak memiliki izin untuk mengakses fitur ini.', 'FORBIDDEN')
      );
    }
    return next();
  };
}
