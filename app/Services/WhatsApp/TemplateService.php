<?php

namespace App\Services\WhatsApp;

use App\Models\User;
use App\Models\WhatsAppMessageTemplate;
use App\Repositories\WhatsApp\MessageTemplateRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class TemplateService
{
    /**
     * Shortcuts every new user starts with. They can rename or delete them.
     *
     * @var array<int, array{name: string, shortcut: string, body: string}>
     */
    public const DEFAULTS = [
        [
            'name' => 'Salam pembuka',
            'shortcut' => 'salam',
            'body' => 'Halo {{nama}}, apa kabar?',
        ],
        [
            'name' => 'Terima kasih',
            'shortcut' => 'makasih',
            'body' => 'Terima kasih banyak, {{nama}}!',
        ],
        [
            'name' => 'Follow-up',
            'shortcut' => 'followup',
            'body' => 'Halo {{nama}}, saya mau follow-up soal ini. Apakah sudah sempat dicek?',
        ],
    ];

    public function __construct(private readonly MessageTemplateRepository $repository) {}

    /**
     * @return Collection<int, WhatsAppMessageTemplate>
     */
    public function all(User $user): Collection
    {
        return $this->repository->all($user);
    }

    public function ensureDefaultsForUser(User $user): void
    {
        $this->repository->ensureForUser($user, self::DEFAULTS);
    }

    /**
     * @return LengthAwarePaginator<int, WhatsAppMessageTemplate>
     */
    public function paginate(User $user, ?string $search, int $perPage = 10): LengthAwarePaginator
    {
        return $this->repository->paginate($user, $search, $perPage);
    }

    /**
     * @param  array{name: string, shortcut: string, body: string, is_active?: bool}  $data
     */
    public function create(User $user, array $data): WhatsAppMessageTemplate
    {
        return $this->repository->create($user, $data);
    }

    /**
     * @param  array{name: string, shortcut: string, body: string, is_active?: bool}  $data
     */
    public function update(WhatsAppMessageTemplate $template, array $data): WhatsAppMessageTemplate
    {
        return $this->repository->update($template, $data);
    }

    public function delete(WhatsAppMessageTemplate $template): void
    {
        $this->repository->delete($template);
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function deleteMany(User $user, array $ids): int
    {
        return $this->repository->deleteMany($user, $ids);
    }
}
