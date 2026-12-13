<?php

namespace App\Http\Controllers\Contacts;

use App\Http\Controllers\Controller;
use App\Http\Resources\Contacts\ContactOrganizationResource;
use App\Http\Resources\Contacts\ContactResource;
use App\Http\Resources\Contacts\ContactStatusResource;
use App\Models\Contact;
use App\Models\ContactOrganization;
use App\Models\ContactStatus;
use App\Repositories\Contacts\ContactRepository;
use App\Services\Contacts\ContactService;
use App\Support\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactImportController extends Controller
{
    public function __construct(
        private readonly ContactRepository $repository,
        private readonly ContactService $service,
    ) {}

    public function template(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kontak');

        $headers = ['Nama', 'Nomor', 'Email', 'Organisasi', 'Status', 'Catatan'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);

        $samples = [
            ['Budi Santoso', '081234567890', 'budi@majujaya.co.id', 'PT Maju Jaya', 'Customer', 'Pelanggan paket tahunan'],
            ['Siti Rahma', '+62 813-2211-4455', 'siti@rahmacookies.id', 'Rahma Cookies', 'Prospek', 'Minta katalog'],
        ];
        $sheet->fromArray($samples, null, 'A2');

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, 'template-import-kontak.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ]);

        $user = $request->user();
        $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        if (count($rows) < 2) {
            return response()->json([
                'message' => 'File tidak berisi data kontak.',
            ], 422);
        }

        $headerRow = array_map(
            fn (mixed $cell): string => strtolower(trim((string) ($cell ?? ''))),
            $rows[0],
        );

        $colIndex = [
            'name' => $this->findColumn($headerRow, ['nama', 'name']),
            'phone' => $this->findColumn($headerRow, ['nomor', 'phone', 'no hp', 'telepon', 'whatsapp', 'wa']),
            'email' => $this->findColumn($headerRow, ['email', 'e-mail']),
            'organization' => $this->findColumn($headerRow, ['organisasi', 'organization', 'perusahaan', 'company']),
            'status' => $this->findColumn($headerRow, ['status']),
            'notes' => $this->findColumn($headerRow, ['catatan', 'notes', 'note', 'keterangan']),
        ];

        if ($colIndex['name'] === null) {
            return response()->json([
                'message' => 'Kolom "Nama" wajib ada pada baris pertama.',
            ], 422);
        }

        $statusesByName = $this->service->statuses($user)
            ->keyBy(fn (ContactStatus $status): string => strtolower($status->name));

        $organizationsByName = $this->repository->organizationsForUser($user)
            ->keyBy(fn (ContactOrganization $org): string => strtolower($org->name));

        $existingByPhone = Contact::query()
            ->where('user_id', $user->id)
            ->whereNotNull('phone_normalized')
            ->get()
            ->keyBy('phone_normalized');

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $skippedRows = [];

        foreach (array_slice($rows, 1) as $offset => $row) {
            $rowNumber = $offset + 2;
            $name = trim((string) ($row[$colIndex['name']] ?? ''));

            if ($name === '') {
                $skipped++;
                $rawPhone = $colIndex['phone'] !== null ? trim((string) ($row[$colIndex['phone']] ?? '')) : '';
                $skippedRows[] = [
                    'row' => $rowNumber,
                    'label' => $rawPhone !== '' ? $rawPhone : "Baris {$rowNumber}",
                    'reason' => 'Nama kosong',
                ];

                continue;
            }

            $rawPhone = $colIndex['phone'] !== null ? trim((string) ($row[$colIndex['phone']] ?? '')) : '';
            $phone = $rawPhone !== '' ? $rawPhone : null;
            $normalizedPhone = PhoneNormalizer::fromInput($phone);

            $rawEmail = $colIndex['email'] !== null ? trim((string) ($row[$colIndex['email']] ?? '')) : '';
            $email = $rawEmail !== '' && filter_var($rawEmail, FILTER_VALIDATE_EMAIL) ? $rawEmail : null;

            $rawOrg = $colIndex['organization'] !== null ? trim((string) ($row[$colIndex['organization']] ?? '')) : '';
            $organizationId = null;

            if ($rawOrg !== '') {
                $orgKey = strtolower($rawOrg);

                if (! $organizationsByName->has($orgKey)) {
                    $organizationsByName->put($orgKey, $this->service->createOrganization($user, $rawOrg));
                }

                $organizationId = $organizationsByName->get($orgKey)?->id;
            }

            $rawStatus = $colIndex['status'] !== null ? trim((string) ($row[$colIndex['status']] ?? '')) : '';
            $statusId = null;

            if ($rawStatus !== '') {
                $statusKey = strtolower($rawStatus);

                if (! $statusesByName->has($statusKey)) {
                    $statusesByName->put($statusKey, $this->service->createStatus($user, $rawStatus, 'blue'));
                }

                $statusId = $statusesByName->get($statusKey)?->id;
            } else {
                $statusId = $statusesByName->first()?->id;
            }

            $rawNotes = $colIndex['notes'] !== null ? trim((string) ($row[$colIndex['notes']] ?? '')) : '';
            $notes = $rawNotes !== '' ? $rawNotes : null;

            if ($normalizedPhone !== null && $existingByPhone->has($normalizedPhone)) {
                /** @var Contact $existing */
                $existing = $existingByPhone->get($normalizedPhone);
                $this->service->update($existing, [
                    'name' => $name,
                    'phone' => $phone,
                    'email' => $email ?? $existing->email,
                    'contact_organization_id' => $organizationId ?? $existing->contact_organization_id,
                    'contact_status_id' => $statusId ?? $existing->contact_status_id,
                    'notes' => $notes ?? $existing->notes,
                ]);
                $updated++;

                continue;
            }

            $created = $this->service->create($user, [
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
                'contact_organization_id' => $organizationId,
                'contact_status_id' => $statusId,
                'notes' => $notes,
            ]);

            if ($normalizedPhone !== null) {
                $existingByPhone->put($normalizedPhone, $created);
            }

            $imported++;
        }

        $statuses = $this->service->statuses($user);
        $organizations = $this->repository->organizationsForUser($user);
        $contacts = $this->repository->forUser($user);
        $chatLinks = $this->repository->chatLinksForUser($user);

        return response()->json([
            'imported' => $imported,
            'updated' => $updated,
            'skipped' => $skipped,
            'skipped_rows' => $skippedRows,
            'contacts' => $contacts->map(fn (Contact $contact): array => (new ContactResource($contact, $chatLinks))->resolve())->all(),
            'statuses' => ContactStatusResource::collection($statuses)->resolve(),
            'organizations' => ContactOrganizationResource::collection($organizations)->resolve(),
        ]);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, string>  $candidates
     */
    private function findColumn(array $headers, array $candidates): ?int
    {
        foreach ($headers as $index => $header) {
            if (in_array($header, $candidates, true)) {
                return $index;
            }
        }

        return null;
    }
}
