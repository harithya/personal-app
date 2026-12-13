<?php

namespace App\Models;

use App\Enums\WhatsAppDeviceStatus;
use App\Models\Concerns\ScopedToAuthenticatedUser;
use Database\Factories\WhatsAppDeviceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $gowa_device_id
 * @property string $name
 * @property string|null $phone_number
 * @property WhatsAppDeviceStatus $status
 * @property Carbon|null $last_connected_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'gowa_device_id', 'name', 'avatar_url', 'phone_number', 'status', 'last_connected_at'])]
class WhatsAppDevice extends Model
{
    /** @use HasFactory<WhatsAppDeviceFactory> */
    use HasFactory, ScopedToAuthenticatedUser;

    protected $table = 'whatsapp_devices';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WhatsAppDeviceStatus::class,
            'last_connected_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<WhatsAppChat, $this>
     */
    public function chats(): HasMany
    {
        return $this->hasMany(WhatsAppChat::class, 'whatsapp_device_id');
    }

    public function isConnected(): bool
    {
        return $this->status->isConnected();
    }

    public function getRouteKeyName(): string
    {
        return 'gowa_device_id';
    }
}
