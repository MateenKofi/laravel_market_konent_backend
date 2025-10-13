<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    /**
     * Log model creation
     */
    protected function logCreated(Model $model, array $metadata = null): void
    {
        AuditLog::log('create', $model, null, $model->toArray(), $metadata);
    }

    /**
     * Log model update
     */
    protected function logUpdated(Model $model, array $oldValues, array $metadata = null): void
    {
        AuditLog::log('update', $model, $oldValues, $model->toArray(), $metadata);
    }

    /**
     * Log model deletion
     */
    protected function logDeleted(Model $model, array $metadata = null): void
    {
        AuditLog::log('delete', $model, $model->toArray(), null, $metadata);
    }

    /**
     * Log custom action
     */
    protected function logAction(string $action, Model $model = null, array $metadata = null): void
    {
        AuditLog::log($action, $model, null, null, $metadata);
    }
}
