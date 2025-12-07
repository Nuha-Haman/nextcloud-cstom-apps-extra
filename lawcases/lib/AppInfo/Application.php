<?php

declare(strict_types=1);

namespace OCA\LawCases\AppInfo;

use OCA\LawCases\Dashboard\CasesWidget;
use OCA\LawCases\Service\SecurityService;
use OCA\LawCases\Service\CaseService;

use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

use OCP\IDBConnection;
use OCP\IGroupManager;
use OCP\IUserSession;

class Application extends App implements IBootstrap {
    public const APP_ID = 'lawcases';

    public function __construct() {
        parent::__construct(self::APP_ID);
    }

    /**
     * Register services, widgets, events, etc.
     */
    public function register(IRegistrationContext $context): void {

        // // Register SecurityService (correct constructor order)
        // $context->registerService(SecurityService::class, function ($c) {
        //     return new SecurityService(
        //         $c->get(IGroupManager::class),
        //         $c->get(IUserSession::class),
        //     );
        // });

        // Register CaseService
        $context->registerService(CaseService::class, function ($c) {
            return new CaseService(
                $c->get(IDBConnection::class),
                $c->get(SecurityService::class),
            );
        });

        // Register dashboard widget
        $context->registerDashboardWidget(CasesWidget::class);
    }

    /**
     * Boot is used for runtime hooks
     */
    public function boot(IBootContext $context): void {
        // Nothing needed for now
    }
}
