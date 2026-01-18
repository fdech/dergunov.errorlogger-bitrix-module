<?php

namespace Dergunov\ErrorLogger;

use Bitrix\Main\Entity;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\TextField;
use Bitrix\Main\SystemException;
use Bitrix\Main\Type\DateTime;

/**
 * ORM-класс для таблицы dergunov_errorlogger_log
 *
 * @method static \Bitrix\Main\ORM\Query\Result getList(array $parameters = [])
 * @method static \Bitrix\Main\ORM\Data\AddResult add(array $data)
 * @method static \Bitrix\Main\ORM\Data\UpdateResult update($primary, array $data)
 * @method static \Bitrix\Main\ORM\Data\DeleteResult delete($primary)
 * @method static int getCount(array $filter = [], array $cache = [])
 */
class ErrorLogTable extends DataManager
{

    public static function getTableName(): string
    {
        return 'dergunov_errorlogger_log';
    }

    /**
     * Возвращает описание полей таблицы
     * @throws SystemException
     */
    public static function getMap(): array
    {
        return [
            new IntegerField('ID', [
                'primary' => true,
                'autocomplete' => true,
                'title' => 'ID',
            ]),

            new DatetimeField('CREATED_AT', [
                'required' => true,
                'default_value' => static function () {
                    return new DateTime();
                },
                'title' => 'Дата создания',
            ]),

            new StringField('SEVERITY', [
                'required' => true,
                'size' => 20,
                'default_value' => 'error',
                'title' => 'Уровень серьёзности',
            ]),

            new IntegerField('ERROR_TYPE', [
                'title' => 'Тип PHP ошибки',
            ]),

            new StringField('ERROR_TYPE_NAME', [
                'size' => 50,
                'title' => 'Название типа ошибки',
            ]),

            new TextField('MESSAGE', [
                'required' => true,
                'title' => 'Сообщение об ошибке',
            ]),

            new StringField('FILE', [
                'size' => 500,
                'title' => 'Файл',
            ]),

            new IntegerField('LINE', [
                'title' => 'Строка',
            ]),

            new StringField('URL', [
                'size' => 2000,
                'title' => 'URL запроса',
            ]),

            new StringField('REQUEST_METHOD', [
                'size' => 10,
                'title' => 'HTTP метод',
            ]),

            new StringField('IP', [
                'size' => 45,
                'title' => 'IP адрес',
            ]),

            new StringField('USER_AGENT', [
                'size' => 500,
                'title' => 'User Agent',
            ]),

            new StringField('IS_AJAX', [
                'size' => 1,
                'default_value' => 'N',
                'title' => 'AJAX запрос',
            ]),

            new TextField('GET_PARAMS', [
                'title' => 'GET параметры (JSON)',
                'serialized' => true,
            ]),

            new TextField('POST_PARAMS', [
                'title' => 'POST параметры (JSON)',
                'serialized' => true,
            ]),

            new IntegerField('USER_ID', [
                'title' => 'ID пользователя',
            ]),

            new StringField('USER_LOGIN', [
                'size' => 100,
                'title' => 'Логин пользователя',
            ]),

            new StringField('IS_ADMIN', [
                'size' => 1,
                'default_value' => 'N',
                'title' => 'Администратор',
            ]),

            new TextField('USER_GROUPS', [
                'title' => 'Группы пользователя',
            ]),

            new StringField('SITE_ID', [
                'size' => 2,
                'title' => 'ID сайта',
            ]),

            new StringField('LANGUAGE_ID', [
                'size' => 2,
                'title' => 'ID языка',
            ]),

            new TextField('STACK_TRACE', [
                'title' => 'Stack trace',
            ]),

            new StringField('MEMORY_CURRENT', [
                'size' => 50,
                'title' => 'Текущая память',
            ]),

            new StringField('MEMORY_PEAK', [
                'size' => 50,
                'title' => 'Пиковая память',
            ]),

            new TextField('EXTRA_DATA', [
                'title' => 'Дополнительные данные (JSON)',
                'serialized' => true,
            ]),

            new StringField('HASH', [
                'size' => 32,
                'title' => 'Хэш ошибки для дедупликации',
            ]),
        ];
    }

    /**
     * Удаляет записи старше указанного количества дней
     */
    public static function deleteOlderThan(int $days): int
    {
        $connection = \Bitrix\Main\Application::getConnection();
        $tableName = static::getTableName();

        $sql = "DELETE FROM {$tableName} WHERE CREATED_AT < DATE_SUB(NOW(), INTERVAL {$days} DAY)";

        $connection->queryExecute($sql);

        return $connection->getAffectedRowsCount();
    }

    /**
     * Получает статистику по severity
     */
    public static function getStatsBySeverity(int $days = 7): array
    {
        $connection = \Bitrix\Main\Application::getConnection();
        $tableName = static::getTableName();

        $sql = "SELECT SEVERITY, COUNT(*) as CNT
                FROM {$tableName}
                WHERE CREATED_AT >= DATE_SUB(NOW(), INTERVAL {$days} DAY)
                GROUP BY SEVERITY";

        $result = $connection->query($sql);
        $stats = [];

        while ($row = $result->fetch()) {
            $stats[$row['SEVERITY']] = (int) $row['CNT'];
        }

        return $stats;
    }
}
