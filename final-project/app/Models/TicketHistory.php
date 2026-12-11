<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketHistory extends Model
{
    public $timestamps = false;

    public const ACTION_ASSIGNED = 'assigned';
    public const ACTION_STATUS_CHANGED = 'status_changed';
    public const ACTION_DELETED = 'deleted';

    protected $fillable = [
        'ticket_id',
        'actor_id',
        'action',
        'old_value',
        'new_value',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
