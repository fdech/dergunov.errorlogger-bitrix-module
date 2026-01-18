<?php

use Bitrix\Main\Config\Option;
use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

$moduleId = 'dergunov.errorlogger';

// Права доступа
$RIGHT = $APPLICATION->GetGroupRight($moduleId);
if ($RIGHT < 'S') {
    $APPLICATION->AuthForm(Loc::getMessage('ACCESS_DENIED'));
}

// Обработка сохранения
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && check_bitrix_sessid()
    && $RIGHT >= 'W'
) {
    // Чекбоксы
    $checkboxOptions = ['enabled', 'log_bitrix_core'];

    foreach ($checkboxOptions as $opt) {
        Option::set($moduleId, $opt, isset($_POST[$opt]) ? 'Y' : 'N');
    }

    // Числовые поля
    $intOptions = ['retention_days', 'duplicate_limit', 'duplicate_interval', 'error_types'];

    foreach ($intOptions as $opt) {
        if (isset($_POST[$opt])) {
            Option::set($moduleId, $opt, (int) $_POST[$opt]);
        }
    }

    // Текстовые поля
    if (isset($_POST['ignore_patterns'])) {
        Option::set($moduleId, 'ignore_patterns', trim($_POST['ignore_patterns']));
    }

    // Очистка кэша
    \Dergunov\ErrorLogger\Config::clearCache();

    // Редирект после сохранения
    LocalRedirect($APPLICATION->GetCurPageParam('saved=Y', ['saved']));
}

// Получаем текущие значения
$enabled = Option::get($moduleId, 'enabled', 'Y');
$logBitrixCore = Option::get($moduleId, 'log_bitrix_core', 'Y');
$retentionDays = Option::get($moduleId, 'retention_days', 30);
$duplicateLimit = Option::get($moduleId, 'duplicate_limit', 10);
$duplicateInterval = Option::get($moduleId, 'duplicate_interval', 60);
$errorTypes = Option::get($moduleId, 'error_types', E_ALL);
$ignorePatterns = Option::get($moduleId, 'ignore_patterns', '');

// Типы ошибок PHP
$errorTypesList = [
    E_ERROR => 'E_ERROR - Фатальные ошибки',
    E_WARNING => 'E_WARNING - Предупреждения',
    E_PARSE => 'E_PARSE - Ошибки парсинга',
    E_NOTICE => 'E_NOTICE - Уведомления',
    E_CORE_ERROR => 'E_CORE_ERROR - Ошибки ядра PHP',
    E_CORE_WARNING => 'E_CORE_WARNING - Предупреждения ядра PHP',
    E_COMPILE_ERROR => 'E_COMPILE_ERROR - Ошибки компиляции',
    E_COMPILE_WARNING => 'E_COMPILE_WARNING - Предупреждения компиляции',
    E_USER_ERROR => 'E_USER_ERROR - Пользовательские ошибки',
    E_USER_WARNING => 'E_USER_WARNING - Пользовательские предупреждения',
    E_USER_NOTICE => 'E_USER_NOTICE - Пользовательские уведомления',
    E_STRICT => 'E_STRICT - Строгий режим',
    E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR - Восстановимые ошибки',
    E_DEPRECATED => 'E_DEPRECATED - Устаревший код',
    E_USER_DEPRECATED => 'E_USER_DEPRECATED - Пользовательское устаревание',
];

// Статистика
$stats = [];
try {
    \Bitrix\Main\Loader::includeModule($moduleId);
    $stats = \Dergunov\ErrorLogger\ErrorLogTable::getStatsBySeverity(7);
    $totalCount = \Dergunov\ErrorLogger\ErrorLogTable::getCount();
} catch (\Exception $e) {
    $totalCount = 0;
}

// Начинаем вывод
$aTabs = [
    [
        'DIV' => 'edit1',
        'TAB' => Loc::getMessage('DERGUNOV_ERRORLOGGER_TAB_SETTINGS'),
        'TITLE' => Loc::getMessage('DERGUNOV_ERRORLOGGER_TAB_SETTINGS_TITLE'),
    ],
    [
        'DIV' => 'edit2',
        'TAB' => Loc::getMessage('DERGUNOV_ERRORLOGGER_TAB_IGNORE'),
        'TITLE' => Loc::getMessage('DERGUNOV_ERRORLOGGER_TAB_IGNORE_TITLE'),
    ],
    [
        'DIV' => 'edit3',
        'TAB' => Loc::getMessage('DERGUNOV_ERRORLOGGER_TAB_STATS'),
        'TITLE' => Loc::getMessage('DERGUNOV_ERRORLOGGER_TAB_STATS_TITLE'),
    ],
];

$tabControl = new CAdminTabControl('tabControl', $aTabs);

?>

<?php if (isset($_GET['saved']) && $_GET['saved'] === 'Y'): ?>
    <div class="adm-info-message"><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_SAVED') ?></div>
<?php endif; ?>

