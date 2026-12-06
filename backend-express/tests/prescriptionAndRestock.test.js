import test from 'node:test';
import assert from 'node:assert/strict';
import { createPrescription, dispensePrescription } from '../src/services/prescriptionService.js';
import { restockMedicine } from '../src/services/medicineService.js';

function createFakeTransactionRunner(handlers) {
  const queries = [];
  const conn = {
    async query(sql, params) {
      queries.push({ sql: sql.trim(), params });
      for (const { match, reply } of handlers) {
        if (sql.includes(match)) {
          return typeof reply === 'function' ? reply(params, queries) : reply;
        }
      }
      return [[]];
    },
  };

  const runTx = async (cb) => cb(conn);
  return { runTx, queries };
}

test('createPrescription berhasil memotong stok dan menandai follow up sudah diresepkan', async () => {
  const { runTx, queries } = createFakeTransactionRunner([
    { match: 'FROM patients WHERE id', reply: [[{ id: 1, full_name: 'Budi', medical_record_number: 'RM-0001' }]] },
    { match: 'FROM medicines WHERE id IN', reply: [[{ id: 10, code: 'OBT-001', name: 'Paracetamol', unit: 'tablet', stock: 50 }]] },
    { match: 'INSERT INTO prescriptions', reply: [{ insertId: 99 }] },
    { match: 'INSERT INTO prescription_items', reply: [{ insertId: 1 }] },
    { match: 'UPDATE medicines SET stock', reply: [{ affectedRows: 1 }] },
    { match: 'INSERT INTO stock_movements', reply: [{ insertId: 1 }] },
    { match: 'UPDATE stock_followups', reply: [{ affectedRows: 1 }] },
  ]);

  const result = await createPrescription(
    {
      doctorId: 1,
      actorUserId: 2,
      patientId: 1,
      diagnosis: 'Demam akut',
      items: [{ medicineId: 10, quantity: 12, dosage: '3x1 sesudah makan' }],
      followupId: 7,
    },
    runTx
  );

  assert.equal(result.id, 99);
  assert.equal(result.status, 'siap_diambil');
  assert.ok(queries.some((q) => q.sql.includes('UPDATE medicines SET stock') && q.params[0] === 38));
  assert.ok(queries.some((q) => q.sql.includes("status = 'sudah_diresepkan'") && q.params[0] === 7));
});

test('createPrescription menolak dengan 409 INSUFFICIENT_STOCK jika akumulasi item melebihi stok', async () => {
  const { runTx, queries } = createFakeTransactionRunner([
    { match: 'FROM patients WHERE id', reply: [[{ id: 1, full_name: 'Budi', medical_record_number: 'RM-0001' }]] },
    { match: 'FROM medicines WHERE id IN', reply: [[{ id: 10, code: 'OBT-004', name: 'Cetirizine', unit: 'tablet', stock: 5 }]] },
  ]);

  await assert.rejects(
    () =>
      createPrescription(
        {
          doctorId: 1,
          actorUserId: 2,
          patientId: 1,
          diagnosis: 'Alergi',
          items: [
            { medicineId: 10, quantity: 3, dosage: '1x1 pagi' },
            { medicineId: 10, quantity: 4, dosage: '1x1 malam' },
          ],
        },
        runTx
      ),
    (err) => {
      assert.equal(err.statusCode, 409);
      assert.equal(err.code, 'INSUFFICIENT_STOCK');
      assert.equal(err.details.shortages[0].available_stock, 5);
      assert.equal(err.details.shortages[0].requested_quantity, 7);
      assert.equal(err.details.shortages[0].shortage_quantity, 2);
      return true;
    }
  );

  assert.equal(
    queries.some((q) => q.sql.includes('INSERT INTO prescriptions')),
    false
  );
});

test('restockMedicine menambah stok dan otomatis memenuhi follow up menunggu_farmasi', async () => {
  const { runTx, queries } = createFakeTransactionRunner([
    { match: 'FROM medicines WHERE id = ? FOR UPDATE', reply: [[{ id: 4, code: 'OBT-004', name: 'Cetirizine', unit: 'tablet', stock: 0, min_stock: 15 }]] },
    { match: 'UPDATE medicines SET stock', reply: [{ affectedRows: 1 }] },
    { match: 'INSERT INTO stock_movements', reply: [{ insertId: 1 }] },
    { match: 'FROM stock_followups', reply: [[{ id: 12, requested_qty: 10 }, { id: 13, requested_qty: 20 }]] },
    { match: 'UPDATE stock_followups', reply: [{ affectedRows: 2 }] },
  ]);

  const result = await restockMedicine(
    {
      medicineId: 4,
      quantity: 30,
      actorUserId: 3,
      pharmacistId: 1,
      notes: 'Restock dari gudang utama',
    },
    runTx
  );

  assert.equal(result.medicine.stock, 30);
  assert.equal(result.medicine.availability_status, 'tersedia');
  assert.deepEqual(result.fulfilled_followup_ids, [12, 13]);
  assert.ok(queries.some((q) => q.sql.includes("status = 'stok_tersedia'")));
});

test('dispensePrescription hanya boleh menyerahkan resep berstatus siap_diambil', async () => {
  const { runTx } = createFakeTransactionRunner([
    { match: 'FROM prescriptions WHERE id = ? FOR UPDATE', reply: [[{ id: 5, prescription_code: 'RX-01', status: 'selesai' }]] },
  ]);

  await assert.rejects(
    () => dispensePrescription({ prescriptionId: 5, pharmacistId: 1 }, runTx),
    (err) => err.statusCode === 409 && err.code === 'INVALID_PRESCRIPTION_STATUS'
  );
});
