<?php

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

$moduleId = 'dergunov.errorlogger';

global $APPLICATION;
$RIGHT = $APPLICATION->GetGroupRight($moduleId);

if ($RIGHT >= 'R') {
    $aMenu = [
        'parent_menu' => 'global_menu_settings', // Раздел "Настройки"
        'section' => 'dergunov_errorlogger',
        'sort' => 1000, // В конце списка
        'text' => Loc::getMessage('DERGUNOV_ERRORLOGGER_MENU_TEXT'),
        'title' => Loc::getMessage('DERGUNOV_ERRORLOGGER_MENU_TITLE'),
        'url' => 'dergunov_errorlogger_logs.php',
        'icon' => 'sys_menu_icon',
        'page_icon' => 'sys_page_icon',
        'items_id' => 'menu_dergunov_errorlogger',
        'items' => [
            [
                'text' => Loc::getMessage('DERGUNOV_ERRORLOGGER_MENU_LOGS'),
                'url' => 'dergunov_errorlogger_logs.php',
                'more_url' => ['dergunov_errorlogger_logs.php'],
                'title' => Loc::getMessage('DERGUNOV_ERRORLOGGER_MENU_LOGS_TITLE'),
            ],
            [
                'text' => Loc::getMessage('DERGUNOV_ERRORLOGGER_MENU_SETTINGS'),
                'url' => 'settings.php?mid=' . urlencode($moduleId) . '&lang=' . LANGUAGE_ID,
                'title' => Loc::getMessage('DERGUNOV_ERRORLOGGER_MENU_SETTINGS_TITLE'),
            ],
        ],
    ];

    return $aMenu;
}

return false;