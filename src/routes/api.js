const { createHash } = require('crypto');
const { getPool } = require('../lib/db');
const { json, readBody } = require('../lib/http');
const {
  createSession,
  getSession,
  destroySession,
  setSessionCookie,
  clearSessionCookie
} = require('../lib/session');
const { makePdfBuffer } = require('../lib/pdf');

function md5(value) {
  return createHash('md5').update(value).digest('hex');
}

async function getConfig() {
  const pool = getPool();
  const [rows] = await pool.query('SELECT * FROM configuracion WHERE id = 1 LIMIT 1');
  return rows[0] || null;
}

async function generarCodigo() {
  const pool = getPool();
  while (true) {
    const codigo = String(Math.floor(10000000 + Math.random() * 90000000));
    const [rows] = await pool.query('SELECT COUNT(*) AS c FROM boletas WHERE codigo = ?', [codigo]);
    if (!rows[0].c) return codigo;
  }
}

async function generarNumeroSerie() {
  const pool = getPool();
  const [rows] = await pool.query('SELECT numero_serie FROM boletas ORDER BY id DESC LIMIT 1');
  const last = rows[0]?.numero_serie;
  if (!last) return 'A001';

  let letra = last[0];
  let num = Number(last.slice(1));

  if (num >= 999) {
    letra = String.fromCharCode(letra.charCodeAt(0) + 1);
    num = 1;
  } else {
    num += 1;
  }

  return `${letra}${String(num).padStart(3, '0')}`;
}

function requireSession(req, res) {
  const session = getSession(req);
  if (!session) {
    json(res, 401, { error: 'No autenticado' });
    return null;
  }
  return session;
}

function requireAdmin(req, res) {
  const session = requireSession(req, res);
  if (!session) return null;
  if (session.user.rol !== 'admin') {
    json(res, 403, { error: 'Acceso solo para admin' });
    return null;
  }
  return session;
}

function safeFilter(raw) {
  if (raw === 'pendientes') return 'pendientes';
  if (raw === 'pagadas') return 'pagadas';
  return 'todas';
}

