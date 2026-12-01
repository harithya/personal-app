<?php

namespace App\Models;

use Database\Factories\WhatsAppChatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $whatsapp_device_id
 * @property string $jid
 * @property string $name
 * @property bool $is_group
 * @property int $unread_count
 * @property int|null $last_read_message_id
 * @property array<int, array{jid: string, phone: string|null, name: string|null, is_admin: bool}>|null $participants
 * @property Carbon|null $participants_synced_at
 * @property string|null $last_message_preview
 * @property Carbon|null $last_message_at
 * @property Carbon|null $messages_synced_at
 * @property Carbon|null $archived_at
 * @property Carbon|null $pinned_at
 * @property-read Collection<int, WhatsAppLabel> $labels
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['whatsapp_device_id', 'jid', 'name', 'is_group', 'unread_count', 'last_read_message_id', 'participants', 'participants_synced_at', 'last_message_preview', 'last_message_at', 'messages_synced_at', 'archived_at', 'pinned_at'])]
class WhatsAppChat extends Model
{
    /** @use HasFactory<WhatsAppChatFactory> */
    use HasFactory;

    protected $table = 'whatsapp_chats';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_group' => 'boolean',
            'unread_count' => 'integer',
            'last_read_message_id' => 'integer',
            'participants' => 'array',
            'participants_synced_at' => 'datetime',
            'last_message_at' => 'datetime',
            'messages_synced_at' => 'datetime',
            'archived_at' => 'datetime',
            'pinned_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<WhatsAppDevice, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(WhatsAppDevice::class, 'whatsapp_device_id');
    }

    /**
     * @return HasMany<WhatsAppMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class, 'whatsapp_chat_id');
    }

    /**
     * @return BelongsToMany<WhatsAppLabel, $this>
     */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(WhatsAppLabel::class, 'whatsapp_chat_label', 'whatsapp_chat_id', 'whatsapp_label_id')
            ->withTimestamps();
    }
}
