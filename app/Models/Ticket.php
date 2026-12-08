<?php

namespace App\Models;

use App\Enums\TicketPriority as EnumsTicketPriority;
use App\Enums\TicketStatus as EnumsTicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Ticket extends Model
{

    public const UPDATED_AT = null;

    protected $primaryKey = 'id';

    protected $fillable = [
        'number', 'subject', 'description', 'category_id', 'priority', 'status', 'customer_id', 'assigned_agent_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => EnumsTicketStatus::class,
            'priority' => EnumsTicketPriority::class       
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket) {
            if (empty($ticket->number)) {
                $nextId = (static::max('id') ?? 0) + 1;
                $ticket->number = 'TKT-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(TicketActivity::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(TicketAttachment::class, 'attachable');
    }

    public function scopeFilter(Builder $query, array $filters): void
    {
        $query->when($filters['search'] ?? false, function (Builder $query, string $search) {
            $query->where(function (Builder $q) use ($search) {
                $q->where('number', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%");
            });
        });

        $query->when($filters['status'] ?? false, function (Builder $query, $status) {
            $query->where('status', $status);
        });

        $query->when($filters['priority'] ?? false, function (Builder $query, $priority) {
            $query->where('priority', $priority);
        });

        $query->when($filters['category_id'] ?? false, function (Builder $query, $categoryId) {
            $query->where('category_id', $categoryId);
        });
    }
}
