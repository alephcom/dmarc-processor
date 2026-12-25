// HMAC request signing shared with the Laravel app (web/app/Support/IngestSignature.php) and
// smtp-receiver/internal/signer:
// hex(HMAC-SHA256(secret, timestamp + "\n" + METHOD + "\n" + path + "\n" + hex(sha256(body))))
import { createHash, createHmac } from 'node:crypto';

export function sign(secret, timestamp, method, path, body = '') {
  const bodyHash = createHash('sha256').update(body).digest('hex');
  return createHmac('sha256', secret).update(`${timestamp}\n${method}\n${path}\n${bodyHash}`).digest('hex');
}
