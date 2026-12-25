// Email Worker that takes the place of smtp-receiver. Each message is stored in R2 first and removed
// only once the app has accepted it, so nothing is lost while the app is unreachable.
import { Buffer } from 'node:buffer';
import { sign } from './signer.js';

const LOCAL_PART = /^rua-([a-z2-7]{10})$/;
const MAX_BYTES = 10 * 1024 * 1024; // same default as smtp-receiver
const RETRY_FOR_MS = 7 * 24 * 60 * 60 * 1000;
const BATCH = 20; // stays inside the Workers limit on outgoing requests per run

export function parseRecipient(address, reportsDomain) {
  const [local, domain, extra] = String(address).trim().toLowerCase().split('@');
  if (extra !== undefined || domain !== reportsDomain.toLowerCase()) return null;
  return LOCAL_PART.exec(local)?.[1] ?? null;
}

async function call(env, method, path, body) {
  const url = new URL(path, env.APP_URL);
  const timestamp = Math.floor(Date.now() / 1000);
  const headers = {
    Accept: 'application/json',
    'X-Timestamp': String(timestamp),
    'X-Signature': sign(env.INGEST_HMAC_SECRET, timestamp, method, url.pathname, body),
  };
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  return fetch(url, { method, headers, body, redirect: 'manual', signal: AbortSignal.timeout(30_000) });
}

// False only when the app itself says the address is unknown. Any other failure (app down, tunnel or
// proxy misconfigured) accepts the message: it waits in R2 and the app checks the address again.
async function isKnownAddress(env, token) {
  try {
    const response = await call(env, 'GET', `/internal/recipients/${token}`);
    if (response.status !== 404) return true;
    return (await response.json()).valid !== false;
  } catch {
    return true;
  }
}

async function setAside(env, key, raw, metadata) {
  await env.SPOOL.put(key.replace(/^pending\//, 'dead/'), raw, { customMetadata: metadata });
  await env.SPOOL.delete(key);
}

export async function deliver(env, key) {
  const object = await env.SPOOL.get(key);
  if (!object) return; // already delivered by another run
  const raw = await object.arrayBuffer();
  const meta = object.customMetadata;

  let status = 0;
  try {
    const body = JSON.stringify({
      id: meta.id,
      received_at: meta.received_at,
      mail_from: meta.mail_from,
      recipients: [meta.recipient],
      message_b64: Buffer.from(raw).toString('base64'),
    });
    status = (await call(env, 'POST', '/internal/ingest', body)).status;
  } catch (error) {
    console.warn('delivery failed', meta.id, error.message);
  }

  if (status >= 200 && status < 300) {
    await env.SPOOL.delete(key);
    return;
  }
  // Only these mean the app will never take this message. Everything else (including 401, 403 and
  // 404 from a wrong secret or proxy rule) is worth retrying once the setup is fixed.
  if (status === 413 || status === 422 || Date.now() - Date.parse(meta.received_at) > RETRY_FOR_MS) {
    console.error('giving up', meta.id, status);
    await setAside(env, key, raw, meta);
    return;
  }
  console.warn('will retry', meta.id, status);
}

export default {
  async email(message, env) {
    const token = parseRecipient(message.to, env.REPORTS_DOMAIN);
    if (!token || !(await isKnownAddress(env, token))) {
      message.setReject('Unknown recipient');
      return;
    }
    if (message.rawSize > MAX_BYTES) {
      message.setReject('Message too large');
      return;
    }

    const id = crypto.randomUUID();
    const receivedAt = new Date().toISOString();
    const key = `pending/${receivedAt}-${id}`; // listed oldest first
    await env.SPOOL.put(key, await new Response(message.raw).arrayBuffer(), {
      customMetadata: { id, received_at: receivedAt, mail_from: message.from.slice(0, 255), recipient: message.to },
    });
    await deliver(env, key);
  },

  async scheduled(event, env) {
    const { objects } = await env.SPOOL.list({ prefix: 'pending/', limit: BATCH });
    for (const { key } of objects) {
      await deliver(env, key);
    }
  },
};
