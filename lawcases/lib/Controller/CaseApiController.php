<?php

declare(strict_types=1);

namespace OCA\LawCases\Controller;

use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\OCSController;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCA\LawCases\Service\CaseService;
use OCA\LawCases\Service\SecurityService;

class CaseApiController extends OCSController
{
    public function __construct(
        string $appName,
        IRequest $request,
        private CaseService $caseService,
        private SecurityService $securityService,
    ) {
        parent::__construct($appName, $request);
    }

    /**
     * Get user permissions
     */
    #[NoAdminRequired]
    #[ApiRoute(
        verb: 'GET',
        url: '/api/v1/permissions'
    )]
    public function permissions(): DataResponse {
        return new DataResponse([
            'permissions' => [
                'canEdit' => $this->securityService->canEditCases(),
                'canDelete' => $this->securityService->canDeleteCases(),
            ],
        ], Http::STATUS_OK);
    }

    /**
     * List cases (for the cards grid)
     *
     * Example URL (OCS): /ocs/v2.php/apps/lawcases/api/v1/cases
     */
    #[NoAdminRequired]
    #[ApiRoute(
        verb: 'GET',
        url: '/api/v1/cases'
    )]
    public function index(): DataResponse {
        try {
            $cases = $this->caseService->listCases();
            // Transform database rows to API format
            $formattedCases = [];
            if (is_array($cases)) {
                $formattedCases = array_map(function ($case) {
                    if (is_array($case)) {
                        return [
                            'id' => (int)($case['id'] ?? 0),
                            'title' => $case['title'] ?? '',
                            'clientName' => $case['client_name'] ?? $case['title'] ?? 'Unknown',
                            'caseType' => $case['case_type'] ?? '',
                            'status' => $case['status'] ?? 'open',
                            'priority' => $case['priority'] ?? 'Normal',
                            'openedAt' => $case['created_at'] ?? '',
                            'nextHearing' => $case['next_hearing'] ?? null,
                            'fee' => isset($case['fee']) ? (int)$case['fee'] : null,
                            'currency' => $case['currency'] ?? 'USD',
                            'description' => $case['description'] ?? '',
                        ];
                    }
                    return null;
                }, $cases);
                $formattedCases = array_filter($formattedCases);
            }

            return new DataResponse(
                ['cases' => array_values($formattedCases)],
                Http::STATUS_OK
            );
        } catch (\Exception $e) {
            // Return empty array if tables don't exist yet
            return new DataResponse(
                ['cases' => []],
                Http::STATUS_OK
            );
        }
    }

    /**
     * Get single case details
     */
    #[NoAdminRequired]
    #[ApiRoute(
        verb: 'GET',
        url: '/api/v1/cases/{id}'
    )]
    public function show(int $id): DataResponse {
        try {
            $case = $this->caseService->getCase($id);
            if (!$case) {
                return new DataResponse(
                    ['error' => 'Case not found'],
                    Http::STATUS_NOT_FOUND
                );
            }

            $formattedCase = [
                'id' => (int)$case['id'],
                'title' => $case['title'] ?? '',
                'clientName' => $case['client_name'] ?? $case['title'] ?? 'Unknown',
                'caseType' => $case['case_type'] ?? '',
                'status' => $case['status'] ?? 'open',
                'priority' => $case['priority'] ?? 'Normal',
                'openedAt' => $case['created_at'] ?? '',
                'nextHearing' => $case['next_hearing'] ?? null,
                'fee' => $case['fee'] ?? null,
                'currency' => $case['currency'] ?? 'USD',
                'description' => $case['description'] ?? '',
                'notes' => $case['description'] ?? '',
                'contacts' => $this->caseService->getCaseContacts($id),
                'documents' => $this->caseService->getCaseDocuments($id),
                'events' => $this->caseService->getCaseEvents($id),
                'history' => $this->caseService->getCaseHistory($id),
            ];

            return new DataResponse(
                ['case' => $formattedCase],
                Http::STATUS_OK
            );
        } catch (\Exception $e) {
            return new DataResponse(
                ['error' => $e->getMessage()],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Create new case
     */
    #[NoAdminRequired]
    #[ApiRoute(
        verb: 'POST',
        url: '/api/v1/cases'
    )]
    public function create(): DataResponse {
        try {
            $body = $this->request->getParams();

            $caseData = [
                'title' => $body['title'] ?? $body['clientName'] ?? 'New Case',
                'client_name' => $body['clientName'] ?? '',
                'case_type' => $body['caseType'] ?? '',
                'status' => $body['status'] ?? 'open',
                'priority' => $body['priority'] ?? 'Normal',
                'description' => $body['description'] ?? '',
                'fee' => isset($body['fee']) ? (int)$body['fee'] : null,
                'currency' => $body['currency'] ?? 'USD',
                'next_hearing' => $body['nextHearing'] ?? null,
            ];

            $caseId = $this->caseService->createCase($caseData);
            $case = $this->caseService->getCase($caseId);
            
            // Format the case data
            $formattedCase = null;
            if ($case) {
                $formattedCase = [
                    'id' => (int)$case['id'],
                    'title' => $case['title'] ?? '',
                    'clientName' => $case['client_name'] ?? $case['title'] ?? 'Unknown',
                    'caseType' => $case['case_type'] ?? '',
                    'status' => $case['status'] ?? 'open',
                    'priority' => $case['priority'] ?? 'Normal',
                    'openedAt' => $case['created_at'] ?? '',
                    'nextHearing' => $case['next_hearing'] ?? null,
                    'fee' => isset($case['fee']) ? (int)$case['fee'] : null,
                    'currency' => $case['currency'] ?? 'USD',
                    'description' => $case['description'] ?? '',
                ];
            }

            return new DataResponse(
                ['case' => $formattedCase],
                Http::STATUS_CREATED
            );
        } catch (\Exception $e) {
            return new DataResponse(
                ['error' => $e->getMessage()],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Update status / meta
     */
    #[NoAdminRequired]
    #[ApiRoute(
        verb: 'PUT',
        url: '/api/v1/cases/{id}'
    )]
    public function update(int $id): DataResponse {
        try {
            $body = $this->request->getParams();

            $updateData = [];
            if (isset($body['title'])) $updateData['title'] = $body['title'];
            if (isset($body['clientName'])) $updateData['client_name'] = $body['clientName'];
            if (isset($body['status'])) $updateData['status'] = $body['status'];
            if (isset($body['priority'])) $updateData['priority'] = $body['priority'];
            if (isset($body['description'])) $updateData['description'] = $body['description'];
            if (isset($body['nextHearing'])) $updateData['next_hearing'] = $body['nextHearing'];
            if (isset($body['fee'])) $updateData['fee'] = (int)$body['fee'];
            if (isset($body['currency'])) $updateData['currency'] = $body['currency'];

            $this->caseService->updateCase($id, $updateData);
            $case = $this->caseService->getCase($id);
            
            // Format the case data
            $formattedCase = null;
            if ($case) {
                $formattedCase = [
                    'id' => (int)$case['id'],
                    'title' => $case['title'] ?? '',
                    'clientName' => $case['client_name'] ?? $case['title'] ?? 'Unknown',
                    'caseType' => $case['case_type'] ?? '',
                    'status' => $case['status'] ?? 'open',
                    'priority' => $case['priority'] ?? 'Normal',
                    'openedAt' => $case['created_at'] ?? '',
                    'nextHearing' => $case['next_hearing'] ?? null,
                    'fee' => isset($case['fee']) ? (int)$case['fee'] : null,
                    'currency' => $case['currency'] ?? 'USD',
                    'description' => $case['description'] ?? '',
                ];
            }

            return new DataResponse(
                ['case' => $formattedCase],
                Http::STATUS_OK
            );
        } catch (\Exception $e) {
            return new DataResponse(
                ['error' => $e->getMessage()],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Delete a case
     */
    #[NoAdminRequired]
    #[ApiRoute(
        verb: 'DELETE',
        url: '/api/v1/cases/{id}'
    )]
    public function delete(int $id): DataResponse {
        try {
            $this->caseService->deleteCase($id);
            return new DataResponse(
                ['success' => true],
                Http::STATUS_OK
            );
        } catch (\Exception $e) {
            return new DataResponse(
                ['error' => $e->getMessage()],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Add contact to case
     */
    #[NoAdminRequired]
    #[ApiRoute(
        verb: 'POST',
        url: '/api/v1/cases/{id}/contacts'
    )]
    public function addContact(int $id): DataResponse {
        try {
            $body = $this->request->getParams();
            $contactId = $this->caseService->addCaseContact($id, $body);
            return new DataResponse(
                ['contact' => ['id' => $contactId, ...$body]],
                Http::STATUS_CREATED
            );
        } catch (\Exception $e) {
            return new DataResponse(
                ['error' => $e->getMessage()],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Remove contact from case
     */
    #[NoAdminRequired]
    #[ApiRoute(
        verb: 'DELETE',
        url: '/api/v1/cases/{id}/contacts/{contactId}'
    )]
    public function removeContact(int $id, string $contactId): DataResponse {
        try {
            $this->caseService->removeCaseContact($id, $contactId);
            return new DataResponse(
                ['success' => true],
                Http::STATUS_OK
            );
        } catch (\Exception $e) {
            return new DataResponse(
                ['error' => $e->getMessage()],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Add calendar event to case
     */
    #[NoAdminRequired]
    #[ApiRoute(
        verb: 'POST',
        url: '/api/v1/cases/{id}/events'
    )]
    public function addEvent(int $id): DataResponse {
        try {
            $body = $this->request->getParams();
            $eventId = $this->caseService->addCaseEvent($id, $body);
            return new DataResponse(
                ['event' => ['id' => $eventId, ...$body]],
                Http::STATUS_CREATED
            );
        } catch (\Exception $e) {
            return new DataResponse(
                ['error' => $e->getMessage()],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Remove calendar event from case
     */
    #[NoAdminRequired]
    #[ApiRoute(
        verb: 'DELETE',
        url: '/api/v1/cases/{id}/events/{eventId}'
    )]
    public function removeEvent(int $id, string $eventId): DataResponse {
        try {
            $this->caseService->removeCaseEvent($id, $eventId);
            return new DataResponse(
                ['success' => true],
                Http::STATUS_OK
            );
        } catch (\Exception $e) {
            return new DataResponse(
                ['error' => $e->getMessage()],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Add document to case
     */
    #[NoAdminRequired]
    #[ApiRoute(
        verb: 'POST',
        url: '/api/v1/cases/{id}/documents'
    )]
    public function addDocument(int $id): DataResponse {
        try {
            $file = $this->request->getUploadedFile('file');
            if (!$file) {
                return new DataResponse(
                    ['error' => 'No file uploaded'],
                    Http::STATUS_BAD_REQUEST
                );
            }
            $documentId = $this->caseService->addCaseDocument($id, $file);
            return new DataResponse(
                ['document' => ['id' => $documentId, 'name' => $file['name']]],
                Http::STATUS_CREATED
            );
        } catch (\Exception $e) {
            return new DataResponse(
                ['error' => $e->getMessage()],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Remove document from case
     */
    #[NoAdminRequired]
    #[ApiRoute(
        verb: 'DELETE',
        url: '/api/v1/cases/{id}/documents/{documentId}'
    )]
    public function removeDocument(int $id, string $documentId): DataResponse {
        try {
            $this->caseService->removeCaseDocument($id, $documentId);
            return new DataResponse(
                ['success' => true],
                Http::STATUS_OK
            );
        } catch (\Exception $e) {
            return new DataResponse(
                ['error' => $e->getMessage()],
                Http::STATUS_INTERNAL_SERVER_ERROR
            );
        }
    }
}
