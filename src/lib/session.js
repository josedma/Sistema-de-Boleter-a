const { randomBytes } = require('crypto');

const SESSION_COOKIE = 'cineregio_sid';
const sessions = new Map();

function parseCookies(cookieHeader = '') {
  const out = {};
  for (const pair of cookieHeader.split(';')) {
    const idx = pair.indexOf('=');
    if (idx < 0) continue;
    const key = decodeURIComponent(pair.slice(0, idx).trim());
    const value = decodeURIComponent(pair.slice(idx + 1).trim());
    out[key] = value;
  }
  return out;
}

function createSession(user) {
  const sid = randomBytes(24).toString('hex');
  sessions.set(sid, { user, createdAt: Date.now() });
  return sid;
}

function getSession(req) {
  const cookies = parseCookies(req.headers.cookie || '');
  const sid = cookies[SESSION_COOKIE];
  if (!sid) return null;
  return sessions.get(sid) || null;
}

function destroySession(req) {
  const cookies = parseCookies(req.headers.cookie || '');
  const sid = cookies[SESSION_COOKIE];
  if (sid) sessions.delete(sid);
}

function setSessionCookie(res, sid) {
  res.setHeader('Set-Cookie', `${SESSION_COOKIE}=${encodeURIComponent(sid)}; HttpOnly; Path=/; SameSite=Lax`);
}

function clearSessionCookie(res) {
  res.setHeader('Set-Cookie', `${SESSION_COOKIE}=; HttpOnly; Path=/; Max-Age=0; SameSite=Lax`);
}

module.exports = {
  SESSION_COOKIE,
  createSession,
  getSession,
  destroySession,
  setSessionCookie,
  clearSessionCookie
};
