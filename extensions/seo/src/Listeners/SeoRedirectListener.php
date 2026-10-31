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
            $target = (string) preg_replace('/[\x00-\x1F\x7F]/', '', trim($redirect->targetUrl()));
            $isSafeTarget = (str_starts_with($target, '/') && preg_match('#^/[\s/\\\\]#', $target) !== 1)
                || preg_match('#^https?://#i', $target) === 1;
            if ($isSafeTarget && $target !== $path) {
                $id = $redirect->id();
                if ($id !== null) {
                    $this->redirectRepo->incrementHitCount($id);
                }
                $statusCode = in_array($redirect->statusCode(), [301, 302, 307, 308], true) ? $redirect->statusCode() : 301;
                $payload['abort_response'] = new Response(
                    $statusCode,
                    ['Location' => $target],
                );
            }
        }

        return $payload;
    }
}
