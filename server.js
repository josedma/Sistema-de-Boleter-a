const fs = require('fs');
const path = require('path');
const http = require('http');
const { URL } = require('url');

const { loadEnv } = require('./src/lib/env');
const { getPool } = require('./src/lib/db');
const { text, redirect } = require('./src/lib/http');
const { getSession } = require('./src/lib/session');
const { handleApi } = require('./src/routes/api');

loadEnv();

const PORT = Number(process.env.PORT || 3000);
const PUBLIC_DIR = path.join(__dirname, 'public');

const MIME = {
  '.html': 'text/html; charset=utf-8',
  '.css': 'text/css; charset=utf-8',
  '.js': 'application/javascript; charset=utf-8',
  '.json': 'application/json; charset=utf-8',
  '.png': 'image/png',
  '.jpg': 'image/jpeg',
  '.jpeg': 'image/jpeg',
  '.svg': 'image/svg+xml',
  '.ico': 'image/x-icon'
};

function resolveFilePath(urlPath) {
  let rel = decodeURIComponent(urlPath);
  if (rel === '/') rel = '/index.html';

  if (rel === '/admin' || rel === '/admin/') rel = '/admin/dashboard.html';

  const safePath = path.normalize(rel).replace(/^([.][.][/\\])+/, '');
  return path.join(PUBLIC_DIR, safePath);
}

function serveFile(res, filePath) {
  if (!filePath.startsWith(PUBLIC_DIR)) {
    text(res, 403, 'Forbidden');
    return;
  }

  fs.stat(filePath, (err, stats) => {
    if (err || !stats.isFile()) {
      text(res, 404, 'Not found');
      return;
    }

    const ext = path.extname(filePath).toLowerCase();
    res.statusCode = 200;
    res.setHeader('Content-Type', MIME[ext] || 'application/octet-stream');
    fs.createReadStream(filePath).pipe(res);
  });
}

function authPageGuard(pathname, session) {
  const isAdminPage = pathname.startsWith('/admin/');
  const isLoginPage = pathname === '/index.html' || pathname === '/';

  if (isAdminPage && (!session || session.user.rol !== 'admin')) return '/index.html';
  if (isLoginPage && session) {
    return session.user.rol === 'admin' ? '/admin/dashboard.html' : '/consulta.html';
  }

  return null;
}

const server = http.createServer(async (req, res) => {
  try {
    const reqUrl = new URL(req.url, `http://${req.headers.host || 'localhost'}`);
    const pathname = reqUrl.pathname;

    if (pathname.startsWith('/api/')) {
      const handled = await handleApi(req, res, pathname, reqUrl.searchParams);
      if (!handled) text(res, 404, 'API not found');
      return;
    }

    if (pathname === '/ticket_bg.png') {
      const bg = path.join(__dirname, 'ticket_bg.png');
      if (!fs.existsSync(bg)) {
        text(res, 404, 'ticket_bg.png not found');
        return;
      }
      res.statusCode = 200;
      res.setHeader('Content-Type', 'image/png');
      fs.createReadStream(bg).pipe(res);
      return;
    }

    const session = getSession(req);
    const redirectTo = authPageGuard(pathname, session);
    if (redirectTo && pathname !== redirectTo) {
      redirect(res, redirectTo);
      return;
    }

    const fullPath = resolveFilePath(pathname);
    serveFile(res, fullPath);
  } catch (err) {
    text(res, 500, `Server error: ${err.message}`);
  }
});

async function start() {
  try {
    const pool = getPool();
    await pool.query('SELECT 1');
    server.listen(PORT, () => {
      console.log(`CineRegio JS ejecutandose en http://localhost:${PORT}`);
    });
  } catch (err) {
    console.error('No se pudo iniciar el servidor:', err.message);
    process.exit(1);
  }
}

start();
