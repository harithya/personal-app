<?php

namespace App\Enums;

enum WhatsAppMessageStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';

    public function isFinal(): bool
    {
        return in_array($this, [self::Read, self::Failed], true);
    }

    public function rank(): int
    {
        return match ($this) {
            self::Failed => 0,
            self::Pending => 1,
            self::Sent => 2,
            self::Delivered => 3,
            self::Read => 4,
        };
    }

    public function canAdvanceTo(self $next): bool
    {
        return $next->rank() > $this->rank();
    }

    /**
     * @return array<int, string>
     */
    public function upgradableFrom(): array
    {
        return match ($this) {
            self::Sent => [self::Pending->value],
            self::Delivered => [self::Pending->value, self::Sent->value],
            self::Read => [self::Pending->value, self::Sent->value, self::Delivered->value],
            default => [],
        };
    }
}
