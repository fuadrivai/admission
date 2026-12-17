<?php

namespace App\Google;

use App\Models\GoogleSheetMaster;
use App\Models\UniformOrder;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Sheets;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class UniformOrderGoogleSheetService
{
    private const OWNER_EMAIL = 'admission@mutiaraharapan.sch.id';
    private const EDITOR_EMAILS = [
        'admission_bangka@mutiaraharapan.sch.id',
        'admission_semarang@mutiaraharapan.sch.id',
        'admission@phpgsheets-438702.iam.gserviceaccount.com',
    ];
    private const MASTER_KEY = 'uniform';
    private const SHEET_NAME = 'Uniform Orders';
    private const SHEET_RANGE = "'Uniform Orders'";

    private $sheets;
    private $drive;

    public function sync(Collection $orders): string
    {
        $master = GoogleSheetMaster::firstOrCreate(
            ['integration_key' => self::MASTER_KEY],
            ['name' => 'Uniform']
        );
        $spreadsheetId = $this->spreadsheetId($master);

        $this->ensureSheet($spreadsheetId);
        $this->writeOrders($spreadsheetId, $orders);
        $this->ensurePermissions($spreadsheetId);

        return $master->google_sheet_url;
    }

    public function schedulePaymentSync(UniformOrder $order): void
    {
        $id = $order->id;
        DB::afterCommit(function () use ($id) {
            try {
                $this->syncNewOrder(UniformOrder::findOrFail($id), true);
            } catch (\Throwable $exception) {
                Log::error('Automatic Uniform payment Google Sheets sync failed.', [
                    'order_id' => $id,
                    'exception' => $exception->getMessage(),
                ]);
            }
        });
    }

    public function syncNewOrder(UniformOrder $order, bool $updatePayment = false): void
    {
        $master = GoogleSheetMaster::where('integration_key', self::MASTER_KEY)->first();
        if (! $master || empty($master->google_sheet_url)) {
            $this->sync(UniformOrder::with('details.product')->orderByDesc('created_at')->get());

            return;
        }

        $spreadsheetId = $this->parseSpreadsheetId($master->google_sheet_url);
        $this->ensureSheet($spreadsheetId);

        $header = $this->sheets()->spreadsheets_values
            ->get($spreadsheetId, self::SHEET_RANGE . '!A1:W1')
            ->getValues() ?: [];
        if (empty($header)) {
            $this->sheets()->spreadsheets_values->update(
                $spreadsheetId,
                self::SHEET_RANGE . '!A1:W1',
                new Sheets\ValueRange(['values' => [$this->headings()]]),
                ['valueInputOption' => 'RAW']
            );
        } elseif ($header[0] !== $this->headings()) {
            throw new RuntimeException('The Google Sheet header does not match the Uniform Orders report.');
        }

        $existingCodes = $this->sheets()->spreadsheets_values
            ->get($spreadsheetId, self::SHEET_RANGE . '!B2:B')
            ->getValues() ?: [];
        $paymentUpdates = [];
        foreach ($existingCodes as $index => $existingCode) {
            if (isset($existingCode[0]) && (string) $existingCode[0] === (string) $order->code) {
                if (! $updatePayment) {
                    return;
                }
                $rowNumber = $index + 2;
                $paymentUpdates[] = new Sheets\ValueRange([
                    'range' => self::SHEET_RANGE . '!U' . $rowNumber . ':V' . $rowNumber,
                    'values' => [[
                        strtoupper($order->payment_status ?: 'UNPAID'),
                        optional($order->payment_date)->format('d F Y H:i') ?: '-',
                    ]],
                ]);
            }
        }

        if ($paymentUpdates) {
            $this->sheets()->spreadsheets_values->batchUpdate(
                $spreadsheetId,
                new Sheets\BatchUpdateValuesRequest([
                    'valueInputOption' => 'RAW',
                    'data' => $paymentUpdates,
                ])
            );

            return;
        }

        $order->loadMissing(['branch', 'level', 'grade', 'details.product']);
        $rows = [];
        $number = count($existingCodes) + 1;
        if ($order->details->isEmpty()) {
            $rows[] = $this->orderRow($order, null, $number);
        } else {
            foreach ($order->details as $detail) {
                $rows[] = $this->orderRow($order, $detail, $number++);
            }
        }

        $this->sheets()->spreadsheets_values->append(
            $spreadsheetId,
            self::SHEET_RANGE . '!A:W',
            new Sheets\ValueRange(['values' => $rows]),
            ['valueInputOption' => 'RAW', 'insertDataOption' => 'INSERT_ROWS']
        );
    }

    private function spreadsheetId(GoogleSheetMaster $master): string
    {
        if (empty($master->google_sheet_url)) {
            return $this->createSpreadsheet($master);
        }

        $id = $this->parseSpreadsheetId($master->google_sheet_url);
        try {
            $this->sheets()->spreadsheets->get($id, ['fields' => 'spreadsheetId']);
        } catch (\Google\Service\Exception $exception) {
            if ((int) $exception->getCode() !== 404) {
                throw $exception;
            }

            return $this->createSpreadsheet($master);
        }

        return $id;
    }

    private function createSpreadsheet(GoogleSheetMaster $master): string
    {
        $spreadsheet = $this->sheets()->spreadsheets->create(new Sheets\Spreadsheet([
            'properties' => ['title' => 'Uniform Orders'],
            'sheets' => [[
                'properties' => ['title' => self::SHEET_NAME],
            ]],
        ]));

        $id = $spreadsheet->getSpreadsheetId();
        if (! $id) {
            throw new RuntimeException('Google Sheets did not return a spreadsheet ID.');
        }

        $master->google_sheet_url = $this->spreadsheetUrl($id);
        $master->save();

        return $id;
    }

    private function writeOrders(string $spreadsheetId, Collection $orders): void
    {
        $values = [$this->headings()];
        $number = 1;

        foreach ($orders as $order) {
            $details = $order->details;
            if ($details->isEmpty()) {
                $values[] = $this->orderRow($order, null, $number++);
                continue;
            }

            foreach ($details as $detail) {
                $values[] = $this->orderRow($order, $detail, $number++);
            }
        }

        $lastColumn = 'W';
        $this->sheets()->spreadsheets_values->update(
            $spreadsheetId,
            self::SHEET_RANGE . '!A1:' . $lastColumn . count($values),
            new Sheets\ValueRange(['values' => $values]),
            ['valueInputOption' => 'RAW']
        );

        $this->sheets()->spreadsheets_values->clear(
            $spreadsheetId,
            self::SHEET_RANGE . '!A' . (count($values) + 1) . ':' . $lastColumn,
            new Sheets\ClearValuesRequest()
        );
    }

    private function headings(): array
    {
        return [
            'No',
            'Order Code',
            'Order Date',
            'Student Name',
            'Branch',
            'Level',
            'Grade',
            'Parent Name',
            'Parent Email',
            'Parent Phone',
            'Product Code',
            'Product Name',
            'Unit Type',
            'Size',
            'Qty',
            'Unit Price (IDR)',
            'Item Subtotal (IDR)',
            'Order Subtotal (IDR)',
            'Bank Charge (IDR)',
            'Grand Total (IDR)',
            'Payment Status',
            'Payment Date',
            'Picked Up Date',
        ];
    }

    private function orderRow($order, $detail, int $number): array
    {
        $product = $detail ? $detail->product : null;

        return array_map(function ($value) {
            return $value === null ? '' : $value;
        }, [
            $number,
            $order->code ?: '-',
            optional($order->created_at)->format('d F Y H:i') ?: '-',
            $order->student_name ?: '-',
            $order->branch_name ?: optional($order->branch)->name ?: '-',
            $order->level_name ?: optional($order->level)->name ?: '-',
            $order->grade_name ?: optional($order->grade)->name ?: '-',
            $order->parent_name ?: '-',
            $order->parent_email ?: '-',
            $order->parent_phone ?: '-',
            $detail ? ($detail->product_code ?: optional($product)->code ?: '-') : '-',
            $detail ? ($detail->product_name ?: optional($product)->name ?: '-') : '-',
            $detail ? strtoupper($detail->unit_type ?: optional($product)->unit_type ?: '-') : '-',
            $detail ? ($detail->size ?: '-') : '-',
            $detail ? (float) $detail->qty : 0,
            $detail ? (float) $detail->price : 0,
            $detail ? (float) $detail->subtotal : 0,
            (float) $order->subtotal,
            (float) $order->bank_charger,
            (float) $order->total_amount,
            strtoupper($order->payment_status ?: 'UNPAID'),
            optional($order->payment_date)->format('d F Y H:i') ?: '-',
            optional($order->picked_up_at)->format('d F Y H:i') ?: '-',
        ]);
    }

    private function ensureSheet(string $spreadsheetId): void
    {
        $spreadsheet = $this->sheets()->spreadsheets->get($spreadsheetId, [
            'fields' => 'sheets.properties.title',
        ]);

        foreach ($spreadsheet->getSheets() as $sheet) {
            if ($sheet->getProperties()->getTitle() === self::SHEET_NAME) {
                return;
            }
        }

        $this->sheets()->spreadsheets->batchUpdate(
            $spreadsheetId,
            new Sheets\BatchUpdateSpreadsheetRequest([
                'requests' => [[
                    'addSheet' => ['properties' => ['title' => self::SHEET_NAME]],
                ]],
            ])
        );
    }

    private function ensurePermissions(string $spreadsheetId): void
    {
        $permissions = $this->listPermissions($spreadsheetId);
        $existing = [];

        foreach ($permissions as $permission) {
            $key = $permission->getType() === 'anyone'
                ? 'anyone'
                : Str::lower((string) $permission->getEmailAddress());
            $existing[$key] = $permission;
        }

        if (isset($existing['anyone'])) {
            $this->drive()->permissions->delete($spreadsheetId, $existing['anyone']->getId());
        }

        foreach (self::EDITOR_EMAILS as $email) {
            $key = Str::lower($email);
            if (! isset($existing[$key])) {
                $this->drive()->permissions->create(
                    $spreadsheetId,
                    new Drive\Permission([
                        'type' => 'user',
                        'role' => 'writer',
                        'emailAddress' => $email,
                    ]),
                    ['sendNotificationEmail' => false]
                );
            }
        }
    }

    private function listPermissions(string $spreadsheetId): array
    {
        $permissions = [];
        $pageToken = null;

        do {
            $options = [
                'fields' => 'nextPageToken,permissions(id,type,emailAddress,role)',
                'pageSize' => 100,
            ];
            if ($pageToken) {
                $options['pageToken'] = $pageToken;
            }

            $response = $this->drive()->permissions->listPermissions($spreadsheetId, $options);
            $permissions = array_merge($permissions, $response->getPermissions() ?: []);
            $pageToken = $response->getNextPageToken();
        } while ($pageToken);

        return $permissions;
    }

    private function parseSpreadsheetId(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST);
        $path = parse_url($url, PHP_URL_PATH);

        if ($host !== 'docs.google.com'
            || ! preg_match('#/spreadsheets/d/([A-Za-z0-9_-]+)#', (string) $path, $matches)) {
            throw new RuntimeException('The Google Sheet URL is invalid.');
        }

        return $matches[1];
    }

    private function spreadsheetUrl(string $spreadsheetId): string
    {
        return 'https://docs.google.com/spreadsheets/d/' . $spreadsheetId . '/edit';
    }

    private function sheets(): Sheets
    {
        if (! $this->sheets) {
            $client = new Client();
            $client->setAuthConfig(storage_path('google/admission-service-account.json'));
            $client->setSubject(self::OWNER_EMAIL);
            $client->setScopes([Sheets::SPREADSHEETS, Drive::DRIVE]);
            $this->sheets = new Sheets($client);
            $this->drive = new Drive($client);
        }

        return $this->sheets;
    }

    private function drive(): Drive
    {
        $this->sheets();

        return $this->drive;
    }
}
