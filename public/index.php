<?php

declare(strict_types=1);

use App\Http\Message\HttpFactory;
use App\Kernel\Application;

require dirname(__DIR__) . '/vendor/autoload.php';

$application = new Application();
$application->boot();

$request = HttpFactory::fromGlobals();
$response = $application->handle($request);

http_response_code($response->getStatusCode());
foreach ($response->getHeaders() as $name => $values) {
    if (!is_string($name) || !is_array($values)) {
        continue;
    }
    foreach ($values as $value) {
        if (is_string($value)) {
            header($name . ': ' . $value, false);
        }
    }
}

echo (string) $response->getBody();
