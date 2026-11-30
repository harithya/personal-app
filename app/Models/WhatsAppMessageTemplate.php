<?php

namespace App\Models;

use App\Models\Concerns\ScopedToAuthenticatedUser;
use Database\Factories\WhatsAppMessageTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $shortcut
 * @property string $body
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'name', 'shortcut', 'body', 'is_active'])]
class WhatsAppMessageTemplate extends Model
{
    /** @use HasFactory<WhatsAppMessageTemplateFactory> */
    use HasFactory, ScopedToAuthenticatedUser;

    protected $table = 'whatsapp_message_templates';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
