<?php

declare(strict_types=1);

namespace OCA\LawCases\Service;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use OCP\AppFramework\Http\NotPermittedException;

class CaseService {

    public function __construct(
        private IDBConnection $db,
        private SecurityService $security,
    ) {}

    /**
     * List all cases (later you may filter per-user)
     */
    public function listCases(): array {
        try {
            $qb = $this->db->getQueryBuilder();
            $qb->select('*')
                ->from('lawcases_cases')
                ->orderBy('created_at', 'DESC');

            $result = $qb->executeQuery();
            $cases = $result->fetchAll();
            $result->closeCursor();
            
            return $cases ?: [];
        } catch (\Exception $e) {
            // Table might not exist yet, return empty array
            return [];
        }
    }

    /**
     * Create a new case entry.
     */
    public function createCase(array $data): int {
        if (!$this->security->canEditCases()) {
            throw new NotPermittedException('User cannot create cases');
        }

        $qb  = $this->db->getQueryBuilder();
        $now = (new \DateTimeImmutable())->format('Y-m-d H:i:s');

        $qb->insert('lawcases_cases')
            ->setValue('title', $qb->createNamedParameter($data['title'], IQueryBuilder::PARAM_STR))
            ->setValue('client_name', $qb->createNamedParameter($data['client_name'] ?? null, IQueryBuilder::PARAM_STR))
            ->setValue('client_contact_id', $qb->createNamedParameter($data['client_contact_id'] ?? null))
            ->setValue('case_type', $qb->createNamedParameter($data['case_type'] ?? null, IQueryBuilder::PARAM_STR))
            ->setValue('status', $qb->createNamedParameter($data['status'] ?? 'open', IQueryBuilder::PARAM_STR))
            ->setValue('priority', $qb->createNamedParameter($data['priority'] ?? 'Normal', IQueryBuilder::PARAM_STR))
            ->setValue('description', $qb->createNamedParameter($data['description'] ?? '', IQueryBuilder::PARAM_STR))
            ->setValue('fee', $qb->createNamedParameter($data['fee'] ?? null, IQueryBuilder::PARAM_INT))
            ->setValue('currency', $qb->createNamedParameter($data['currency'] ?? 'USD', IQueryBuilder::PARAM_STR))
            ->setValue('next_hearing', $qb->createNamedParameter($data['next_hearing'] ?? null, IQueryBuilder::PARAM_STR))
            ->setValue('created_by', $qb->createNamedParameter($this->security->getUserId(), IQueryBuilder::PARAM_STR))
            ->setValue('assigned_to', $qb->createNamedParameter($data['assigned_to'] ?? null))
            ->setValue('calendar_event_id', $qb->createNamedParameter(null))
            ->setValue('created_at', $qb->createNamedParameter($now, IQueryBuilder::PARAM_STR))
            ->setValue('updated_at', $qb->createNamedParameter($now, IQueryBuilder::PARAM_STR));

        $qb->executeStatement();

        return (int) $qb->getLastInsertId();
    }

