<?php

declare(strict_types=1);

namespace OCA\LawCases\Controller;

use OCA\LawCases\AppInfo\Application;
use OCA\LawCases\Service\SecurityService as Security;

use OCP\AppFramework\OCSController;
use OCP\AppFramework\Http\JSONResponse;

use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;

use OCP\IRequest;

class ApiController extends OCSController {
    public function __construct(
        string $appName,
        IRequest $request,
        private Security $security,
    ) {
        parent::__construct($appName, $request, 'GET');
    }

    /**
     * GET /apps/lawcases/api/v1/ping
     */
    #[ApiRoute(verb: 'GET', url: '/api/v1/ping')]
    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function ping(): JSONResponse {
        if (!$this->security->isLawStaff()) {
            return new JSONResponse(
                ['status' => 'forbidden', 'message' => 'Access restricted to law firm staff'],
                403
            );
        }

        return new JSONResponse([
            'app'  => Application::APP_ID,
            'ok'   => true,
            'time' => (new \DateTimeImmutable())->format(DATE_ATOM),
        ]);
    }
}
