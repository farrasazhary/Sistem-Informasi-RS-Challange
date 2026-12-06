-- ============================================================================
-- SIRS Sederhana: Data Awal (Seed)
-- Password default semua akun demo: password123
-- ============================================================================

USE sirs_sederhana;

-- Hash bcrypt untuk 'password123'
SET @PASS_HASH = '$2a$10$bup5fUy9hjxZX4/Hi8V7Y.ok9Wb9kszGfEGAy2RGLWoSGwQWhZwte';

-- 1. Users (1 Dokter, 1 Farmasi, 2 Pasien)
INSERT INTO users (name, email, password_hash, role) VALUES
  ('Farras Azhary', 'dokter@sirs.local', @PASS_HASH, 'dokter'),
  ('Ujang', 'farmasi@sirs.local', @PASS_HASH, 'farmasi'),
  ('Budi Santoso', 'pasien1@sirs.local', @PASS_HASH, 'pasien'),
  ('Citra Dewi', 'pasien2@sirs.local', @PASS_HASH, 'pasien')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- 2. Profil Dokter
INSERT INTO doctors (user_id, str_number, specialization, phone)
SELECT id, 'STR-311100123456', 'Penyakit Dalam', '081211112222'
FROM users WHERE email = 'dokter@sirs.local'
ON DUPLICATE KEY UPDATE specialization = VALUES(specialization);

-- 3. Profil Farmasi
INSERT INTO pharmacists (user_id, sipa_number, phone)
SELECT id, 'SIPA-19920512-001', '081233334444'
FROM users WHERE email = 'farmasi@sirs.local'
ON DUPLICATE KEY UPDATE phone = VALUES(phone);

-- 4. Profil Pasien
INSERT INTO patients (user_id, medical_record_number, full_name, birth_date, gender, phone, address)
SELECT id, 'RM-0001', 'Budi Santoso', '1990-04-15', 'L', '081355556666', 'Jl. Merdeka No. 10, Jakarta'
FROM users WHERE email = 'pasien1@sirs.local'
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);

INSERT INTO patients (user_id, medical_record_number, full_name, birth_date, gender, phone, address)
SELECT id, 'RM-0002', 'Citra Dewi', '1995-09-21', 'P', '081377778888', 'Jl. Sudirman No. 25, Bandung'
FROM users WHERE email = 'pasien2@sirs.local'
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);

-- 5. Master Obat (Sebagian tersedia, sebagian menipis/kosong untuk simulasi follow up)
INSERT INTO medicines (code, name, category, unit, stock, min_stock, price) VALUES
  ('OBT-001', 'Paracetamol 500mg', 'Analgesik & Antipiretik', 'tablet', 120, 20, 1500.00),
  ('OBT-002', 'Amoxicillin 500mg', 'Antibiotik', 'kapsul', 45, 15, 3500.00),
  ('OBT-003', 'Omeprazole 20mg', 'Lambung / Antasida', 'kapsul', 8, 15, 4500.00),
  ('OBT-004', 'Cetirizine 10mg', 'Antihistamin', 'tablet', 0, 15, 2500.00),
  ('OBT-005', 'Azithromycin 500mg', 'Antibiotik', 'tablet', 0, 10, 12000.00),
  ('OBT-006', 'OBH Combi Sirup 100ml', 'Batuk & Flu', 'botol', 25, 10, 18000.00)
ON DUPLICATE KEY UPDATE name = VALUES(name);
