<?php

declare(strict_types=1);

namespace OCA\LawCases\Service;

use OCP\Contacts\IManager;

class ContactService {

	public function __construct(
		private IManager $contactsManager,
	) {}

	public function search(string $query): array {
		return $this->contactsManager->search($query, ['FN', 'EMAIL'], 20);
	}
}
