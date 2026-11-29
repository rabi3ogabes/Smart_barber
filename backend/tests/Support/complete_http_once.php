<?php

/*
| One POS completion over HTTP, in its own OS process (Phase 15 retry-storm test). Goes through the
| real HTTP kernel, so the Idempotency middleware is exercised. Prints {status, body} as JSON.
| argv: host path bearerToken idempotencyKey jsonBody goAtUnixFloat
*/

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';

[, $path, $token, $key, $body, $goAt] = $argv;
while (microtime(true) < (float) $goAt) {
    usleep(500);
}
$request = Request::create($path, 'POST', [], [], [], [
    'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
    'HTTP_AUTHORIZATION' => 'Bearer '.$token, 'HTTP_IDEMPOTENCY_KEY' => $key,
], $body);
$kernel = $app->make(Kernel::class);
$response = $kernel->handle($request);
echo json_encode(['status' => $response->getStatusCode(), 'body' => json_decode((string) $response->getContent(), true)]).PHP_EOL;
