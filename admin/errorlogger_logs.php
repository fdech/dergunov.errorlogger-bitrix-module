<?php

global $APPLICATION;
require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_before.php';

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use Dergunov\ErrorLogger\ErrorLogTable;
use Dergunov\ErrorLogger\ErrorFormatter;

Loc::loadMessages(__FILE__);

$moduleId = 'dergunov.errorlogger';

// Проверяем права
$RIGHT = $APPLICATION->GetGroupRight($moduleId);
if ($RIGHT < 'R') {
    $APPLICATION->AuthForm(Loc::getMessage('ACCESS_DENIED'));
}

// Подключаем модуль
if (!Loader::includeModule($moduleId)) {
    die('Module not installed');
}

// Параметры листинга
$sTableID = 'tbl_dergunov_errorlogger';
$oSort = new CAdminSorting($sTableID, 'ID', 'DESC');
$lAdmin = new CAdminList($sTableID, $oSort);

//Наименование пунктов в фильтре
$filterFieldsNames = [
    'find_id',
    'find_severity',
    'find_message',
    'find_file',
    'find_url',
    'find_ip',
    'find_user_id',
    'find_date_from',
    'find_date_to',
];

$lAdmin->InitFilter($filterFieldsNames);

//TODO: Разобраться как применить нормальные описание для фильтра. На текущий момент не работает
//Поле фильтров с их описанием
$filterFields = [
    ['id' => 'find_id', 'name' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_ID')],
    ['id' => 'find_severity', 'name' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_SEVERITY')],
    ['id' => 'find_message', 'name' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_MESSAGE')],
    ['id' => 'find_file', 'name' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_FILE')],
    ['id' => 'find_url', 'name' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_URL')],
    ['id' => 'find_ip', 'name' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_IP')],
    ['id' => 'find_user_id', 'name' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_USER')],
    ['id' => 'find_date_from', 'name' => Loc::getMessage('DERGUNOV_ERRORLOGGER_FILTER_DATE_FROM')],
    ['id' => 'find_date_to', 'name' => Loc::getMessage('DERGUNOV_ERRORLOGGER_FILTER_DATE_TO')],
];

// Построение фильтра для ORM
$filter = [];

if (!empty($find_id)) {
    $filter['ID'] = (int) $find_id;
}

if (!empty($find_severity)) {
    $filter['SEVERITY'] = $find_severity;
}

if (!empty($find_message)) {
    $filter['%MESSAGE'] = $find_message;
}

if (!empty($find_file)) {
    $filter['%FILE'] = $find_file;
}

if (!empty($find_url)) {
    $filter['%URL'] = $find_url;
}

if (!empty($find_ip)) {
    $filter['IP'] = $find_ip;
}

if (!empty($find_user_id)) {
    $filter['USER_ID'] = (int) $find_user_id;
}

if (!empty($find_date_from)) {
    $filter['>=CREATED_AT'] = $find_date_from;
}

if (!empty($find_date_to)) {
    $filter['<=CREATED_AT'] = $find_date_to . ' 23:59:59';
}

// Обработка групповых действий
if ($lAdmin->EditAction() && $RIGHT >= 'W') {
    // Редактирование не поддерживается
}

if (($arID = $lAdmin->GroupAction()) && $RIGHT >= 'W') {
    if ($_REQUEST['action_target'] === 'selected') {
        $rsData = ErrorLogTable::getList([
            'select' => ['ID'],
            'filter' => $filter,
        ]);
        while ($arRes = $rsData->fetch()) {
            $arID[] = $arRes['ID'];
        }
    }

    foreach ($arID as $id) {
        if (empty($id)) {
            continue;
        }

        $id = (int) $id;

        switch ($_REQUEST['action']) {
            case 'delete':
                ErrorLogTable::delete($id);
                break;
        }
    }
}

// Заголовки таблицы
$headers = [
    ['id' => 'ID', 'content' => 'ID', 'sort' => 'ID', 'default' => true],
    ['id' => 'CREATED_AT', 'content' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_DATE'), 'sort' => 'CREATED_AT', 'default' => true],
    ['id' => 'SEVERITY', 'content' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_SEVERITY'), 'sort' => 'SEVERITY', 'default' => true],
    ['id' => 'ERROR_TYPE_NAME', 'content' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_TYPE'), 'sort' => 'ERROR_TYPE_NAME', 'default' => true],
    ['id' => 'MESSAGE', 'content' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_MESSAGE'), 'sort' => 'MESSAGE', 'default' => true],
    ['id' => 'FILE', 'content' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_FILE'), 'sort' => 'FILE', 'default' => true],
    ['id' => 'LINE', 'content' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_LINE'), 'sort' => 'LINE', 'default' => true],
    ['id' => 'URL', 'content' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_URL'), 'default' => false],
    ['id' => 'IP', 'content' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_IP'), 'default' => false],
    ['id' => 'USER_ID', 'content' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_USER'), 'default' => false],
    ['id' => 'REQUEST_METHOD', 'content' => Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_METHOD'), 'default' => false],
    ['id' => 'IS_AJAX', 'content' => 'AJAX', 'default' => false],
];

$lAdmin->AddHeaders($headers);

// Получение данных
$nav = new \Bitrix\Main\UI\AdminPageNavigation('nav-errorlogger');

$rsData = ErrorLogTable::getList([
    'select' => ['*'],
    'filter' => $filter,
    'order' => [$by => $order],
    'count_total' => true,
    'offset' => $nav->getOffset(),
    'limit' => $nav->getLimit(),
]);

$nav->setRecordCount($rsData->getCount());

$lAdmin->setNavigation(
    $nav,
    Loc::getMessage('DERGUNOV_ERRORLOGGER_PAGE_TITLE'),
    false  // showAllways
);

while ($arRes = $rsData->fetch()) {
    $row = &$lAdmin->AddRow($arRes['ID'], $arRes);

    $row->AddViewField('ID', $arRes['ID']);
    $row->AddViewField('CREATED_AT', ErrorFormatter::formatDateTime($arRes['CREATED_AT']));
    $row->AddViewField('SEVERITY', ErrorFormatter::formatSeverity($arRes['SEVERITY']));
    $row->AddViewField('ERROR_TYPE_NAME', '<code>' . htmlspecialchars($arRes['ERROR_TYPE_NAME'] ?? '') . '</code>');
    $row->AddViewField('MESSAGE', '<span title="' . htmlspecialchars($arRes['MESSAGE']) . '">' . ErrorFormatter::formatMessage($arRes['MESSAGE']) . '</span>');
    $row->AddViewField('FILE', '<span title="' . htmlspecialchars($arRes['FILE'] ?? '') . '">' . ErrorFormatter::formatFilePath($arRes['FILE'] ?? '') . '</span>');
    $row->AddViewField('LINE', $arRes['LINE']);
    $row->AddViewField('URL', ErrorFormatter::formatUrl($arRes['URL']));
    $row->AddViewField('IP', ErrorFormatter::formatIp($arRes['IP']));
    $row->AddViewField('USER_ID', ErrorFormatter::formatUser($arRes['USER_ID'], $arRes['USER_LOGIN'], $arRes['IS_ADMIN']));
    $row->AddViewField('REQUEST_METHOD', '<code>' . htmlspecialchars($arRes['REQUEST_METHOD'] ?? '') . '</code>');
    $row->AddViewField('IS_AJAX', $arRes['IS_AJAX'] === 'Y' ? 'Да' : 'Нет');

    // Действия
    $arActions = [];

    $arActions[] = [
        'ICON' => 'view',
        'TEXT' => Loc::getMessage('DERGUNOV_ERRORLOGGER_ACTION_VIEW'),
        'ACTION' => $lAdmin->ActionDoGroup($arRes['ID'], 'view'),
        'ONCLICK' => 'showErrorDetail(' . $arRes['ID'] . ')',
    ];

    if ($RIGHT >= 'W') {
        $arActions[] = [
            'SEPARATOR' => true,
        ];
        $arActions[] = [
            'ICON' => 'delete',
            'TEXT' => Loc::getMessage('DERGUNOV_ERRORLOGGER_ACTION_DELETE'),
            'ACTION' => "if(confirm('" . Loc::getMessage('DERGUNOV_ERRORLOGGER_CONFIRM_DELETE') . "')) " . $lAdmin->ActionDoGroup($arRes['ID'], 'delete'),
        ];
    }

    $row->AddActions($arActions);
}

// Групповые действия
$lAdmin->AddGroupActionTable([
    'delete' => Loc::getMessage('DERGUNOV_ERRORLOGGER_ACTION_DELETE'),
]);

// Контекстное меню
$aContext = [
    [
        'TEXT' => Loc::getMessage('DERGUNOV_ERRORLOGGER_BTN_SETTINGS'),
        'LINK' => '/bitrix/admin/settings.php?mid=' . urlencode($moduleId) . '&lang=' . LANGUAGE_ID,
        'ICON' => 'btn_settings',
    ],
];

$lAdmin->AddAdminContextMenu($aContext);

$lAdmin->CheckListMode();

// Заголовок страницы
$APPLICATION->SetTitle(Loc::getMessage('DERGUNOV_ERRORLOGGER_PAGE_TITLE'));

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_admin_after.php';

?>

<!-- Панель фильтра -->
<?php
$oFilter = new CAdminFilter($sTableID . '_filter', $filterFieldsNames);
?>

<form name="find_form" method="get" action="<?= $APPLICATION->GetCurPage() ?>">
    <?php $oFilter->Begin(); ?>

    <tr>
        <td><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_ID') ?>:</td>
        <td><input type="text" name="find_id" value="<?= htmlspecialchars($find_id ?? '') ?>" size="10"></td>
    </tr>
    <tr>
        <td><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_SEVERITY') ?>:</td>
        <td>
            <select name="find_severity">
                <option value=""><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_FILTER_ALL') ?></option>
                <option value="critical" <?= ($find_severity ?? '') === 'critical' ? 'selected' : '' ?>>Critical</option>
                <option value="warning" <?= ($find_severity ?? '') === 'warning' ? 'selected' : '' ?>>Warning</option>
                <option value="notice" <?= ($find_severity ?? '') === 'notice' ? 'selected' : '' ?>>Notice</option>
                <option value="info" <?= ($find_severity ?? '') === 'info' ? 'selected' : '' ?>>Info</option>
            </select>
        </td>
    </tr>
    <tr>
        <td><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_MESSAGE') ?>:</td>
        <td><input type="text" name="find_message" value="<?= htmlspecialchars($find_message ?? '') ?>" size="50"></td>
    </tr>
    <tr>
        <td><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_FILE') ?>:</td>
        <td><input type="text" name="find_file" value="<?= htmlspecialchars($find_file ?? '') ?>" size="50"></td>
    </tr>
    <tr>
        <td><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_URL') ?>:</td>
        <td><input type="text" name="find_url" value="<?= htmlspecialchars($find_url ?? '') ?>" size="50"></td>
    </tr>
    <tr>
        <td><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_IP') ?>:</td>
        <td><input type="text" name="find_ip" value="<?= htmlspecialchars($find_ip ?? '') ?>" size="20"></td>
    </tr>
    <tr>
        <td><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_COL_USER') ?> ID:</td>
        <td><input type="text" name="find_user_id" value="<?= htmlspecialchars($find_user_id ?? '') ?>" size="10"></td>
    </tr>
    <tr>
        <td><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_FILTER_DATE_FROM') ?>:</td>
        <td><?php echo CalendarDate('find_date_from', $find_date_from ?? '', 'find_form', '20'); ?></td>
    </tr>
    <tr>
        <td><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_FILTER_DATE_TO') ?>:</td>
        <td><?php echo CalendarDate('find_date_to', $find_date_to ?? '', 'find_form', '20'); ?></td>
    </tr>

    <?php
    $oFilter->Buttons([
        'table_id' => $sTableID,
        'url' => $APPLICATION->GetCurPage(),
        'form' => 'find_form',
    ]);
    $oFilter->End();
    ?>
</form>

<?php $lAdmin->DisplayList(); ?>

<!-- Модальное окно для просмотра деталей -->
<div id="error-detail-modal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 10000; overflow: auto;">
    <div style="background: white; margin: 50px auto; max-width: 900px; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
        <div style="padding: 15px 20px; background: #f0f0f0; border-bottom: 1px solid #ddd; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0;"><?= Loc::getMessage('DERGUNOV_ERRORLOGGER_DETAIL_TITLE') ?></h3>
            <button onclick="closeErrorDetail()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <div id="error-detail-content" style="padding: 20px; max-height: 70vh; overflow: auto;">
            Загрузка...
        </div>
    </div>
</div>

<script>
    function showErrorDetail(id) {
        document.getElementById('error-detail-modal').style.display = 'block';
        document.getElementById('error-detail-content').innerHTML = 'Загрузка...';

        BX.ajax.get(
            '<?= $APPLICATION->GetCurPage() ?>?ajax=detail&id=' + id,
            function (result) {
                document.getElementById('error-detail-content').innerHTML = result;
            }
        );
    }

    function closeErrorDetail() {
        document.getElementById('error-detail-modal').style.display = 'none';
    }

    document.getElementById('error-detail-modal').addEventListener('click', function (e) {
        if (e.target === this) {
            closeErrorDetail();
        }
    });
</script>

<?php

// AJAX-запрос для получения деталей
if ($_GET['ajax'] === 'detail' && !empty($_GET['id'])) {
    $id = (int) $_GET['id'];
    $item = ErrorLogTable::getById($id)->fetch();

    if ($item) {
        ?>
        <style>
            .detail-section {
                margin-bottom: 20px;
            }

            .detail-section h4 {
                margin: 0 0 10px 0;
                padding: 8px 12px;
                background: #f5f5f5;
                border-left: 4px solid #0d6efd;
            }

            .detail-table {
                width: 100%;
                border-collapse: collapse;
            }

            .detail-table td {
                padding: 8px 12px;
                border-bottom: 1px solid #eee;
                vertical-align: top;
            }

            .detail-table td:first-child {
                width: 150px;
                font-weight: bold;
                color: #666;
            }
        </style>

        <div class="detail-section">
            <h4>🔴 <?= Loc::getMessage('DERGUNOV_ERRORLOGGER_DETAIL_ERROR') ?></h4>
            <table class="detail-table">
                <tr>
                    <td>Severity</td>
                    <td><?= ErrorFormatter::formatSeverity($item['SEVERITY']) ?></td>
                </tr>
                <tr>
                    <td>Тип</td>
                    <td><code><?= htmlspecialchars($item['ERROR_TYPE_NAME'] ?? '') ?></code></td>
                </tr>
                <tr>
                    <td>Сообщение</td>
                    <td style="word-break: break-all;"><?= htmlspecialchars($item['MESSAGE']) ?></td>
                </tr>
                <tr>
                    <td>Файл</td>
                    <td><code><?= htmlspecialchars($item['FILE'] ?? '') ?></code></td>
                </tr>
                <tr>
                    <td>Строка</td>
                    <td><?= $item['LINE'] ?></td>
                </tr>
            </table>
        </div>

        <div class="detail-section">
            <h4>🌐 <?= Loc::getMessage('DERGUNOV_ERRORLOGGER_DETAIL_REQUEST') ?></h4>
            <table class="detail-table">
                <tr>
                    <td>URL</td>
                    <td style="word-break: break-all;"><?= ErrorFormatter::formatUrl($item['URL'], 200) ?></td>
                </tr>
                <tr>
                    <td>Метод</td>
                    <td><code><?= htmlspecialchars($item['REQUEST_METHOD'] ?? '') ?></code></td>
                </tr>
                <tr>
                    <td>IP</td>
                    <td><?= ErrorFormatter::formatIp($item['IP']) ?></td>
                </tr>
                <tr>
                    <td>User Agent</td>
                    <td style="font-size: 11px;"><?= htmlspecialchars($item['USER_AGENT'] ?? '') ?></td>
                </tr>
                <tr>
                    <td>AJAX</td>
                    <td><?= $item['IS_AJAX'] === 'Y' ? 'Да' : 'Нет' ?></td>
                </tr>
                <?php if (!empty($item['GET_PARAMS'])): ?>
                    <tr>
                        <td>GET</td>
                        <td><?= ErrorFormatter::formatJsonData($item['GET_PARAMS']) ?></td>
                    </tr>
                <?php endif; ?>
                <?php if (!empty($item['POST_PARAMS'])): ?>
                    <tr>
                        <td>POST</td>
                        <td><?= ErrorFormatter::formatJsonData($item['POST_PARAMS']) ?></td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>

        <div class="detail-section">
            <h4>👤 <?= Loc::getMessage('DERGUNOV_ERRORLOGGER_DETAIL_USER') ?></h4>
            <table class="detail-table">
                <tr>
                    <td>Пользователь</td>
                    <td><?= ErrorFormatter::formatUser($item['USER_ID'], $item['USER_LOGIN'], $item['IS_ADMIN']) ?></td>
                </tr>
                <tr>
                    <td>Группы</td>
                    <td><?= htmlspecialchars($item['USER_GROUPS'] ?? '') ?: '—' ?></td>
                </tr>
            </table>
        </div>

        <div class="detail-section">
            <h4>⚙️ <?= Loc::getMessage('DERGUNOV_ERRORLOGGER_DETAIL_SYSTEM') ?></h4>
            <table class="detail-table">
                <tr>
                    <td>Дата</td>
                    <td><?= ErrorFormatter::formatDateTime($item['CREATED_AT']) ?></td>
                </tr>
                <tr>
                    <td>Сайт</td>
                    <td><?= htmlspecialchars($item['SITE_ID'] ?? '') ?></td>
                </tr>
                <tr>
                    <td>Язык</td>
                    <td><?= htmlspecialchars($item['LANGUAGE_ID'] ?? '') ?></td>
                </tr>
                <tr>
                    <td>Память</td>
                    <td><?= htmlspecialchars($item['MEMORY_CURRENT'] ?? '') ?> (пик: <?= htmlspecialchars($item['MEMORY_PEAK'] ?? '') ?>)</td>
                </tr>
            </table>
        </div>

        <?php if (!empty($item['STACK_TRACE'])): ?>
            <div class="detail-section">
                <h4>📋 Stack Trace</h4>
                <?= ErrorFormatter::formatStackTrace($item['STACK_TRACE']) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($item['EXTRA_DATA'])): ?>
            <div class="detail-section">
                <h4>📎 <?= Loc::getMessage('DERGUNOV_ERRORLOGGER_DETAIL_EXTRA') ?></h4>
                <?= ErrorFormatter::formatJsonData($item['EXTRA_DATA']) ?>
            </div>
        <?php endif; ?>

        <?php
    } else {
        echo '<p>Запись не найдена</p>';
    }

    die();
}

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_admin.php';
