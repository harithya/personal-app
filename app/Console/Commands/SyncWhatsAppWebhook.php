<?php

namespace App\Console\Commands;

use App\Models\WhatsAppDevice;
use App\Repositories\WhatsApp\DeviceRepository;
use App\Services\WhatsApp\DeviceService;
use App\Services\WhatsApp\Exceptions\GowaException;
use Illuminate\Console\Command;

class SyncWhatsAppWebhook extends Command
{
    protected $signature = 'whatsapp:webhook
        {--device= : Only sync the device with this GOWA device id}';

    protected $description = 'Register the app webhook URL on GOWA device slots';

    public function __construct(
        private readonly DeviceRepository $devices,
        private readonly DeviceService $service,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        if (trim((string) config('whatsapp.webhook_url')) === '') {
            $this->error('GOWA_WEBHOOK_URL belum diisi.');

            return self::FAILURE;
        }

        $devices = $this->targets();

        if ($devices === []) {
            $this->warn('Tidak ada device yang cocok.');

            return self::FAILURE;
        }

        $failed = 0;

        foreach ($devices as $device) {
            try {
                $this->service->syncWebhook($device);
                $this->info("Webhook tersimpan: {$device->name} ({$device->gowa_device_id})");
            } catch (GowaException $exception) {
                $failed++;
                $this->error("Gagal: {$device->name} ({$device->gowa_device_id}) — {$exception->getMessage()}");
            }
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return array<int, WhatsAppDevice>
     */
    private function targets(): array
    {
        $deviceId = $this->option('device');

        if (is_string($deviceId) && $deviceId !== '') {
            $device = $this->devices->findByGowaId($deviceId);

            return $device === null ? [] : [$device];
        }

        return $this->devices->all()->all();
    }
}
