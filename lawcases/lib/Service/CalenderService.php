<?php

declare(strict_types=1);

namespace OCA\LawCases\Service;

class CalendarService {

	public function createEventForCase(int $caseId, array $data): ?string {
		// Later: integrate with Calendar / CalDAV APIs
		return null;
	}
}
