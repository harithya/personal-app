<?php

namespace App\Models;

use App\Models\Concerns\ScopedToAuthenticatedUser;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $color
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'name', 'color', 'sort_order'])]
class ContactStatus extends Model
{
    use ScopedToAuthenticatedUser;

    private const array COLOR_HEX = [
        'slate' => '#64748b',
        'blue' => '#3b82f6',
        'green' => '#22c55e',
        'amber' => '#f59e0b',
        'purple' => '#a855f7',
        'rose' => '#f43f5e',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function hex(): string
    {
        return self::COLOR_HEX[$this->color] ?? '#3b82f6';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Contact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class, 'contact_status_id');
    }
}
