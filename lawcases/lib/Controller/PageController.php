<?php

declare(strict_types=1);

namespace OCA\LawCases\Controller;

use OCA\LawCases\AppInfo\Application;
use OCA\LawCases\Service\SecurityService as Security;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IL10N;
use OCP\IRequest;
use OCP\Util;

class PageController extends Controller {

    public function __construct(
        string $appName,
        IRequest $request,
        private IL10N $l,
        private Security $security,
    ) {
        parent::__construct($appName, $request);
    }

    /**
     * @NoAdminRequired
     * @NoCSRFRequired
     */
    public function index(): TemplateResponse {

        // if (!$this->security->isLawStaff()) {
        //     return new TemplateResponse(
        //         Application::APP_ID,
        //         'forbidden',
        //         [],
        //         '403'
        //     );
        // }

        Util::addScript(Application::APP_ID, 'lawcases-main');
        Util::addStyle(Application::APP_ID, 'lawcases-main');

        return new TemplateResponse(Application::APP_ID, 'main', [
            'id-app-content' => '#app-content',
            'id-app-navigation' => null,
            'pageTitle' => $this->l->t('Law Cases'),
        ]);
    }
}
