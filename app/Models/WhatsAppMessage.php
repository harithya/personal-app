<?php

namespace App\Models;

use App\Enums\WhatsAppMessageDirection;
use App\Enums\WhatsAppMessageStatus;
use Database\Factories\WhatsAppMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $whatsapp_chat_id
 * @property string|null $gowa_message_id
 * @property WhatsAppMessageDirection $direction
 * @property string|null $sender_jid
 * @property string|null $sender_name
 * @property string $type
 * @property string|null $body
 * @property string|null $reply_to_message_id
 * @property string|null $reply_to_sender_jid
 * @property string|null $reply_to_body
 * @property string|null $media_path
 * @property string|null $media_filename
 * @property int|null $media_size
 * @property WhatsAppMessageStatus $status
 * @property bool $is_starred
 * @property Carbon|null $starred_at
 * @property Carbon $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['whatsapp_chat_id', 'gowa_message_id', 'direction', 'sender_jid', 'sender_name', 'type', 'body', 'reply_to_message_id', 'reply_to_sender_jid', 'reply_to_body', 'media_path', 'media_filename', 'media_size', 'status', 'is_starred', 'starred_at', 'sent_at'])]
class WhatsAppMessage extends Model
{
    /** @use HasFactory<WhatsAppMessageFactory> */
    use HasFactory;

    protected $table = 'whatsapp_messages';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => WhatsAppMessageDirection::class,
            'status' => WhatsAppMessageStatus::class,
            'is_starred' => 'boolean',
            'starred_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<WhatsAppChat, $this>
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(WhatsAppChat::class, 'whatsapp_chat_id');
    }

    public function isOutgoing(): bool
    {
        return $this->direction->isOutgoing();
    }
}
