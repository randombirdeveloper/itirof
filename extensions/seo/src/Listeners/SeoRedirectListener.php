<?php

declare(strict_types=1);

namespace Extensions\Seo\Listeners;

use App\Contracts\FilterListenerInterface;
use App\Hooks\HookContext;
use App\Http\Message\Response;
use Extensions\Seo\Entities\SeoRedirect;
use Extensions\Seo\Repositories\SeoRedirectRepository;
use Psr\Http\Message\ServerRequestInterface;

final readonly class SeoRedirectListener implements FilterListenerInterface
{
    public function __construct(
        private SeoRedirectRepository $redirectRepo = new SeoRedirectRepository(),
    ) {}

    public function filter(mixed $value, HookContext $context): mixed
    {
        $payload = is_array($value) ? $value : [];
        $request = $payload['request'] ?? null;
        if (!$request instanceof ServerRequestInterface) {
            return $payload;
        }

        $path = $request->getUri()->getPath();
        $redirect = $this->redirectRepo->findActiveRedirect($path);

        if ($redirect instanceof SeoRedirect) {
            $id = $redirect->id();
            if ($id !== null) {
                $this->redirectRepo->incrementHitCount($id);
            }

            $payload['abort_response'] = new Response(
                $redirect->statusCode(),
                ['Location' => $redirect->targetUrl()],
            );
        }

        return $payload;
    }
}
