<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use BackedEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title',
    'description',
    'status',
    'priority',
    'creator_id',
    'assignee_id',
    'department_id',
    'resolved_at',
])]
class Ticket extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TicketHistory::class);
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('creator_id', $user->id)
                ->orWhere('assignee_id', $user->id);

            if ($user->isStaff() && $user->department_id !== null) {
                $q->orWhere('department_id', $user->department_id);
            }
        });
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($this->extractEnumValue($filters['status'] ?? null), function (Builder $q, string $status) {
                $q->where('status', $status);
            })
            ->when($this->extractEnumValue($filters['priority'] ?? null), function (Builder $q, string $priority) {
                $q->where('priority', $priority);
            })
            ->when($filters['assignee'] ?? null, function (Builder $q, mixed $assignee) {
                if (is_int($assignee) || (is_string($assignee) && ctype_digit($assignee))) {
                    $q->where('assignee_id', (int) $assignee);
                }
            })
            ->when($filters['keyword'] ?? null, function (Builder $q, mixed $keyword) {
                if (! is_string($keyword) || trim($keyword) === '') {
                    return;
                }

                $escaped = addcslashes(trim($keyword), '\\%_');

                $q->where(function (Builder $sub) use ($escaped) {
                    $sub->where('title', 'like', "%{$escaped}%")
                        ->orWhere('description', 'like', "%{$escaped}%");
                });
            });
    }

    private function extractEnumValue(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }

        return null;
    }
}
