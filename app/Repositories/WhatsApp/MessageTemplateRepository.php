<?php

namespace App\Repositories\WhatsApp;

use App\Models\User;
use App\Models\WhatsAppMessageTemplate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class MessageTemplateRepository
{
    /**
     * Active templates that can be called from the chat composer.
     *
     * @return Collection<int, WhatsAppMessageTemplate>
     */
    public function all(User $user): Collection
    {
        return WhatsAppMessageTemplate::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return LengthAwarePaginator<int, WhatsAppMessageTemplate>
     */
    public function paginate(User $user, ?string $search, int $perPage = 10): LengthAwarePaginator
    {
        return WhatsAppMessageTemplate::query()
            ->where('user_id', $user->id)
            ->when($search !== null && $search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('shortcut', 'like', "%{$search}%")
                        ->orWhere('body', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array{name: string, shortcut: string, body: string, is_active?: bool}  $attributes
     */
    public function create(User $user, array $attributes): WhatsAppMessageTemplate
    {
        return WhatsAppMessageTemplate::query()->create([
            ...$attributes,
            'user_id' => $user->id,
        ]);
    }

    /**
     * @param  array<int, array{name: string, shortcut: string, body: string}>  $templates
     */
    public function ensureForUser(User $user, array $templates): void
    {
        foreach ($templates as $template) {
            WhatsAppMessageTemplate::query()->firstOrCreate(
                ['user_id' => $user->id, 'shortcut' => $template['shortcut']],
                ['name' => $template['name'], 'body' => $template['body']],
            );
        }
    }

    /**
     * @param  array{name: string, shortcut: string, body: string, is_active?: bool}  $attributes
     */
    public function update(WhatsAppMessageTemplate $template, array $attributes): WhatsAppMessageTemplate
    {
        $template->update($attributes);

        return $template;
    }

    public function delete(WhatsAppMessageTemplate $template): void
    {
        $template->delete();
    }

    /**
     * Delete only the given templates that belong to the user.
     *
     * @param  array<int, int>  $ids
     */
    public function deleteMany(User $user, array $ids): int
    {
        return WhatsAppMessageTemplate::query()
            ->where('user_id', $user->id)
            ->whereIn('id', $ids)
            ->delete();
    }
}
