<?php

namespace Warehouse\Api;

use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Error;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Localization\Loc;
use Warehouse\Config\Rights;

/**
 * Class BaseController
 *
 * Base controller for all warehouse API endpoints
 * Provides common filters, validation, and error handling
 *
 * @package Warehouse\Api
 */
abstract class BaseController extends Controller
{
    /**
     * @var ErrorCollection
     */
    protected $errors;

    /**
     * Current employee data
     * @var array|false
     */
    protected $currentEmployee = false;

    /**
     * Configure actions filters
     *
     * @return array
     */
    public function configureActions(): array
    {
        return [
            '*' => [
                'prefilters' => [
                    new ActionFilter\Authentication(),
                    new ActionFilter\Csrf(),
                    new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
                ],
                'postfilters' => [],
            ],
        ];
    }

    /**
     * Controller constructor
     */
    public function __construct()
    {
        parent::__construct();
        $this->errors = new ErrorCollection();
        $this->currentEmployee = Rights::getCurrentEmployee();
    }

    /**
     * Check if user has permission
     *
     * @param string $permission
     * @return bool
     */
    protected function checkPermission(string $permission): bool
    {
        return Rights::checkAccess($permission);
    }

    /**
     * Require permission or add error
     *
     * @param string $permission
     * @return bool
     */
    protected function requirePermission(string $permission): bool
    {
        if (!$this->checkPermission($permission)) {
            $this->errors[] = new Error('Access denied: insufficient permissions', 'ACCESS_DENIED');
            return false;
        }
        return true;
    }

    /**
     * Check if current user is warehouse employee
     *
     * @return bool
     */
    protected function isEmployee(): bool
    {
        return (bool)$this->currentEmployee;
    }

    /**
     * Get current employee data
     *
     * @return array|false
     */
    protected function getEmployee()
    {
        return $this->currentEmployee;
    }

    /**
     * Get current employee ID
     *
     * @return int
     */
    protected function getEmployeeId(): int
    {
        return (int)($this->currentEmployee['ID'] ?? 0);
    }

    /**
     * Get current employee role
     *
     * @return string
     */
    protected function getEmployeeRole(): string
    {
        return (string)($this->currentEmployee['ROLE'] ?? '');
    }

    /**
     * Add error message
     *
     * @param string $message
     * @param string $code
     * @return void
     */
    protected function addErrorMessage(string $message, string $code = ''): void
    {
        $this->errors[] = new Error($message, $code);
    }

    /**
     * Check if there are errors
     *
     * @return bool
     */
    protected function hasErrors(): bool
    {
        return $this->errors->count() > 0;
    }

    /**
     * Return success response
     *
     * @param array $data
     * @return array
     */
    protected function success(array $data = []): array
    {
        return [
            'status' => 'ok',
            'data' => $data,
        ];
    }

    /**
     * Return error response
     *
     * @param string $message
     * @param string $code
     * @return array
     */
    protected function errorResponse(string $message, string $code = ''): array
    {
        $this->addErrorMessage($message, $code);

        return [
            'status' => 'error',
            'errors' => $this->formatErrors(),
        ];
    }

    /**
     * Format errors for response
     *
     * @return array
     */
    protected function formatErrors(): array
    {
        $errors = [];
        foreach ($this->errors as $error) {
            $errors[] = [
                'code' => $error->getCode(),
                'message' => $error->getMessage(),
            ];
        }
        return $errors;
    }

    /**
     * Log action to Bitrix event log
     *
     * @param string $action Action name
     * @param array $context Context data
     * @return void
     */
    protected function logAction(string $action, array $context = []): void
    {
        global $USER;

        $userId = $USER->IsAuthorized() ? (int)$USER->GetID() : 0;

        \CEventLog::Add([
            'AUDIT_TYPE_ID' => 'WAREHOUSE',
            'MODULE_ID' => 'orbita.warehouse',
            'ITEM_ID' => $context['item_id'] ?? '',
            'DESCRIPTION' => $action,
            'USER_ID' => $userId,
        ]);
    }

    /**
     * Validate required fields
     *
     * @param array $data
     * @param array $fields
     * @return bool
     */
    protected function validateRequired(array $data, array $fields): bool
    {
        foreach ($fields as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                $this->addError("Field '{$field}' is required", 'VALIDATION_ERROR');
                return false;
            }
        }
        return true;
    }
}
