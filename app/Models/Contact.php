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
 * @property int|null $contact_status_id
 * @property int|null $contact_organization_id
 * @property string $name
 * @property string|null $phone
 * @property string|null $phone_normalized
 * @property string|null $email
 * @property string|null $avatar_url
 * @property string|null $notes
 * @property-read ContactStatus|null $status
 * @property-read ContactOrganization|null $organization
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id',
    'contact_status_id',
    'contact_organization_id',
    'name',
    'phone',
    'phone_normalized',
    'email',
    'avatar_url',
    'notes',
])]
class Contact extends Model
{
    use ScopedToAuthenticatedUser;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<ContactStatus, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(ContactStatus::class, 'contact_status_id');
    }

    /**
     * @return BelongsTo<ContactOrganization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(ContactOrganization::class, 'contact_organization_id');
    }

    public function timelineNotes(): HasMany
    {
        return $this->hasMany(ContactNote::class)->latest();
    }
}
