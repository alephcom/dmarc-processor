import assert from 'node:assert/strict';
import { afterEach, test } from 'node:test';
import worker, { parseRecipient } from '../src/index.js';
import { sign } from '../src/signer.js';

const realFetch = globalThis.fetch;
afterEach(() => { globalThis.fetch = realFetch; });

class FakeBucket {
  objects = new Map();
  async put(key, value, options = {}) { this.objects.set(key, { value, meta: options.customMetadata }); }
  async get(key) {
    const o = this.objects.get(key);
    return o ? { arrayBuffer: async () => o.value, customMetadata: o.meta } : null;
  }
  async delete(key) { this.objects.delete(key); }
  async list({ prefix, limit }) {
    const keys = [...this.objects.keys()].filter((k) => k.startsWith(prefix)).sort().slice(0, limit);
    return { objects: keys.map((key) => ({ key })) };
  }
  keys() { return [...this.objects.keys()]; }
}

const environment = () => ({
  APP_URL: 'https://dmarc.example.test',
  REPORTS_DOMAIN: 'reports.example.test',
  INGEST_HMAC_SECRET: '0123456789abcdef0123456789abcdef',
  SPOOL: new FakeBucket(),
});

function mail(to = 'rua-abcdefghij@reports.example.test', rawSize = 5) {
  return { to, from: 'noreply@sender.test', rawSize, raw: new Blob(['hello']).stream(), rejected: null,
    setReject(reason) { this.rejected = reason; } };
}

// statuses: the app's answer to the address check and to the delivery.
function fakeApp({ recipient = 200, ingest = 202, body = { valid: false } } = {}) {
  const calls = [];
  globalThis.fetch = async (url, init) => {
    calls.push({ path: url.pathname, ...init });
    const status = url.pathname === '/internal/ingest' ? ingest : recipient;
    if (status === 0) throw new Error('unreachable');
    return new Response(JSON.stringify(body), { status });
  };
  return calls;
}

test('signature matches the vector shared with the Go and PHP sides', () => {
  assert.equal(
    sign('0123456789abcdef0123456789abcdef', 1700000000, 'POST', '/internal/ingest', 'hello'),
    '3d07881db413406740913b6bfd184a0c938da5bde794526d3ea33702636b7fab',
  );
});

test('only reporting addresses on the reports domain are accepted', () => {
  assert.equal(parseRecipient('RUA-ABCDEFGHIJ@Reports.Example.test', 'reports.example.test'), 'abcdefghij');
  for (const address of ['info@reports.example.test', 'rua-abcdefghij@other.test', 'rua-short@reports.example.test']) {
    assert.equal(parseRecipient(address, 'reports.example.test'), null, address);
  }
});

test('delivers a signed message and empties the spool', async () => {
  const env = environment();
  const calls = fakeApp();
  await worker.email(mail(), env);

  const post = calls.at(-1);
  assert.equal(post.headers['X-Signature'],
    sign(env.INGEST_HMAC_SECRET, post.headers['X-Timestamp'], 'POST', '/internal/ingest', post.body));
  const payload = JSON.parse(post.body);
  assert.equal(Buffer.from(payload.message_b64, 'base64').toString(), 'hello');
  assert.deepEqual(payload.recipients, ['rua-abcdefghij@reports.example.test']);
  assert.deepEqual(env.SPOOL.keys(), []);
});

test('rejects unknown and oversized mail without storing it', async () => {
  const env = environment();
  fakeApp({ recipient: 404 });
  const unknown = mail();
  await worker.email(unknown, env);
  assert.equal(unknown.rejected, 'Unknown recipient');

  fakeApp();
  const large = mail(undefined, 11 * 1024 * 1024);
  await worker.email(large, env);
  assert.equal(large.rejected, 'Message too large');
  assert.deepEqual(env.SPOOL.keys(), []);
});

test('keeps mail while the app is unavailable or misconfigured, then delivers on schedule', async () => {
  for (const status of [0, 401, 403, 404, 502]) {
    const env = environment();
    fakeApp({ recipient: status, ingest: status, body: {} });
    const message = mail();
    await worker.email(message, env);
    assert.equal(message.rejected, null, `status ${status}`);
    assert.equal(env.SPOOL.keys().length, 1, `status ${status}`);

    fakeApp();
    await worker.scheduled({}, env);
    assert.deepEqual(env.SPOOL.keys(), []);
  }
});

test('sets aside a message the app will never accept', async () => {
  const env = environment();
  fakeApp({ ingest: 422 });
  await worker.email(mail(), env);
  assert.match(env.SPOOL.keys()[0], /^dead\//);
});
