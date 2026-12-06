import { Router } from 'express';
import { authenticate, authorizeRoles } from '../middlewares/auth.js';
import * as authService from '../services/authService.js';
import * as patientService from '../services/patientService.js';
import * as medicineService from '../services/medicineService.js';
import * as prescriptionService from '../services/prescriptionService.js';
import * as followupService from '../services/followupService.js';

const router = Router();

const asyncHandler = (fn) => (req, res, next) => Promise.resolve(fn(req, res, next)).catch(next);

// Health Check
router.get('/health', (_req, res) => {
  res.json({ success: true, message: 'SIRS Express API berjalan normal.' });
});

// ============================================================================
// AUTHENTICATION
// ============================================================================
router.post(
  '/auth/login',
  asyncHandler(async (req, res) => {
    const result = await authService.loginUser(req.body);
    res.json({ success: true, data: result });
  })
);

router.post(
  '/auth/register-patient',
  asyncHandler(async (req, res) => {
    const result = await authService.registerPatient(req.body);
    res.status(201).json({ success: true, data: result });
  })
);

router.get(
  '/auth/me',
  authenticate,
  asyncHandler(async (req, res) => {
    const user = await authService.getCurrentUser(req.user);
    res.json({ success: true, data: user });
  })
);

// ============================================================================
// PATIENTS (Dokter & Farmasi)
// ============================================================================
router.get(
  '/patients',
  authenticate,
  authorizeRoles('dokter', 'farmasi'),
  asyncHandler(async (req, res) => {
    const patients = await patientService.listPatients(req.query.search || '');
    res.json({ success: true, data: patients });
  })
);

router.post(
  '/patients',
  authenticate,
  authorizeRoles('dokter', 'farmasi'),
  asyncHandler(async (req, res) => {
    const patient = await patientService.createPatient(req.body);
    res.status(201).json({ success: true, data: patient });
  })
);

// ============================================================================
// MEDICINES & STOCK (Semua role bisa melihat daftar obat; Farmasi kelola stok)
// ============================================================================
router.get(
  '/medicines',
  authenticate,
  asyncHandler(async (req, res) => {
    const medicines = await medicineService.listMedicines(req.query.search || '');
    res.json({ success: true, data: medicines });
  })
);

router.post(
  '/medicines',
  authenticate,
  authorizeRoles('farmasi'),
  asyncHandler(async (req, res) => {
    const medicine = await medicineService.createMedicine(req.body);
    res.status(201).json({ success: true, data: medicine });
  })
);

router.patch(
  '/medicines/:id/restock',
  authenticate,
  authorizeRoles('farmasi'),
  asyncHandler(async (req, res) => {
    const result = await medicineService.restockMedicine({
      medicineId: Number(req.params.id),
      quantity: req.body.quantity,
      actorUserId: req.user.userId,
      pharmacistId: req.user.profileId,
      notes: req.body.notes || 'Restock oleh farmasi',
    });
    res.json({
      success: true,
      message: 'Stok obat berhasil ditambahkan.',
      data: result,
    });
  })
);

router.get(
  '/stock-movements',
  authenticate,
  authorizeRoles('farmasi', 'dokter'),
  asyncHandler(async (req, res) => {
    const movements = await medicineService.listStockMovements(req.query.limit || 50);
    res.json({ success: true, data: movements });
  })
);

// ============================================================================
// PRESCRIPTIONS (Dokter buat resep, Farmasi serahkan, Pasien lihat miliknya)
// ============================================================================
router.get(
  '/prescriptions',
  authenticate,
  asyncHandler(async (req, res) => {
    const prescriptions = await prescriptionService.listPrescriptions({
      role: req.user.role,
      profileId: req.user.profileId,
      status: req.query.status || null,
    });
    res.json({ success: true, data: prescriptions });
  })
);

router.post(
  '/prescriptions',
  authenticate,
  authorizeRoles('dokter'),
  asyncHandler(async (req, res) => {
    const prescription = await prescriptionService.createPrescription({
      doctorId: req.user.profileId,
      actorUserId: req.user.userId,
      patientId: req.body.patientId,
      diagnosis: req.body.diagnosis,
      notes: req.body.notes || null,
      items: req.body.items || [],
      followupId: req.body.followupId || null,
    });
    res.status(201).json({
      success: true,
      message: 'Resep berhasil dibuat dan dikirim ke farmasi.',
      data: prescription,
    });
  })
);

router.patch(
  '/prescriptions/:id/dispense',
  authenticate,
  authorizeRoles('farmasi'),
  asyncHandler(async (req, res) => {
    const result = await prescriptionService.dispensePrescription({
      prescriptionId: Number(req.params.id),
      pharmacistId: req.user.profileId,
    });
    res.json({
      success: true,
      message: 'Obat berhasil diserahkan ke pasien.',
      data: result,
    });
  })
);

// ============================================================================
// FOLLOW UPS (Dokter -> Farmasi saat stok kosong/kurang)
// ============================================================================
router.get(
  '/followups',
  authenticate,
  authorizeRoles('dokter', 'farmasi'),
  asyncHandler(async (req, res) => {
    const followups = await followupService.listFollowups({
      role: req.user.role,
      profileId: req.user.profileId,
      status: req.query.status || null,
    });
    res.json({ success: true, data: followups });
  })
);

router.post(
  '/followups',
  authenticate,
  authorizeRoles('dokter'),
  asyncHandler(async (req, res) => {
    const followup = await followupService.createFollowup({
      doctorId: req.user.profileId,
      patientId: req.body.patientId || null,
      medicineId: req.body.medicineId,
      requestedQty: req.body.requestedQty,
      doctorNote: req.body.doctorNote || null,
    });
    res.status(201).json({
      success: true,
      message: 'Follow up permintaan stok berhasil dikirim ke farmasi.',
      data: followup,
    });
  })
);

export default router;