    /**
     * Update an existing case.
     */
    public function updateCase(int $id, array $data): void {
        if (!$this->security->canEditCases()) {
            throw new NotPermittedException('User cannot edit cases');
        }

        $qb  = $this->db->getQueryBuilder();
        $now = (new \DateTimeImmutable())->format('Y-m-d H:i:s');

        $update = $qb->update('lawcases_cases');
        
        if (isset($data['title'])) {
            $update->set('title', $qb->createNamedParameter($data['title'], IQueryBuilder::PARAM_STR));
        }
        if (isset($data['client_name'])) {
            $update->set('client_name', $qb->createNamedParameter($data['client_name'], IQueryBuilder::PARAM_STR));
        }
        if (isset($data['status'])) {
            $update->set('status', $qb->createNamedParameter($data['status'], IQueryBuilder::PARAM_STR));
        }
        if (isset($data['priority'])) {
            $update->set('priority', $qb->createNamedParameter($data['priority'], IQueryBuilder::PARAM_STR));
        }
        if (isset($data['description'])) {
            $update->set('description', $qb->createNamedParameter($data['description'], IQueryBuilder::PARAM_STR));
        }
        if (isset($data['fee'])) {
            $update->set('fee', $qb->createNamedParameter($data['fee'], IQueryBuilder::PARAM_INT));
        }
        if (isset($data['currency'])) {
            $update->set('currency', $qb->createNamedParameter($data['currency'], IQueryBuilder::PARAM_STR));
        }
        if (isset($data['next_hearing'])) {
            $update->set('next_hearing', $qb->createNamedParameter($data['next_hearing'], IQueryBuilder::PARAM_STR));
        }
        if (isset($data['assigned_to'])) {
            $update->set('assigned_to', $qb->createNamedParameter($data['assigned_to']));
        }
        
        $update->set('updated_at', $qb->createNamedParameter($now, IQueryBuilder::PARAM_STR))
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($id)));

        $qb->executeStatement();
    }

    /**
     * Delete a case.
     */
    public function deleteCase(int $id): void {
        if (!$this->security->canDeleteCases()) {
            throw new NotPermittedException('User cannot delete cases');
        }

        $qb = $this->db->getQueryBuilder();
        $qb->delete('lawcases_cases')
            ->where($qb->expr()->eq('id', $qb->createNamedParameter($id)));

        $qb->executeStatement();
    }

    /**
     * Get a single case by ID
     */
    public function getCase(int $id): ?array {
        try {
            $qb = $this->db->getQueryBuilder();
            $qb->select('*')
                ->from('lawcases_cases')
                ->where($qb->expr()->eq('id', $qb->createNamedParameter($id)));

            $result = $qb->executeQuery();
            $case = $result->fetch();
            $result->closeCursor();
            
            return $case ?: null;
        } catch (\Exception $e) {
            // Table might not exist yet
            return null;
        }
    }

    /**
     * Get contacts for a case
     */
    public function getCaseContacts(int $caseId): array {
        try {
            $qb = $this->db->getQueryBuilder();
            $qb->select('*')
                ->from('lawcases_contacts')
                ->where($qb->expr()->eq('case_id', $qb->createNamedParameter($caseId)))
                ->orderBy('created_at', 'DESC');

            $result = $qb->executeQuery();
            $contacts = $result->fetchAll();
            $result->closeCursor();
            
            return $contacts ?: [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Add contact to case
     */
    public function addCaseContact(int $caseId, array $contactData): int {
        if (!$this->security->canEditCases()) {
            throw new NotPermittedException('User cannot add contacts');
        }

        $qb = $this->db->getQueryBuilder();
        $now = (new \DateTimeImmutable())->format('Y-m-d H:i:s');

        $qb->insert('lawcases_contacts')
            ->setValue('case_id', $qb->createNamedParameter($caseId, IQueryBuilder::PARAM_INT))
            ->setValue('name', $qb->createNamedParameter($contactData['name'] ?? '', IQueryBuilder::PARAM_STR))
            ->setValue('role', $qb->createNamedParameter($contactData['role'] ?? '', IQueryBuilder::PARAM_STR))
            ->setValue('email', $qb->createNamedParameter($contactData['email'] ?? null, IQueryBuilder::PARAM_STR))
            ->setValue('created_at', $qb->createNamedParameter($now, IQueryBuilder::PARAM_STR));

        $qb->executeStatement();
        return (int) $qb->getLastInsertId();
    }

    /**
     * Remove contact from case
     */
    public function removeCaseContact(int $caseId, string $contactId): void {
        if (!$this->security->canEditCases()) {
            throw new NotPermittedException('User cannot remove contacts');
        }

        $qb = $this->db->getQueryBuilder();
        $qb->delete('lawcases_contacts')
            ->where($qb->expr()->eq('case_id', $qb->createNamedParameter($caseId)))
            ->andWhere($qb->expr()->eq('id', $qb->createNamedParameter($contactId)));

        $qb->executeStatement();
    }

    /**
     * Get calendar events for a case
     */
    public function getCaseEvents(int $caseId): array {
        try {
            $qb = $this->db->getQueryBuilder();
            $qb->select('*')
                ->from('lawcases_events')
                ->where($qb->expr()->eq('case_id', $qb->createNamedParameter($caseId)))
                ->orderBy('start', 'ASC');

            $result = $qb->executeQuery();
            $events = $result->fetchAll();
            $result->closeCursor();
            
            return $events ?: [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Add calendar event to case
     */
    public function addCaseEvent(int $caseId, array $eventData): int {
        if (!$this->security->canEditCases()) {
            throw new NotPermittedException('User cannot add events');
        }

        $qb = $this->db->getQueryBuilder();
        $now = (new \DateTimeImmutable())->format('Y-m-d H:i:s');

        $qb->insert('lawcases_events')
            ->setValue('case_id', $qb->createNamedParameter($caseId, IQueryBuilder::PARAM_INT))
            ->setValue('title', $qb->createNamedParameter($eventData['title'] ?? '', IQueryBuilder::PARAM_STR))
            ->setValue('start', $qb->createNamedParameter($eventData['start'] ?? null, IQueryBuilder::PARAM_STR))
            ->setValue('end', $qb->createNamedParameter($eventData['end'] ?? null, IQueryBuilder::PARAM_STR))
            ->setValue('description', $qb->createNamedParameter($eventData['description'] ?? null, IQueryBuilder::PARAM_STR))
            ->setValue('created_at', $qb->createNamedParameter($now, IQueryBuilder::PARAM_STR));

        $qb->executeStatement();
        return (int) $qb->getLastInsertId();
    }

    /**
     * Remove calendar event from case
     */
    public function removeCaseEvent(int $caseId, string $eventId): void {
        if (!$this->security->canEditCases()) {
            throw new NotPermittedException('User cannot remove events');
        }

        $qb = $this->db->getQueryBuilder();
        $qb->delete('lawcases_events')
            ->where($qb->expr()->eq('case_id', $qb->createNamedParameter($caseId)))
            ->andWhere($qb->expr()->eq('id', $qb->createNamedParameter($eventId)));

        $qb->executeStatement();
    }

    /**
     * Get documents for a case
     */
    public function getCaseDocuments(int $caseId): array {
        try {
            $qb = $this->db->getQueryBuilder();
            $qb->select('*')
                ->from('lawcases_documents')
                ->where($qb->expr()->eq('case_id', $qb->createNamedParameter($caseId)))
                ->orderBy('uploaded_at', 'DESC');

            $result = $qb->executeQuery();
            $documents = $result->fetchAll();
            $result->closeCursor();
            
            return $documents ?: [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Add document to case
     */
    public function addCaseDocument(int $caseId, array $file): int {
        if (!$this->security->canEditCases()) {
            throw new NotPermittedException('User cannot add documents');
        }

        $qb = $this->db->getQueryBuilder();
        $now = (new \DateTimeImmutable())->format('Y-m-d H:i:s');

        $qb->insert('lawcases_documents')
            ->setValue('case_id', $qb->createNamedParameter($caseId, IQueryBuilder::PARAM_INT))
            ->setValue('name', $qb->createNamedParameter($file['name'] ?? '', IQueryBuilder::PARAM_STR))
            ->setValue('path', $qb->createNamedParameter($file['tmp_name'] ?? '', IQueryBuilder::PARAM_STR))
            ->setValue('size', $qb->createNamedParameter($file['size'] ?? 0, IQueryBuilder::PARAM_INT))
            ->setValue('uploaded_at', $qb->createNamedParameter($now, IQueryBuilder::PARAM_STR));

        $qb->executeStatement();
        return (int) $qb->getLastInsertId();
    }

    /**
     * Remove document from case
     */
    public function removeCaseDocument(int $caseId, string $documentId): void {
        if (!$this->security->canEditCases()) {
            throw new NotPermittedException('User cannot remove documents');
        }

        $qb = $this->db->getQueryBuilder();
        $qb->delete('lawcases_documents')
            ->where($qb->expr()->eq('case_id', $qb->createNamedParameter($caseId)))
            ->andWhere($qb->expr()->eq('id', $qb->createNamedParameter($documentId)));

        $qb->executeStatement();
    }

    /**
     * Get case history
     */
    public function getCaseHistory(int $caseId): array {
        try {
            $qb = $this->db->getQueryBuilder();
            $qb->select('*')
                ->from('lawcases_history')
                ->where($qb->expr()->eq('case_id', $qb->createNamedParameter($caseId)))
                ->orderBy('created_at', 'DESC');

            $result = $qb->executeQuery();
            $history = $result->fetchAll();
            $result->closeCursor();
            
            return $history ?: [];
        } catch (\Exception $e) {
            return [];
        }
    }
}
