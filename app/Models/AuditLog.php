<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'action',
        'model_type',
        'model_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'metadata',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user who performed the action
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the affected model instance
     */
    public function auditable()
    {
        if ($this->model_type && $this->model_id) {
            return $this->model_type::find($this->model_id);
        }
        return null;
    }

    /**
     * Create a new audit log entry
     */
    public static function log(string $action, Model $model = null, array $oldValues = null, array $newValues = null, array $metadata = null): self
    {
        $user = auth()->user();
        $request = request();

        return static::create([
            'user_id' => $user?->id,
            'action' => $action,
            'model_type' => $model ? get_class($model) : null,
            'model_id' => $model?->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => $metadata,
        ]);
    }

    /**
     * Log user login
     */
    public static function logLogin(User $user, array $metadata = null): self
    {
        $request = request();

        return static::create([
            'user_id' => $user->id,
            'action' => 'login',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => array_merge($metadata ?? [], [
                'login_method' => 'web',
                'user_role' => $user->role,
            ]),
        ]);
    }

    /**
     * Log user logout
     */
    public static function logLogout(User $user, array $metadata = null): self
    {
        $request = request();

        return static::create([
            'user_id' => $user->id,
            'action' => 'logout',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'metadata' => $metadata,
        ]);
    }

    /**
     * Get human readable action description
     */
    public function getActionDescriptionAttribute(): string
    {
        $model = $this->model_type ? class_basename($this->model_type) : 'System';

        return match ($this->action) {
            'create' => "Created {$model}",
            'update' => "Updated {$model}",
            'delete' => "Deleted {$model}",
            'login' => 'User logged in',
            'logout' => 'User logged out',
            default => ucfirst($this->action) . ' ' . $model,
        };
    }

    /**
     * Get changes made (for updates)
     */
    public function getChangesAttribute(): array
    {
        if (!$this->old_values || !$this->new_values) {
            return [];
        }

        $changes = [];
        foreach ($this->new_values as $key => $newValue) {
            $oldValue = data_get($this->old_values, $key);
            if ($oldValue !== $newValue) {
                $changes[$key] = [
                    'old' => $oldValue,
                    'new' => $newValue,
                ];
            }
        }

        return $changes;
    }
}
