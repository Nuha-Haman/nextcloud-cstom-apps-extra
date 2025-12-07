<?php

declare(strict_types=1);

namespace OCA\LawCases\Controller;

use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\OCSController;
use OCP\IRequest;

use OCA\LawCases\Service\CaseService;
use OCA\LawCases\Service\SecurityService;

class CasesApiController extends OCSController {

    public function __construct(
        string $appName,
        IRequest $request,
        private CaseService $caseService,
        private SecurityService $securityService,
    ) {
        parent::__construct($appName, $request);
    }

    /**
     * GET /apps/lawcases/api/v1/cases
     */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    #[ApiRoute(verb: 'GET', url: '/api/v1/cases')]
    public function listCases(): DataResponse {
        $this->securityService->assertLawStaff();

        return new DataResponse([
            'cases' => $this->caseService->listCases()
        ]);
    }

    /**
     * POST /apps/lawcases/api/v1/cases
     */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    #[ApiRoute(verb: 'POST', url: '/api/v1/cases')]
    public function createCase(
        string $title,
        ?string $description = '',
        ?string $status = 'open',
    ): DataResponse {

        $this->securityService->assertLawStaff();

        $id = $this->caseService->createCase([
            'title' => $title,
            'description' => $description,
            'status' => $status,
        ]);

        return new DataResponse(['id' => $id], 201);
    }

    /**
     * PUT /apps/lawcases/api/v1/cases/{id}
     */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    #[ApiRoute(verb: 'PUT', url: '/api/v1/cases/{id}')]
    public function updateCase(int $id, string $title, string $description, string $status): DataResponse {
        $this->securityService->assertLawStaff();

        $this->caseService->updateCase($id, [
            'title' => $title,
            'description' => $description,
            'status' => $status,
        ]);

        return new DataResponse(['success' => true]);
    }

    /**
     * DELETE /apps/lawcases/api/v1/cases/{id}
     */
    #[NoAdminRequired]
    #[NoCSRFRequired]
    #[ApiRoute(verb: 'DELETE', url: '/api/v1/cases/{id}')]
    public function deleteCase(int $id): DataResponse {
        $this->securityService->assertLawStaff();

        $this->caseService->deleteCase($id);

        return new DataResponse(['success' => true]);
    }
}
