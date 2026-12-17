<?php

namespace App\Google;

use App\Exports\EnrolmentExport;
use App\Models\Enrolment;
use App\Models\GoogleSheetMaster;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Sheets;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class EnrolmentGoogleSheetService
{
    private const MASTER_KEY = 'enrolment';
    private const SHEET_NAME = 'Enrolments';
    private const LAST_COLUMN = 'AT';
    private const OWNER_EMAIL = 'admission@mutiaraharapan.sch.id';
    private const EDITOR_EMAILS = [
        'admission_bangka@mutiaraharapan.sch.id',
        'admission_semarang@mutiaraharapan.sch.id',
        'admission@phpgsheets-438702.iam.gserviceaccount.com',
    ];

    private $sheets;
    private $drive;

    public function sync(Collection $enrolments): string
    {
        $master = GoogleSheetMaster::firstOrCreate(
            ['integration_key' => self::MASTER_KEY],
            ['name' => 'Enrolment']
        );
        $id = $this->spreadsheetId($master);
        $this->ensureSheet($id);

        $export = new EnrolmentExport($enrolments);
        $values = [$this->headings($export)];
        foreach ($enrolments as $enrolment) {
            $enrolment->loadMissing('transactions.details');
            $values[] = $this->row($export, $enrolment);
        }

        $this->sheets()->spreadsheets_values->update(
            $id,
            self::SHEET_NAME . '!A1:' . self::LAST_COLUMN . count($values),
            new Sheets\ValueRange(['values' => $values]),
            ['valueInputOption' => 'RAW']
        );
        $this->sheets()->spreadsheets_values->clear(
            $id,
            self::SHEET_NAME . '!A' . (count($values) + 1) . ':' . self::LAST_COLUMN,
            new Sheets\ClearValuesRequest()
        );
        $this->ensurePermissions($id);

        return $master->google_sheet_url;
    }

    public function scheduleNewEnrolment(Enrolment $enrolment): void
    {
        $this->scheduleSync($enrolment, false);
    }

    public function schedulePaymentSync(Enrolment $enrolment): void
    {
        $this->scheduleSync($enrolment, true);
    }

    private function scheduleSync(Enrolment $enrolment, bool $updatePayment): void
    {
        $id = $enrolment->id;
        DB::afterCommit(function () use ($id, $updatePayment) {
            try {
                $enrolment = Enrolment::findOrFail($id);
                if ($updatePayment) {
                    $this->syncNewEnrolment($enrolment, true);
                } else {
                    $this->syncNewEnrolment($enrolment);
                }
            } catch (\Throwable $exception) {
                Log::error('Automatic Enrolment Google Sheets sync failed.', [
                    'enrolment_id' => $id,
                    'exception' => $exception->getMessage(),
                ]);
            }
        });
    }

    public function syncNewEnrolment(Enrolment $enrolment, bool $updatePayment = false): void
    {
        $master = GoogleSheetMaster::where('integration_key', self::MASTER_KEY)->first();
        if (! $master || empty($master->google_sheet_url)) {
            $this->sync(Enrolment::with(['level', 'grade', 'initialPaymentTransaction', 'transactions.details'])
                ->whereNull('merged_into_enrolment_id')->orderByDesc('created_at')->get());

            return;
        }

        $id = $this->parseSpreadsheetId($master->google_sheet_url);
        $this->ensureSheet($id);
        $export = new EnrolmentExport(collect());
        $legacyHeadings = $export->headings()[2];
        $headings = $this->headings($export);
        $header = $this->sheets()->spreadsheets_values
            ->get($id, self::SHEET_NAME . '!A1:' . self::LAST_COLUMN . '1')
            ->getValues() ?: [];
        if (empty($header)) {
            $this->sheets()->spreadsheets_values->update(
                $id,
                self::SHEET_NAME . '!A1:' . self::LAST_COLUMN . '1',
                new Sheets\ValueRange(['values' => [$headings]]),
                ['valueInputOption' => 'RAW']
            );
        } elseif ($header[0] !== $headings && $header[0] !== $legacyHeadings) {
            throw new RuntimeException('The Google Sheet header does not match the Enrolment report.');
        }

        $codes = $this->sheets()->spreadsheets_values
            ->get($id, self::SHEET_NAME . '!B2:B')
            ->getValues() ?: [];
        $isLegacy = ! empty($header) && $header[0] === $legacyHeadings;
        if ($isLegacy) {
            $this->upgradePaymentColumns($id, $codes, $enrolment);
        }
        $matchingRows = [];
        foreach ($codes as $index => $code) {
            if (isset($code[0]) && (string) $code[0] === (string) $enrolment->code) {
                if (! $updatePayment || $isLegacy) {
                    return;
                }
                $matchingRows[] = $index + 2;
            }
        }

        if ($matchingRows) {
            $enrolment->loadMissing(['initialPaymentTransaction', 'transactions.details']);
            [$status, $paymentDate, $otherPayments] = $this->paymentValues($enrolment);
            $updates = [];
            foreach ($matchingRows as $rowNumber) {
                $updates[] = new Sheets\ValueRange([
                    'range' => self::SHEET_NAME . '!AM' . $rowNumber . ':AN' . $rowNumber,
                    'values' => [[$status, $paymentDate]],
                ]);
                $updates[] = new Sheets\ValueRange([
                    'range' => self::SHEET_NAME . '!AT' . $rowNumber,
                    'values' => [[$otherPayments]],
                ]);
            }
            $this->sheets()->spreadsheets_values->batchUpdate(
                $id,
                new Sheets\BatchUpdateValuesRequest([
                    'valueInputOption' => 'RAW',
                    'data' => $updates,
                ])
            );

            return;
        }

        $enrolment->loadMissing(['level', 'grade', 'initialPaymentTransaction', 'transactions.details']);
        $row = $this->row($export, $enrolment);
        $row[0] = count($codes) + 1;
        $this->sheets()->spreadsheets_values->append(
            $id,
            self::SHEET_NAME . '!A:' . self::LAST_COLUMN,
            new Sheets\ValueRange(['values' => [$row]]),
            ['valueInputOption' => 'RAW', 'insertDataOption' => 'INSERT_ROWS']
        );
    }

    private function row(EnrolmentExport $export, Enrolment $enrolment): array
    {
        $record = clone $enrolment;
        $record->setRelation('prospect', null);

        $row = $export->map($record);
        $row[] = $this->paymentValues($enrolment)[2];

        return $row;
    }

    private function headings(EnrolmentExport $export): array
    {
        return array_merge($export->headings()[2], ['DP / Other Payments']);
    }

    private function paymentValues(Enrolment $enrolment): array
    {
        $initial = $enrolment->initialPaymentTransaction;
        $otherPayments = $enrolment->transactions->sortBy('id')->map(function ($transaction) {
            $types = $transaction->details->pluck('type')
                ->filter(function ($type) {
                    return $type && ! in_array($type, ['enrolment', 'streaming_test'], true);
                })->unique()->values();
            if ($types->isEmpty()) {
                return null;
            }

            return ($transaction->invoice_id ?: '-') . ' (' . $types->implode(', ') . '): '
                . strtoupper($transaction->payment_status ?: 'PENDING')
                . ($transaction->payment_date ? ' - ' . $transaction->payment_date->format('d F Y H:i') : '');
        })->filter()->implode('; ');

        return [
            optional($initial)->payment_status ?? '-',
            $initial && $initial->payment_date ? $initial->payment_date->format('d F Y H:i') : '-',
            $otherPayments ?: '-',
        ];
    }

    private function upgradePaymentColumns(string $id, array $codes, Enrolment $current): void
    {
        $enrolments = collect();
        $existingCodes = collect($codes)->pluck(0)->filter()->unique()->values();
        foreach ($existingCodes->chunk(500) as $chunk) {
            $enrolments = $enrolments->merge(
                Enrolment::without(['branch', 'year'])
                    ->with(['initialPaymentTransaction', 'transactions.details'])
                    ->whereIn('code', $chunk->all())->get()
            );
        }
        $current->loadMissing(['initialPaymentTransaction', 'transactions.details']);
        $byCode = $enrolments->keyBy('code');
        $byCode->put($current->code, $current);
        $updates = [new Sheets\ValueRange([
            'range' => self::SHEET_NAME . '!AT1',
            'values' => [['DP / Other Payments']],
        ])];

        foreach ($codes as $index => $code) {
            $enrolment = $byCode->get($code[0] ?? '');
            if (! $enrolment) {
                continue;
            }
            [$status, $date, $otherPayments] = $this->paymentValues($enrolment);
            $rowNumber = $index + 2;
            $updates[] = new Sheets\ValueRange([
                'range' => self::SHEET_NAME . '!AM' . $rowNumber . ':AN' . $rowNumber,
                'values' => [[$status, $date]],
            ]);
            $updates[] = new Sheets\ValueRange([
                'range' => self::SHEET_NAME . '!AT' . $rowNumber,
                'values' => [[$otherPayments]],
            ]);
        }

        $this->sheets()->spreadsheets_values->batchUpdate(
            $id,
            new Sheets\BatchUpdateValuesRequest(['valueInputOption' => 'RAW', 'data' => $updates])
        );
    }

    private function spreadsheetId(GoogleSheetMaster $master): string
    {
        if ($master->google_sheet_url) {
            $id = $this->parseSpreadsheetId($master->google_sheet_url);
            try {
                $this->sheets()->spreadsheets->get($id, ['fields' => 'spreadsheetId']);

                return $id;
            } catch (\Google\Service\Exception $exception) {
                if ((int) $exception->getCode() !== 404) {
                    throw $exception;
                }
            }
        }

        $spreadsheet = $this->sheets()->spreadsheets->create(new Sheets\Spreadsheet([
            'properties' => ['title' => 'Enrolment Report'],
            'sheets' => [['properties' => ['title' => self::SHEET_NAME]]],
        ]));
        $id = $spreadsheet->getSpreadsheetId();
        if (! $id) {
            throw new RuntimeException('Google Sheets did not return a spreadsheet ID.');
        }
        $master->google_sheet_url = 'https://docs.google.com/spreadsheets/d/' . $id . '/edit';
        $master->save();

        return $id;
    }

    private function ensureSheet(string $id): void
    {
        $spreadsheet = $this->sheets()->spreadsheets->get($id, ['fields' => 'sheets.properties.title']);
        foreach ($spreadsheet->getSheets() as $sheet) {
            if ($sheet->getProperties()->getTitle() === self::SHEET_NAME) {
                return;
            }
        }

        $this->sheets()->spreadsheets->batchUpdate($id, new Sheets\BatchUpdateSpreadsheetRequest([
            'requests' => [['addSheet' => ['properties' => ['title' => self::SHEET_NAME]]]],
        ]));
    }

    private function ensurePermissions(string $id): void
    {
        $existing = [];
        $pageToken = null;
        do {
            $options = ['fields' => 'nextPageToken,permissions(id,type,emailAddress,role)', 'pageSize' => 100];
            if ($pageToken) {
                $options['pageToken'] = $pageToken;
            }
            $response = $this->drive()->permissions->listPermissions($id, $options);
            foreach ($response->getPermissions() ?: [] as $permission) {
                $key = $permission->getType() === 'anyone'
                    ? 'anyone' : Str::lower((string) $permission->getEmailAddress());
                $existing[$key] = $permission;
            }
            $pageToken = $response->getNextPageToken();
        } while ($pageToken);

        if (isset($existing['anyone'])) {
            $this->drive()->permissions->delete($id, $existing['anyone']->getId());
        }
        foreach (self::EDITOR_EMAILS as $email) {
            if (! isset($existing[Str::lower($email)])) {
                $this->drive()->permissions->create($id, new Drive\Permission([
                    'type' => 'user', 'role' => 'writer', 'emailAddress' => $email,
                ]), ['sendNotificationEmail' => false]);
            }
        }
    }

    private function parseSpreadsheetId(string $url): string
    {
        if (parse_url($url, PHP_URL_HOST) !== 'docs.google.com'
            || ! preg_match('#/spreadsheets/d/([A-Za-z0-9_-]+)#', (string) parse_url($url, PHP_URL_PATH), $matches)) {
            throw new RuntimeException('The Google Sheet URL is invalid.');
        }

        return $matches[1];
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
