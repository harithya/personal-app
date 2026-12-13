<?php

namespace App\Services\Contacts;

use App\Models\Contact;
use App\Models\ContactOrganization;
use App\Models\ContactStatus;
use App\Models\User;
use App\Repositories\Contacts\ContactRepository;
use App\Support\PhoneNormalizer;
use App\Support\S3Url;
use Illuminate\Database\Eloquent\Collection;

class ContactService
{
    private const array DEFAULT_STATUSES = [
        ['name' => 'Lead', 'color' => 'slate', 'sort_order' => 1],
        ['name' => 'Prospek', 'color' => 'blue', 'sort_order' => 2],
        ['name' => 'Customer', 'color' => 'green', 'sort_order' => 3],
        ['name' => 'VIP', 'color' => 'amber', 'sort_order' => 4],
        ['name' => 'Churn', 'color' => 'rose', 'sort_order' => 5],
    ];

    public function __construct(private readonly ContactRepository $repository) {}

    /**
     * @return Collection<int, ContactStatus>
     */
    public function statuses(User $user): Collection
    {
        $statuses = $this->repository->statusesForUser($user);

        if ($statuses->isEmpty()) {
            foreach (self::DEFAULT_STATUSES as $item) {
                ContactStatus::query()->create([
                    'user_id' => $user->id,
                    ...$item,
                ]);
            }

            $statuses = $this->repository->statusesForUser($user);
        }

        return $statuses;
    }

    /**
     * @param  array{
     *     name: string,
     *     phone?: string|null,
     *     email?: string|null,
     *     avatar_url?: string|null,
     *     contact_status_id?: int|null,
     *     contact_organization_id?: int|null,
     *     notes?: string|null,
     * }  $attributes
     */
    public function create(User $user, array $attributes): Contact
    {
        $phone = $this->cleanNullable($attributes['phone'] ?? null);

        $contact = Contact::query()->create([
            'user_id' => $user->id,
            'name' => trim($attributes['name']),
            'phone' => $phone,
            'phone_normalized' => PhoneNormalizer::fromInput($phone),
            'email' => $this->cleanNullable($attributes['email'] ?? null),
            'avatar_url' => S3Url::strip($attributes['avatar_url'] ?? null),
            'contact_status_id' => $attributes['contact_status_id'] ?? null,
            'contact_organization_id' => $attributes['contact_organization_id'] ?? null,
            'notes' => $this->cleanNullable($attributes['notes'] ?? null),
        ]);

        return $contact->load(['status', 'organization']);
    }

    /**
     * @param  array{
     *     name?: string,
     *     phone?: string|null,
     *     email?: string|null,
     *     avatar_url?: string|null,
     *     contact_status_id?: int|null,
     *     contact_organization_id?: int|null,
     *     notes?: string|null,
     * }  $attributes
     */
    public function update(Contact $contact, array $attributes): Contact
    {
        $payload = [];

        if (array_key_exists('name', $attributes)) {
            $payload['name'] = trim((string) $attributes['name']);
        }

        if (array_key_exists('phone', $attributes)) {
            $phone = $this->cleanNullable($attributes['phone']);
            $payload['phone'] = $phone;
            $payload['phone_normalized'] = PhoneNormalizer::fromInput($phone);
        }

        if (array_key_exists('email', $attributes)) {
            $payload['email'] = $this->cleanNullable($attributes['email']);
        }

        if (array_key_exists('avatar_url', $attributes)) {
            $payload['avatar_url'] = S3Url::strip($attributes['avatar_url']);
        }

        if (array_key_exists('contact_status_id', $attributes)) {
            $payload['contact_status_id'] = $attributes['contact_status_id'];
        }

        if (array_key_exists('contact_organization_id', $attributes)) {
            $payload['contact_organization_id'] = $attributes['contact_organization_id'];
        }

        if (array_key_exists('notes', $attributes)) {
            $payload['notes'] = $this->cleanNullable($attributes['notes']);
        }

        if ($payload !== []) {
            $contact->update($payload);
        }

        return $contact->load(['status', 'organization']);
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function bulkDelete(User $user, array $ids): int
    {
        return Contact::query()
            ->where('user_id', $user->id)
            ->whereIn('id', $ids)
            ->delete();
    }

    public function createStatus(User $user, string $name, string $color): ContactStatus
    {
        $nextOrder = (int) ContactStatus::query()->where('user_id', $user->id)->max('sort_order') + 1;

        return ContactStatus::query()->create([
            'user_id' => $user->id,
            'name' => trim($name),
            'color' => $color,
            'sort_order' => $nextOrder,
        ]);
    }

    public function updateStatus(ContactStatus $status, string $name, string $color): ContactStatus
    {
        $status->update([
            'name' => trim($name),
            'color' => $color,
        ]);

        return $status;
    }

    public function createOrganization(User $user, string $name): ContactOrganization
    {
        return ContactOrganization::query()->create([
            'user_id' => $user->id,
            'name' => trim($name),
        ]);
    }

    public function updateOrganization(ContactOrganization $organization, string $name): ContactOrganization
    {
        $organization->update([
            'name' => trim($name),
        ]);

        return $organization;
    }

    private function cleanNullable(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
