<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PharmacyController;
use Illuminate\Support\Facades\Route;

// Autentikasi (Login, Registrasi Pasien, Logout)
Route::get('/', [AuthController::class, 'showLogin'])->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'registerPatient'])->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Portal Role Dokter
Route::middleware(['api.auth', 'api.role:dokter'])->prefix('dokter')->name('doctor.')->group(function () {
    Route::get('/', [DoctorController::class, 'dashboard'])->name('dashboard');
    Route::post('/prescriptions', [DoctorController::class, 'storePrescription'])->name('prescriptions.store');
    Route::post('/followups', [DoctorController::class, 'storeFollowup'])->name('followups.store');
});

// Portal Role Farmasi
Route::middleware(['api.auth', 'api.role:farmasi'])->prefix('farmasi')->name('pharmacy.')->group(function () {
    Route::get('/', [PharmacyController::class, 'dashboard'])->name('dashboard');
    Route::post('/medicines', [PharmacyController::class, 'storeMedicine'])->name('medicines.store');
    Route::post('/medicines/{id}/restock', [PharmacyController::class, 'restockMedicine'])->name('medicines.restock');
    Route::post('/prescriptions/{id}/dispense', [PharmacyController::class, 'dispensePrescription'])->name('prescriptions.dispense');
});

// Portal Role Pasien
Route::middleware(['api.auth', 'api.role:pasien'])->prefix('pasien')->name('patient.')->group(function () {
    Route::get('/', [PatientController::class, 'dashboard'])->name('dashboard');
});