async function handleApi(req, res, pathname, searchParams) {
  const pool = getPool();

  if (req.method === 'GET' && pathname === '/api/health') {
    json(res, 200, { ok: true });
    return true;
  }

  if (req.method === 'GET' && pathname === '/api/session') {
    const session = getSession(req);
    json(res, 200, { user: session ? session.user : null });
    return true;
  }

  if (req.method === 'POST' && pathname === '/api/login') {
    try {
      const body = await readBody(req);
      const email = String(body.email || '').trim();
      const password = String(body.password || '').trim();

      if (!email || !password) {
        json(res, 400, { error: 'Completa todos los campos' });
        return true;
      }

      const [rows] = await pool.query(
        'SELECT id, nombre, email, rol FROM users WHERE email = ? AND password = ? LIMIT 1',
        [email, md5(password)]
      );

      const user = rows[0];
      if (!user) {
        json(res, 401, { error: 'Correo o contrasena incorrectos' });
        return true;
      }

      const sid = createSession(user);
      setSessionCookie(res, sid);
      json(res, 200, { user, redirect: user.rol === 'admin' ? '/admin/dashboard.html' : '/consulta.html' });
      return true;
    } catch (err) {
      json(res, 400, { error: err.message });
      return true;
    }
  }

  if (req.method === 'POST' && pathname === '/api/logout') {
    destroySession(req);
    clearSessionCookie(res);
    json(res, 200, { ok: true });
    return true;
  }

  if (req.method === 'GET' && pathname === '/api/config') {
    const cfg = await getConfig();
    json(res, 200, { config: cfg });
    return true;
  }

  if (req.method === 'PUT' && pathname === '/api/config') {
    if (!requireAdmin(req, res)) return true;

    try {
      const body = await readBody(req);
      const campos = {
        nombre_cine: String(body.nombre_cine || '').trim(),
        titulo_evento: String(body.titulo_evento || '').trim(),
        pelicula: String(body.pelicula || '').trim(),
        fecha_funcion: String(body.fecha_funcion || '').trim(),
        hora_funcion: String(body.hora_funcion || '').trim(),
        costo: String(body.costo || '').trim(),
        direccion: String(body.direccion || '').trim()
      };

      if (Object.values(campos).some((v) => !v)) {
        json(res, 400, { error: 'Todos los campos son obligatorios' });
        return true;
      }

      await pool.query(
        `UPDATE configuracion SET
           nombre_cine=?, titulo_evento=?, pelicula=?, fecha_funcion=?,
           hora_funcion=?, costo=?, direccion=?
         WHERE id=1`,
        [
          campos.nombre_cine,
          campos.titulo_evento,
          campos.pelicula,
          campos.fecha_funcion,
          campos.hora_funcion,
          campos.costo,
          campos.direccion
        ]
      );

      json(res, 200, { ok: true });
      return true;
    } catch (err) {
      json(res, 400, { error: err.message });
      return true;
    }
  }

  if (req.method === 'GET' && pathname === '/api/stats') {
    if (!requireAdmin(req, res)) return true;
    const [rows] = await pool.query(
      `SELECT COUNT(*) AS total,
              SUM(estado='pendiente') AS pendientes,
              SUM(estado='pagado') AS pagadas
         FROM boletas`
    );
    json(res, 200, { stats: rows[0] || { total: 0, pendientes: 0, pagadas: 0 } });
    return true;
  }

  if (req.method === 'GET' && pathname === '/api/boletas') {
    if (!requireAdmin(req, res)) return true;

    const filtro = safeFilter(searchParams.get('filtro'));
    const buscar = String(searchParams.get('buscar') || '').trim();
    const page = Math.max(1, Number(searchParams.get('p') || 1));
    const limit = 15;
    const offset = (page - 1) * limit;

    let where = '';
    const params = [];

    if (filtro === 'pendientes') where = "WHERE estado='pendiente'";
    if (filtro === 'pagadas') where = "WHERE estado='pagado'";

    if (buscar) {
      where += where ? ' AND ' : 'WHERE ';
      where += '(codigo LIKE ? OR cedula_cliente LIKE ? OR nombre_cliente LIKE ?)';
      params.push(`%${buscar}%`, `%${buscar}%`, `%${buscar}%`);
    }

    const [countRows] = await pool.query(`SELECT COUNT(*) AS total FROM boletas ${where}`, params);
    const total = Number(countRows[0]?.total || 0);

    const [rows] = await pool.query(
      `SELECT * FROM boletas ${where} ORDER BY created_at DESC LIMIT ${limit} OFFSET ${offset}`,
      params
    );

    json(res, 200, {
      boletas: rows,
      total,
      paginas: Math.max(1, Math.ceil(total / limit)),
      page,
      filtro,
      buscar
    });
    return true;
  }

  if (req.method === 'POST' && pathname === '/api/boletas/generar') {
    if (!requireAdmin(req, res)) return true;

    try {
      const body = await readBody(req);
      const cantidad = Math.max(1, Math.min(50, Number(body.cantidad || 1)));
      const generadas = [];

      for (let i = 0; i < cantidad; i += 1) {
        const codigo = await generarCodigo();
        const serie = await generarNumeroSerie();
        await pool.query('INSERT INTO boletas (codigo, numero_serie) VALUES (?, ?)', [codigo, serie]);
        generadas.push({ codigo, numero_serie: serie });
      }

      const config = await getConfig();
      const pdf = await makePdfBuffer(generadas, config || {});
      const filename = `boletas_${Date.now()}_${cantidad}pcs.pdf`;

      res.statusCode = 200;
      res.setHeader('Content-Type', 'application/pdf');
      res.setHeader('Content-Disposition', `attachment; filename="${filename}"`);
      res.end(pdf);
      return true;
    } catch (err) {
      json(res, 400, { error: err.message });
      return true;
    }
  }

  if (req.method === 'POST' && pathname === '/api/boletas/imprimir') {
    if (!requireAdmin(req, res)) return true;

    try {
      const body = await readBody(req);
      const ids = Array.isArray(body.boleta_ids) ? body.boleta_ids.map((v) => Number(v)).filter(Boolean) : [];

      if (!ids.length) {
        json(res, 400, { error: 'Selecciona al menos una boleta' });
        return true;
      }

      const placeholders = ids.map(() => '?').join(',');
      const [rows] = await pool.query(`SELECT * FROM boletas WHERE id IN (${placeholders})`, ids);
      const config = await getConfig();
      const pdf = await makePdfBuffer(rows, config || {});
      const filename = `boletas_sel_${Date.now()}.pdf`;

      res.statusCode = 200;
      res.setHeader('Content-Type', 'application/pdf');
      res.setHeader('Content-Disposition', `attachment; filename="${filename}"`);
      res.end(pdf);
      return true;
    } catch (err) {
      json(res, 400, { error: err.message });
      return true;
    }
  }

  if (req.method === 'POST' && pathname.match(/^\/api\/boletas\/\d+\/asignar$/)) {
    if (!requireAdmin(req, res)) return true;

    try {
      const id = Number(pathname.split('/')[3]);
      const body = await readBody(req);
      const nombre = String(body.nombre_cliente || '').trim();
      const cedula = String(body.cedula_cliente || '').trim();
      const sala = String(body.sala || '').trim();
      const fila = String(body.fila || '').trim();
      const asiento = String(body.asiento || '').trim();

      if (!id || !nombre || !cedula) {
        json(res, 400, { error: 'Nombre y cedula son obligatorios' });
        return true;
      }

      await pool.query(
        `UPDATE boletas
         SET nombre_cliente=?, cedula_cliente=?, sala=?, fila=?, asiento=?, fecha_asignacion=NOW(), estado='pagado'
         WHERE id=?`,
        [nombre, cedula, sala, fila, asiento, id]
      );

      json(res, 200, { ok: true });
      return true;
    } catch (err) {
      json(res, 400, { error: err.message });
      return true;
    }
  }

  if (req.method === 'DELETE' && pathname.match(/^\/api\/boletas\/\d+$/)) {
    if (!requireAdmin(req, res)) return true;

    const id = Number(pathname.split('/')[3]);
    await pool.query('DELETE FROM boletas WHERE id = ?', [id]);
    json(res, 200, { ok: true });
    return true;
  }

  if (req.method === 'GET' && pathname.match(/^\/api\/consulta\/codigo\//)) {
    const codigo = decodeURIComponent(pathname.split('/').slice(4).join('/')).trim();
    const [rows] = await pool.query('SELECT * FROM boletas WHERE codigo = ? LIMIT 1', [codigo]);
    json(res, 200, { boleta: rows[0] || null });
    return true;
  }

  if (req.method === 'GET' && pathname.match(/^\/api\/consulta\/cedula\//)) {
    const cedula = decodeURIComponent(pathname.split('/').slice(4).join('/')).trim();
    const [rows] = await pool.query(
      'SELECT * FROM boletas WHERE cedula_cliente = ? ORDER BY created_at DESC',
      [cedula]
    );
    json(res, 200, { boletas: rows });
    return true;
  }

  return false;
}

module.exports = { handleApi };
