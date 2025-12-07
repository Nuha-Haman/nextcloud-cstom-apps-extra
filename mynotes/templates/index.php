<?php

declare(strict_types=1);

use OCP\Util;

Util::addScript(OCA\MyNotes\AppInfo\Application::APP_ID, OCA\MyNotes\AppInfo\Application::APP_ID . '-main');
Util::addStyle(OCA\MyNotes\AppInfo\Application::APP_ID, OCA\MyNotes\AppInfo\Application::APP_ID . '-main');

// $appId = OCA\NoteBook\AppInfo\Application::APP_ID;
// \OCP\Util::addScript($appId, $appId . '-main');
?>

<div id="mynotes"></div>