<form method="post" action="<?= $APPLICATION->GetCurPage() ?>?mid=<?= urlencode($moduleId) ?>&lang=<?= LANGUAGE_ID ?>">
    <?= bitrix_sessid_post() ?>

    <?php $tabControl->Begin(); ?>

    <?php $tabControl->BeginNextTab(); ?>

    <tr>
        <td width="40%">
            <label for="enabled"><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_OPT_ENABLED') ?></label>
        </td>
        <td width="60%">
            <input type="checkbox" name="enabled" id="enabled" value="Y" <?= $enabled === 'Y' ? 'checked' : '' ?>>
        </td>
    </tr>

    <tr>
        <td>
            <label for="log_bitrix_core"><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_OPT_LOG_BITRIX_CORE') ?></label>
        </td>
        <td>
            <input type="checkbox" name="log_bitrix_core" id="log_bitrix_core" value="Y" <?= $logBitrixCore === 'Y' ? 'checked' : '' ?>>
        </td>
    </tr>

    <tr>
        <td>
            <label for="retention_days"><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_OPT_RETENTION_DAYS') ?></label>
        </td>
        <td>
            <input type="number" name="retention_days" id="retention_days" value="<?= (int) $retentionDays ?>" min="1" max="365" style="width: 100px;">
            <span class="adm-input-help"><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_OPT_RETENTION_DAYS_HINT') ?></span>
        </td>
    </tr>

    <tr>
        <td>
            <label for="duplicate_limit"><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_OPT_DUPLICATE_LIMIT') ?></label>
        </td>
        <td>
            <input type="number" name="duplicate_limit" id="duplicate_limit" value="<?= (int) $duplicateLimit ?>" min="0" max="1000" style="width: 100px;">
            <span class="adm-input-help"><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_OPT_DUPLICATE_LIMIT_HINT') ?></span>
        </td>
    </tr>

    <tr>
        <td>
            <label for="duplicate_interval"><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_OPT_DUPLICATE_INTERVAL') ?></label>
        </td>
        <td>
            <input type="number" name="duplicate_interval" id="duplicate_interval" value="<?= (int) $duplicateInterval ?>" min="1" max="3600" style="width: 100px;">
            <span class="adm-input-help"><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_OPT_DUPLICATE_INTERVAL_HINT') ?></span>
        </td>
    </tr>

    <tr class="heading">
        <td colspan="2"><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_OPT_ERROR_TYPES_HEADING') ?></td>
    </tr>

    <?php foreach ($errorTypesList as $type => $label): ?>
        <tr>
            <td colspan="2">
                <label>
                    <input type="checkbox" name="error_type_<?= $type ?>" value="<?= $type ?>"
                        <?= ($errorTypes & $type) ? 'checked' : '' ?>
                           onchange="updateErrorTypes()">
                    <?= htmlspecialchars($label) ?>
                </label>
            </td>
        </tr>
    <?php endforeach; ?>

    <input type="hidden" name="error_types" id="error_types" value="<?= (int) $errorTypes ?>">

    <?php $tabControl->BeginNextTab(); ?>

    <tr>
        <td colspan="2">
            <p><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_IGNORE_DESC') ?></p>
            <textarea name="ignore_patterns" id="ignore_patterns" rows="15" style="width: 100%; font-family: monospace;"><?= htmlspecialchars($ignorePatterns) ?></textarea>
        </td>
    </tr>

    <tr>
        <td colspan="2">
            <div class="adm-info-message-wrap">
                <div class="adm-info-message">
                    <strong><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_IGNORE_EXAMPLES') ?></strong>
                    <pre style="margin: 10px 0 0 0; background: #f8f9fa; padding: 10px; border-radius: 4px;">
# Игнорировать deprecated ошибки
message:/deprecated/i

# Игнорировать Undefined index
message:/Undefined index/

# Игнорировать ошибки из модулей Битрикс
file:/bitrix\/modules/

# Игнорировать ошибки из vendor
file:/vendor\//</pre>
                </div>
            </div>
        </td>
    </tr>

    <?php $tabControl->BeginNextTab(); ?>

    <tr>
        <td colspan="2">
            <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 20px;">
                <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; min-width: 150px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold; color: #333;"><?= number_format($totalCount) ?></div>
                    <div style="color: #666; margin-top: 5px;"><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_STATS_TOTAL') ?></div>
                </div>

                <div style="background: #dc3545; color: white; padding: 20px; border-radius: 8px; min-width: 150px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold;"><?= number_format($stats['critical'] ?? 0) ?></div>
                    <div style="margin-top: 5px;">Critical (7 дней)</div>
                </div>

                <div style="background: #ffc107; color: #333; padding: 20px; border-radius: 8px; min-width: 150px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold;"><?= number_format($stats['warning'] ?? 0) ?></div>
                    <div style="margin-top: 5px;">Warning (7 дней)</div>
                </div>

                <div style="background: #17a2b8; color: white; padding: 20px; border-radius: 8px; min-width: 150px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold;"><?= number_format($stats['notice'] ?? 0) ?></div>
                    <div style="margin-top: 5px;">Notice (7 дней)</div>
                </div>

                <div style="background: #6c757d; color: white; padding: 20px; border-radius: 8px; min-width: 150px; text-align: center;">
                    <div style="font-size: 36px; font-weight: bold;"><?= number_format($stats['info'] ?? 0) ?></div>
                    <div style="margin-top: 5px;">Info (7 дней)</div>
                </div>
            </div>

            <a href="/bitrix/admin/dergunov_errorlogger_logs.php" class="adm-btn adm-btn-save">
                <?= Loc::getMessage('DERGUNOV_ERRORLOGGER_VIEW_LOGS') ?>
            </a>
        </td>
    </tr>

    <?php $tabControl->Buttons(); ?>

    <input type="submit" name="save" value="<?= Loc::getMessage('DERGUNOV_ERRORLOGGER_BTN_SAVE') ?>" class="adm-btn-save">
    <input type="reset" name="reset" value="<?= Loc::getMessage('DERGUNOV_ERRORLOGGER_BTN_RESET') ?>">

    <?php $tabControl->End(); ?>

</form>

<script>
    function updateErrorTypes() {
        var total = 0;
        <?php foreach ($errorTypesList as $type => $label): ?>
        if (document.querySelector('input[name="error_type_<?= $type ?>"]').checked) {
            total |= <?= $type ?>;
        }
        <?php endforeach; ?>
        document.getElementById('error_types').value = total;
    }
</script>
