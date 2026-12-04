import { createHmac, timingSafeEqual } from 'node:crypto';
import { neon } from '@neondatabase/serverless';

const COOKIE_NAME = 'kasrt_admin';
const SESSION_SECONDS = 60 * 60 * 24 * 7;

function json(res, status, data) {
  res.statusCode = status;
  res.setHeader('Content-Type', 'application/json; charset=utf-8');
  res.setHeader('Cache-Control', 'no-store');
  res.end(JSON.stringify(data));
}

function bodyOf(req) {
  if (req.body && typeof req.body === 'object') return req.body;
  if (typeof req.body === 'string') {
    try { return JSON.parse(req.body); } catch { return {}; }
  }
  return {};
}

function adminPassword() {
  return process.env.ADMIN_PASSWORD || '';
}

function signature(expiry, secret) {
  return createHmac('sha256', secret).update(expiry).digest('base64url');
}

function hasAdminSession(req) {
  const secret = adminPassword();
  if (!secret) return false;
  const cookies = (req.headers.cookie || '').split(';').map(part => part.trim());
  const value = cookies.find(part => part.startsWith(`${COOKIE_NAME}=`))?.slice(COOKIE_NAME.length + 1);
  if (!value) return false;
  const [expiry, suppliedSignature] = value.split('.');
  if (!expiry || !suppliedSignature || Number(expiry) < Math.floor(Date.now() / 1000)) return false;
  const expected = signature(expiry, secret);
  const suppliedBuffer = Buffer.from(suppliedSignature);
  const expectedBuffer = Buffer.from(expected);
  return suppliedBuffer.length === expectedBuffer.length && timingSafeEqual(suppliedBuffer, expectedBuffer);
}

function validRecord(input) {
  const date = String(input.date || '');
  const type = input.type;
  const amount = Number(input.amount);
  const description = String(input.description || '').trim();
  const parsedDate = /^\d{4}-\d{2}-\d{2}$/.test(date) ? new Date(`${date}T00:00:00.000Z`) : null;

  if (!parsedDate || Number.isNaN(parsedDate.getTime()) || parsedDate.toISOString().slice(0, 10) !== date) {
    return { error: 'Tanggal tidak valid.' };
  }
  if (!['income', 'expense'].includes(type)) return { error: 'Jenis transaksi tidak valid.' };
  if (!Number.isSafeInteger(amount) || amount < 1) return { error: 'Jumlah harus berupa bilangan bulat positif.' };
  if (!description || description.length > 180) return { error: 'Keterangan wajib diisi dan maksimal 180 karakter.' };
  return { record: { date, type, amount, description } };
}

async function database() {
  const connectionString = process.env.DATABASE_URL;
  if (!connectionString) throw new Error('DATABASE_URL belum diatur pada Vercel.');
  return neon(connectionString);
}

function adminCookie(req, expiry, secret) {
  const secure = process.env.VERCEL === '1' || req.headers['x-forwarded-proto'] === 'https';
  return `${COOKIE_NAME}=${expiry}.${signature(expiry, secret)}; Path=/; HttpOnly; SameSite=Strict; Max-Age=${SESSION_SECONDS}${secure ? '; Secure' : ''}`;
}

export default async function handler(req, res) {
  const method = req.method || 'GET';
  const url = new URL(req.url || '/', 'https://vercel.invalid');
  const action = url.searchParams.get('action');

  if (method === 'POST' && action === 'login') {
    const secret = adminPassword();
    if (!secret) return json(res, 503, { error: 'ADMIN_PASSWORD belum diatur pada Vercel.' });
    const password = String(bodyOf(req).password || '');
    const supplied = Buffer.from(password);
    const expected = Buffer.from(secret);
    if (supplied.length !== expected.length || !timingSafeEqual(supplied, expected)) {
      return json(res, 401, { error: 'Kata sandi admin salah.' });
    }
    const expiry = String(Math.floor(Date.now() / 1000) + SESSION_SECONDS);
    res.setHeader('Set-Cookie', adminCookie(req, expiry, secret));
    return json(res, 200, { success: true });
  }

  if (!['GET', 'POST', 'PUT', 'DELETE'].includes(method)) {
    res.setHeader('Allow', 'GET, POST, PUT, DELETE');
    return json(res, 405, { error: 'Metode request tidak didukung.' });
  }
  if (method !== 'GET' && !hasAdminSession(req)) {
    return json(res, 401, { error: 'Masuk sebagai admin untuk mengubah transaksi.' });
  }

  try {
    const sql = await database();
    if (method === 'GET') {
      const rows = await sql`SELECT id::text AS id, tanggal::text AS date, jenis AS type, jumlah::text AS amount, keterangan AS description FROM transaksi ORDER BY tanggal DESC, id DESC`;
      return json(res, 200, { transactions: rows.map(row => ({ ...row, amount: Number(row.amount) })) });
    }

    if (method === 'POST' || method === 'PUT') {
      const { record, error } = validRecord(bodyOf(req));
      if (error) return json(res, 422, { error });
      if (method === 'POST') {
        const [created] = await sql`INSERT INTO transaksi (tanggal, jenis, jumlah, keterangan)
          VALUES (${record.date}, ${record.type}, ${record.amount}, ${record.description})
          RETURNING id::text AS id, tanggal::text AS date, jenis AS type, jumlah::text AS amount, keterangan AS description`;
        return json(res, 201, { transaction: { ...created, amount: Number(created.amount) } });
      }

      const id = url.searchParams.get('id') || '';
      if (!/^\d+$/.test(id) || id === '0') return json(res, 400, { error: 'ID transaksi tidak valid.' });
      const [updated] = await sql`UPDATE transaksi SET tanggal=${record.date}, jenis=${record.type}, jumlah=${record.amount}, keterangan=${record.description}, diperbarui_pada=CURRENT_TIMESTAMP
        WHERE id=${id}::bigint
        RETURNING id::text AS id, tanggal::text AS date, jenis AS type, jumlah::text AS amount, keterangan AS description`;
      if (!updated) return json(res, 404, { error: 'Transaksi tidak ditemukan.' });
      return json(res, 200, { transaction: { ...updated, amount: Number(updated.amount) } });
    }

    const id = url.searchParams.get('id') || '';
    if (!/^\d+$/.test(id) || id === '0') return json(res, 400, { error: 'ID transaksi tidak valid.' });
    const [deleted] = await sql`DELETE FROM transaksi WHERE id=${id}::bigint RETURNING id`;
    if (!deleted) return json(res, 404, { error: 'Transaksi tidak ditemukan.' });
    return json(res, 200, { success: true });
  } catch (error) {
    console.error('Vercel API error:', error);
    const message = error.message === 'DATABASE_URL belum diatur pada Vercel.'
      ? error.message
      : 'Tidak dapat mengakses database. Periksa DATABASE_URL dan koneksi Neon.';
    return json(res, 500, { error: message });
  }
}
