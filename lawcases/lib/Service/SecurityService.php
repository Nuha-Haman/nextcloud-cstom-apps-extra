<?php

declare(strict_types=1);

namespace OCA\LawCases\Service;

use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserSession;

use OCP\AppFramework\Http\NotAuthenticatedException;
use OCP\AppFramework\Http\NotPermittedException;

class SecurityService {

    public function __construct(
        private IGroupManager $groupManager,
        private IUserSession $userSession,
    ) {}

    /**
     * Retrieve the currently authenticated user or throw.
     */
    private function getUserOrThrow(): IUser {
        $user = $this->userSession->getUser();
        if ($user === null) {
            throw new NotAuthenticatedException('User is not logged in');
        }
        return $user;
    }

    /**
     * Return the current user's ID.
     */
    public function getUserId(): string {
        return $this->getUserOrThrow()->getUID();
    }

    /**
     * Check if the current user is inside one of the allowed groups.
     */
    public function assertInGroups(array $groups): void {
        $uid = $this->getUserId();

        foreach ($groups as $group) {
            if ($this->groupManager->isInGroup($uid, $group)) {
                return;
            }
        }

        throw new NotPermittedException('Access denied: user not in allowed groups');
    }

    public function isInGroup(string $group): bool {
        $user = $this->userSession->getUser();
        if ($user === null) {
            return false;
        }
        return $this->groupManager->isInGroup($user->getUID(), $group);
    }

    public function isLawyer(): bool {
        return $this->isInGroup('Lawyer');
    }

    public function isAssistant(): bool {
        return $this->isInGroup('assistants');
    }

    /**
     * All law staff (Lawyer + assistants).
     */
    public function isLawStaff(): bool {
        return $this->isLawyer() || $this->isAssistant();
    }

    /**
     * Throw if not law staff.
     */
    public function assertLawStaff(): void {
        if (!$this->isLawStaff()) {
            throw new NotPermittedException('Access restricted to law firm staff');
        }
    }

    /**
     * Edit permissions.
     */
    public function canEditCases(): bool {
        return $this->isLawyer() || $this->isAssistant();
    }

    /**
     * Delete permissions.
     */
    public function canDeleteCases(): bool {
        return $this->isLawyer();
    }
}
