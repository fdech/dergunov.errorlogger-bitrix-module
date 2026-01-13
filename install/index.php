<?php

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

        $this->MODULE_NAME = Loc::getMessage('DERGUNOV_ERRORLOGGER_MODULE_NAME');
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

}