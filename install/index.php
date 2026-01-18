<?php

use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\EventManager;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;

Loc::loadMessages(__FILE__);

/**
 * Класс установки модуля dergunov.errorlogger
 */

//TODO: возможно, переделать $APPLICATION на D7 или стоковый /Exception. Протестировать

class dergunov_errorlogger extends CModule
{
    public $MODULE_ID = 'dergunov.errorlogger';
    public  $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME;
    public $MODULE_DESCRIPTION;
    public $PARTNER_NAME;
    public $PARTNER_URI;

    private const TABLE_NAME = 'dergunov_errorlogger_log';

    public function __construct()
    {
        $arModuleVersion = [];

        include __DIR__ . '/version.php';

        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];

        $this->MODULE_NAME = Loc::getMessage('DERGUNOV_ERRORLOGGER_MODULE_NAME') ?: "Логирование PHP ошибок";
        $this->MODULE_DESCRIPTION = Loc::getMessage('DERGUNOV_ERRORLOGGER_MODULE_DESC');
        $this->PARTNER_NAME = Loc::getMessage('DERGUNOV_ERRORLOGGER_PARTNER_NAME');
        $this->PARTNER_URI = Loc::getMessage('DERGUNOV_ERRORLOGGER_PARTNER_URI');

    }

    public function DoInstall(): bool
    {
        global $APPLICATION;

        if (!$this->checkRequirements()) {
            return false;
        }

        try {
            $this->installDB();
            $this->installEvents();
            $this->installAgents();
            $this->installFiles();

            ModuleManager::registerModule($this->MODULE_ID);

            // настройки по умолчанию
            $this->setDefaultOptions();

            return true;
        } catch (\Exception $e) {
            $APPLICATION->ThrowException($e->getMessage());
            return false;
        }
    }

    public function DoUninstall()
    {
        global $APPLICATION;

        try {
            $this->uninstallAgents();
            $this->uninstallEvents();
            $this->uninstallFiles();
            $this->uninstallDB();

            ModuleManager::unRegisterModule($this->MODULE_ID);

            // Удаляем настройки
            Option::delete($this->MODULE_ID);

            return true;
        } catch (\Exception $e) {
            $APPLICATION->ThrowException($e->getMessage());
            return false;
        }
    }

    private function checkRequirements(): bool
    {
        global $APPLICATION;

        // Проверка версии PHP. На текущий момент проверяем 7.4. В будущем возможно повышение до 8+
        if (version_compare(PHP_VERSION, '7.4.0', '<')) {
            $APPLICATION->ThrowException(
                Loc::getMessage('DERGUNOV_ERRORLOGGER_ERROR_PHP_VERSION')
            );
            return false;
        }

        // Проверка версии Битрикс
        if (!Loader::includeModule('main')) {
            $APPLICATION->ThrowException(
                Loc::getMessage('DERGUNOV_ERRORLOGGER_ERROR_MAIN_MODULE')
            );
            return false;
        }

        return true;
    }

    public function installDB(): void
    {
        $connection = Application::getConnection();
        $tableName = self::TABLE_NAME;

        if ($connection->isTableExists($tableName)) {
            return;
        }

        $sql = "CREATE TABLE `{$tableName}` (
            `ID` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `CREATED_AT` DATETIME NOT NULL,
            `SEVERITY` VARCHAR(20) NOT NULL DEFAULT 'error',
            `ERROR_TYPE` INT(11) DEFAULT NULL,
            `ERROR_TYPE_NAME` VARCHAR(50) DEFAULT NULL,
            `MESSAGE` TEXT NOT NULL,
            `FILE` VARCHAR(500) DEFAULT NULL,
            `LINE` INT(11) DEFAULT NULL,
            `URL` VARCHAR(2000) DEFAULT NULL,
            `REQUEST_METHOD` VARCHAR(10) DEFAULT NULL,
            `IP` VARCHAR(45) DEFAULT NULL,
            `USER_AGENT` VARCHAR(500) DEFAULT NULL,
            `IS_AJAX` CHAR(1) DEFAULT 'N',
            `GET_PARAMS` TEXT DEFAULT NULL,
            `POST_PARAMS` TEXT DEFAULT NULL,
            `USER_ID` INT(11) DEFAULT NULL,
            `USER_LOGIN` VARCHAR(100) DEFAULT NULL,
            `IS_ADMIN` CHAR(1) DEFAULT 'N',
            `USER_GROUPS` VARCHAR(255) DEFAULT NULL,
            `SITE_ID` CHAR(2) DEFAULT NULL,
            `LANGUAGE_ID` CHAR(2) DEFAULT NULL,
            `STACK_TRACE` MEDIUMTEXT DEFAULT NULL,
            `MEMORY_CURRENT` VARCHAR(50) DEFAULT NULL,
            `MEMORY_PEAK` VARCHAR(50) DEFAULT NULL,
            `EXTRA_DATA` TEXT DEFAULT NULL,
            `HASH` CHAR(32) DEFAULT NULL,
            PRIMARY KEY (`ID`),
            INDEX `IX_CREATED_AT` (`CREATED_AT`),
            INDEX `IX_SEVERITY` (`SEVERITY`),
            INDEX `IX_HASH` (`HASH`),
            INDEX `IX_USER_ID` (`USER_ID`),
            INDEX `IX_FILE` (`FILE`(191))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        $connection->queryExecute($sql);
    }

    public function uninstallDB(): void
    {
        $connection = Application::getConnection();
        $tableName = self::TABLE_NAME;

        if ($connection->isTableExists($tableName)) {
            $connection->queryExecute("DROP TABLE `{$tableName}`");
        }
    }

    public function installEvents(): void
    {
        $eventManager = EventManager::getInstance();

        $eventManager->registerEventHandler(
            'main',
            'OnPageStart',
            $this->MODULE_ID,
            '\\Dergunov\\ErrorLogger\\EventHandlers',
            'onPageStart'
        );

        $eventManager->registerEventHandler(
            'main',
            'OnAfterEpilog',
            $this->MODULE_ID,
            '\\Dergunov\\ErrorLogger\\EventHandlers',
            'onAfterEpilog'
        );
    }

    public function uninstallEvents(): void
    {
        $eventManager = EventManager::getInstance();

        $eventManager->unRegisterEventHandler(
            'main',
            'OnPageStart',
            $this->MODULE_ID,
            '\\Dergunov\\ErrorLogger\\EventHandlers',
            'onPageStart'
        );

        $eventManager->unRegisterEventHandler(
            'main',
            'OnAfterEpilog',
            $this->MODULE_ID,
            '\\Dergunov\\ErrorLogger\\EventHandlers',
            'onAfterEpilog'
        );
    }

    public function installAgents(): void
    {
        //Подумать над реализацией\целесообразности агентов
        // Агент очистки старых логов (каждый день в 3:00)
        \CAgent::AddAgent(
            '\\Dergunov\\ErrorLogger\\Agent::cleanOldLogs();',
            $this->MODULE_ID,
            'N',
            86400, // 24 часа
            '',
            'Y',
            ConvertTimeStamp(strtotime('tomorrow 03:00'), 'FULL')
        );

        // Агент сбора статистики (каждый час)
        \CAgent::AddAgent(
            '\\Dergunov\\ErrorLogger\\Agent::collectStats();',
            $this->MODULE_ID,
            'N',
            3600, // 1 час
            '',
            'Y'
        );
    }

    public function uninstallAgents(): void
    {
        \CAgent::RemoveModuleAgents($this->MODULE_ID);
    }

    public function installFiles(): void
    {
        $adminGatewayPath = $_SERVER['DOCUMENT_ROOT'] . '/bitrix/admin/dergunov_errorlogger_logs.php';

        if (!file_exists($adminGatewayPath)) {
            $content = '<?php require $_SERVER["DOCUMENT_ROOT"] . "/local/modules/dergunov.errorlogger/admin/errorlogger_logs.php";';
            file_put_contents($adminGatewayPath, $content);
        }
    }

    public function uninstallFiles(): void
    {
        $adminGatewayPath = $_SERVER['DOCUMENT_ROOT'] . '/bitrix/admin/dergunov_errorlogger_logs.php';

        if (file_exists($adminGatewayPath)) {
            unlink($adminGatewayPath);
        }
    }


    private function setDefaultOptions(): void
    {
        $defaults = [
            'enabled' => 'Y',
            'log_bitrix_core' => 'Y',
            'retention_days' => '30',
            'duplicate_limit' => '10',
            'duplicate_interval' => '60',
            'error_types' => (string) E_ALL,
            'ignore_patterns' => '',
        ];

        foreach ($defaults as $name => $value) {
            Option::set($this->MODULE_ID, $name, $value);
        }
    }

}