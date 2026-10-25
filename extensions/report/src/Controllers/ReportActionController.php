<?php

declare(strict_types=1);

namespace Extensions\Report\Controllers;

use App\Contracts\TranslatorInterface;
use App\Enums\HttpStatus;
use App\Http\JsonResponder;
use Extensions\Report\DTO\Request\SubmitReportRequest;
use Extensions\Report\DTO\Response\ReportActionResponse;
use Extensions\Report\Enums\ReportLang;
use Extensions\Report\Enums\ReportRoute;
use Extensions\Report\ReportProvider;
use Extensions\Report\Services\ReportService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final readonly class ReportActionController
{
    public function __construct(
        private ReportService $service,
        private TranslatorInterface $translator,
        private JsonResponder $responder = new JsonResponder(),
    ) {}

    public function submit(SubmitReportRequest $request, ServerRequestInterface $httpRequest): ResponseInterface
    {
        $locale = $this->translator->locale();
        $ip = $this->clientIp($httpRequest) ?? '127.0.0.1';
        $reporterHash = hash_hmac('sha256', 'rp_actor:' . $ip, 'report-actor-v1');

        $result = $this->service->submitReport($request, $locale, $reporterHash, $ip);
        $isDuplicate = ($result['duplicate'] ?? false) === true;
        $msgKey = $isDuplicate ? ReportLang::MSG_ALREADY_REPORTED : ReportLang::MSG_SUBMITTED;

        $dto = new ReportActionResponse(
            action: ReportRoute::SUBMIT->value,
            message: $this->translator->get($msgKey->value, [], $locale, ReportProvider::VENDOR_NAMESPACE),
            payload: $result,
        );

        return $this->responder->respond($dto, $isDuplicate ? HttpStatus::OK : HttpStatus::CREATED);
    }

    private function clientIp(ServerRequestInterface $request): ?string
    {
        $attrIp = $request->getAttribute('client_ip');
        if (is_string($attrIp) && $attrIp !== '') {
            return $attrIp;
        }
        $server = $request->getServerParams();
        $ip = $server['REMOTE_ADDR'] ?? null;

        return is_string($ip) ? $ip : null;
    }
}
