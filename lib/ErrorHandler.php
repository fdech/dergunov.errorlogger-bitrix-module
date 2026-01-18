<?php

namespace Dergunov\ErrorLogger;

/**
 * Основной обработчик ошибок
 */
class ErrorHandler
{
    /**
     * Экземпляр синглтона
     */
    private static ?self $instance = null;

    /**
     * Флаг инициализации
     */
    private bool $initialized = false;

    /**
     * Паттерны игнорирования в рантайме
     */
    private array $runtimeIgnorePatterns = [
        'message' => [],
        'file' => [],
    ];

    /**
     * Предыдущий обработчик ошибок
     *
     * @var callable|null
     */
    private $previousErrorHandler = null;

    /**
     * Предыдущий обработчик исключений
     *
     * @var callable|null
     */
    private $previousExceptionHandler = null;

    /**
     * Приватный конструктор (синглтон)
     */
    private function __construct()
    {
    }

    /**
     * Получает экземпляр синглтона
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Инициализирует обработчик
     */
    public function init(): void
    {
        if ($this->initialized || !Config::isEnabled()) {
            return;
        }

        // Устанавливаем обработчик ошибок
        $this->previousErrorHandler = set_error_handler([$this, 'handleError']);

        // Устанавливаем обработчик исключений
        $this->previousExceptionHandler = set_exception_handler([$this, 'handleException']);

        // Регистрируем обработчик фатальных ошибок
        register_shutdown_function([$this, 'handleShutdown']);

        $this->initialized = true;
    }

    /**
     * Обрабатывает PHP ошибки
     */
    public function handleError(int $errno, string $errstr, string $errfile, int $errline): bool
    {
        // Проверяем, подавлена ли ошибка через @
        if (!(error_reporting() & $errno)) {
            return false;
        }

        // Проверяем тип ошибки
        if (!(Config::getErrorTypes() & $errno)) {
            return $this->callPreviousErrorHandler($errno, $errstr, $errfile, $errline);
        }

        // Проверяем, нужно ли логировать ядро Битрикс
        if (!Config::shouldLogBitrixCore() && $this->isBitrixCore($errfile)) {
            return $this->callPreviousErrorHandler($errno, $errstr, $errfile, $errline);
        }

        // Проверяем паттерны игнорирования
        if ($this->shouldIgnore($errstr, $errfile)) {
            return $this->callPreviousErrorHandler($errno, $errstr, $errfile, $errline);
        }

        // Логируем ошибку
        ErrorLogger::logPhpError($errno, $errstr, $errfile, $errline);

        // Вызываем предыдущий обработчик
        return $this->callPreviousErrorHandler($errno, $errstr, $errfile, $errline);
    }

    /**
     * Обрабатывает исключения
     */
    public function handleException(\Throwable $exception): void
    {
        // Проверяем, нужно ли логировать ядро Битрикс
        if (!Config::shouldLogBitrixCore() && $this->isBitrixCore($exception->getFile())) {
            $this->callPreviousExceptionHandler($exception);
            return;
        }

        // Проверяем паттерны игнорирования
        if ($this->shouldIgnore($exception->getMessage(), $exception->getFile())) {
            $this->callPreviousExceptionHandler($exception);
            return;
        }

        // Логируем исключение
        ErrorLogger::logException($exception);

        // Вызываем предыдущий обработчик
        $this->callPreviousExceptionHandler($exception);
    }

    /**
     * Обрабатывает завершение скрипта (ловит фатальные ошибки)
     */
    public function handleShutdown(): void
    {
        $error = error_get_last();

        if ($error === null) {
            return;
        }

        // Только фатальные ошибки
        $fatalErrors = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR;

        if (!($error['type'] & $fatalErrors)) {
            return;
        }

        // Проверяем, нужно ли логировать ядро Битрикс
        if (!Config::shouldLogBitrixCore() && $this->isBitrixCore($error['file'])) {
            return;
        }

        // Проверяем паттерны игнорирования
        if ($this->shouldIgnore($error['message'], $error['file'])) {
            return;
        }

        // Логируем фатальную ошибку
        ErrorLogger::logPhpError(
            $error['type'],
            $error['message'],
            $error['file'],
            $error['line']
        );
    }

    /**
     * Добавляет паттерн игнорирования в рантайме
     */
    public function addIgnorePattern(?string $messagePattern, ?string $filePattern): void
    {
        if ($messagePattern !== null) {
            $this->runtimeIgnorePatterns['message'][] = $messagePattern;
        }

        if ($filePattern !== null) {
            $this->runtimeIgnorePatterns['file'][] = $filePattern;
        }
    }

    /**
     * Проверяет, нужно ли игнорировать ошибку
     */
    private function shouldIgnore(string $message, string $file): bool
    {
        $patterns = Config::getIgnorePatterns();

        // Объединяем с рантайм-паттернами
        $messagePatterns = array_merge(
            $patterns['message'] ?? [],
            $this->runtimeIgnorePatterns['message']
        );

        $filePatterns = array_merge(
            $patterns['file'] ?? [],
            $this->runtimeIgnorePatterns['file']
        );

        // Проверяем паттерны сообщений
        foreach ($messagePatterns as $pattern) {
            if (@preg_match($pattern, $message)) {
                return true;
            }
        }

        // Проверяем паттерны файлов
        foreach ($filePatterns as $pattern) {
            if (@preg_match($pattern, $file)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Проверяет, относится ли файл к ядру Битрикс
     */
    private function isBitrixCore(string $file): bool
    {
        return strpos($file, '/bitrix/modules/') !== false
            || strpos($file, '/bitrix/components/') !== false
            || strpos($file, '/bitrix/templates/') !== false
            || strpos($file, '/bitrix/js/') !== false
            || strpos($file, '\\bitrix\\modules\\') !== false
            || strpos($file, '\\bitrix\\components\\') !== false;
    }

    /**
     * Вызывает предыдущий обработчик ошибок
     */
    private function callPreviousErrorHandler(int $errno, string $errstr, string $errfile, int $errline): bool
    {
        if ($this->previousErrorHandler !== null && is_callable($this->previousErrorHandler)) {
            return call_user_func($this->previousErrorHandler, $errno, $errstr, $errfile, $errline);
        }

        return false;
    }

    /**
     * Вызывает предыдущий обработчик исключений
     */
    private function callPreviousExceptionHandler(\Throwable $exception): void
    {
        if ($this->previousExceptionHandler !== null && is_callable($this->previousExceptionHandler)) {
            call_user_func($this->previousExceptionHandler, $exception);
        }
    }

    /**
     * Очищает старые логи
     */
    public function cleanOldLogs(): int
    {
        $days = Config::getRetentionDays();

        if ($days <= 0) {
            return 0;
        }

        try {
            return ErrorLogTable::deleteOlderThan($days);
        } catch (\Exception $e) {
            return 0;
        }
    }
}