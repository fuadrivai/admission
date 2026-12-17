<?php

namespace Tests\Feature;

use App\Exports\EnrolmentExport;
use App\Google\EnrolmentGoogleSheetService;
use App\Models\Enrolment;
use App\Models\EnrolmentDetail;
use App\Models\EnrolmentTransaction;
use App\Models\GoogleSheetMaster;
use App\Models\Prospects;
use App\Models\User;
use App\Services\EnrolmentService;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\Resource\Permissions;
use Google\Service\Sheets;
use Google\Service\Sheets\Resource\Spreadsheets;
use Google\Service\Sheets\Resource\SpreadsheetsValues;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class EnrolmentGoogleSheetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);
        DB::purge('sqlite');

        Schema::create('google_sheet_masters', function (Blueprint $table) {
            $table->id();
            $table->string('integration_key');
            $table->string('name');
            $table->text('google_sheet_url')->nullable();
            $table->timestamps();
        });
        Schema::create('enrolments', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('child_name')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('academic_year_id')->nullable();
            $table->unsignedBigInteger('merged_into_enrolment_id')->nullable();
            $table->timestamps();
        });
        foreach (['branches', 'academic_years'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
            });
        }
        GoogleSheetMaster::create([
            'integration_key' => 'enrolment',
            'name' => 'Enrolment',
            'google_sheet_url' => 'https://docs.google.com/spreadsheets/d/sheet-id/edit',
        ]);
    }

    public function test_new_enrolment_is_appended_using_export_columns(): void
    {
        $values = Mockery::mock(SpreadsheetsValues::class);
        $this->expectHeader($values);
        $values->shouldReceive('get')->once()->with('sheet-id', 'Enrolments!B2:B')
            ->andReturn(new Sheets\ValueRange(['values' => [['OLD']]]));
        $values->shouldReceive('append')->once()
            ->with('sheet-id', 'Enrolments!A:AT', Mockery::on(function ($range) {
                $rows = $range->getValues();

                return count($rows) === 1 && count($rows[0]) === 46
                    && $rows[0][0] === 2 && $rows[0][1] === 'NEW'
                    && $rows[0][15] === 'Student';
            }), ['valueInputOption' => 'RAW', 'insertDataOption' => 'INSERT_ROWS']);
        $values->shouldNotReceive('clear');
        $values->shouldNotReceive('update');

        $enrolment = $this->enrolment();
        $prospect = new Prospects();
        $prospect->setRelation('enrolment', new Enrolment(['code' => 'OTHER']));
        $enrolment->setRelation('prospect', $prospect);
        $this->service($values)->syncNewEnrolment($enrolment);
    }

    public function test_manual_sync_uses_submitted_filters(): void
    {
        $orders = collect([$this->enrolment()]);
        $query = Mockery::mock(\Illuminate\Database\Eloquent\Builder::class);
        $query->shouldReceive('with')->once()->with(['level', 'grade', 'transactions.details'])->andReturnSelf();
        $query->shouldReceive('get')->once()->andReturn($orders);
        $enrolments = Mockery::mock(EnrolmentService::class);
        $enrolments->shouldReceive('search')->once()->with(Mockery::on(function ($request) {
            return $request->input('branch') === '2' && $request->input('status') === 'PAID';
        }))->andReturn($query);
        $this->app->instance(EnrolmentService::class, $enrolments);

        $googleSheet = Mockery::mock(EnrolmentGoogleSheetService::class);
        $googleSheet->shouldReceive('sync')->once()->with($orders)
            ->andReturn('https://docs.google.com/spreadsheets/d/sheet-id/edit');
        $this->app->instance(EnrolmentGoogleSheetService::class, $googleSheet);

        $user = new User(['name' => 'Admin', 'role' => 'admin']);
        $user->id = 1;
        $this->actingAs($user)->post(route('enrolment.google-sheet'), [
            'branch' => '2',
            'status' => 'PAID',
        ])->assertRedirect(route('enrolment.index', ['branch' => '2', 'status' => 'PAID']))
            ->assertSessionHas('google_sheet_url');
    }

    public function test_manual_sync_writes_report_and_applies_private_editor_permissions(): void
    {
        $values = Mockery::mock(SpreadsheetsValues::class);
        $values->shouldReceive('update')->once()
            ->with('sheet-id', 'Enrolments!A1:AT2', Mockery::on(function ($range) {
                $rows = $range->getValues();

                return count($rows) === 2 && $rows[1][1] === 'NEW' && $rows[1][15] === 'Student';
            }), ['valueInputOption' => 'RAW']);
        $values->shouldReceive('clear')->once()
            ->with('sheet-id', 'Enrolments!A3:AT', Mockery::type(Sheets\ClearValuesRequest::class));

        $service = $this->service($values, true);
        $permissions = Mockery::mock(Permissions::class);
        $permissions->shouldReceive('listPermissions')->once()->andReturn(new Drive\PermissionList([
            'permissions' => [['id' => 'public', 'type' => 'anyone']],
        ]));
        $permissions->shouldReceive('delete')->once()->with('sheet-id', 'public');
        $permissions->shouldReceive('create')->times(3)->with(
            'sheet-id',
            Mockery::on(function ($permission) {
                return $permission->getType() === 'user' && $permission->getRole() === 'writer';
            }),
            ['sendNotificationEmail' => false]
        );
        $drive = new Drive(new Client());
        $drive->permissions = $permissions;
        $property = new \ReflectionProperty($service, 'drive');
        $property->setAccessible(true);
        $property->setValue($service, $drive);

        $this->assertSame(
            'https://docs.google.com/spreadsheets/d/sheet-id/edit',
            $service->sync(collect([$this->enrolment()]))
        );
    }

    public function test_existing_enrolment_is_not_duplicated(): void
    {
        $values = Mockery::mock(SpreadsheetsValues::class);
        $this->expectHeader($values);
        $values->shouldReceive('get')->once()->with('sheet-id', 'Enrolments!B2:B')
            ->andReturn(new Sheets\ValueRange(['values' => [['NEW']]]));
        $values->shouldNotReceive('append');

        $this->service($values)->syncNewEnrolment($this->enrolment());
    }

    public function test_payment_updates_include_registration_and_each_other_transaction(): void
    {
        $values = Mockery::mock(SpreadsheetsValues::class);
        $this->expectHeader($values);
        $values->shouldReceive('get')->once()->with('sheet-id', 'Enrolments!B2:B')
            ->andReturn(new Sheets\ValueRange(['values' => [['NEW']]]));
        $values->shouldReceive('batchUpdate')->once()->with('sheet-id', Mockery::on(function ($request) {
            $updates = $request->getData();

            return count($updates) === 2
                && $updates[0]->getRange() === 'Enrolments!AM2:AN2'
                && $updates[0]->getValues() === [['PAID', '17 December 2026 10:30']]
                && $updates[1]->getRange() === 'Enrolments!AT2'
                && $updates[1]->getValues() === [['DP-1 (dp): EXPIRED; DP-2 (other): PAID - 17 December 2026 11:00']];
        }));
        $values->shouldNotReceive('append');

        $enrolment = $this->enrolment();
        $registration = (new EnrolmentTransaction())->forceFill([
            'payment_status' => 'PAID', 'payment_date' => '2026-12-17 10:30:00',
        ]);
        $dp = (new EnrolmentTransaction())->forceFill([
            'id' => 1, 'invoice_id' => 'DP-1', 'payment_status' => 'EXPIRED',
        ]);
        $dp->setRelation('details', collect([new EnrolmentDetail(['type' => 'dp'])]));
        $other = (new EnrolmentTransaction())->forceFill([
            'id' => 2, 'invoice_id' => 'DP-2', 'payment_status' => 'PAID',
            'payment_date' => '2026-12-17 11:00:00',
        ]);
        $other->setRelation('details', collect([new EnrolmentDetail(['type' => 'other'])]));
        $enrolment->setRelation('initialPaymentTransaction', $registration);
        $enrolment->setRelation('transactions', collect([$dp, $other]));

        $this->service($values)->syncNewEnrolment($enrolment, true);
    }

    public function test_legacy_sheet_is_upgraded_and_existing_payment_data_is_backfilled(): void
    {
        Schema::create('enrolment_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enrolment_id');
            $table->string('invoice_id');
            $table->string('payment_status');
            $table->timestamp('payment_date')->nullable();
        });
        Schema::create('enrolment_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enrolment_transaction_id');
            $table->string('type');
        });
        $old = Enrolment::create(['code' => 'OLD']);
        DB::table('enrolment_transactions')->insert([
            'id' => 1, 'enrolment_id' => $old->id, 'invoice_id' => 'DP-OLD', 'payment_status' => 'PENDING',
        ]);
        DB::table('enrolment_details')->insert([
            'enrolment_transaction_id' => 1, 'type' => 'dp',
        ]);

        $values = Mockery::mock(SpreadsheetsValues::class);
        $legacy = (new EnrolmentExport(collect()))->headings()[2];
        $values->shouldReceive('get')->once()->with('sheet-id', 'Enrolments!A1:AT1')
            ->andReturn(new Sheets\ValueRange(['values' => [$legacy]]));
        $values->shouldReceive('get')->once()->with('sheet-id', 'Enrolments!B2:B')
            ->andReturn(new Sheets\ValueRange(['values' => [['OLD'], ['NEW']]]));
        $values->shouldReceive('batchUpdate')->once()->with('sheet-id', Mockery::on(function ($request) {
            $updates = $request->getData();

            return count($updates) === 5
                && $updates[0]->getRange() === 'Enrolments!AT1'
                && $updates[2]->getRange() === 'Enrolments!AT2'
                && $updates[2]->getValues() === [['DP-OLD (dp): PENDING']]
                && $updates[4]->getRange() === 'Enrolments!AT3';
        }));
        $values->shouldNotReceive('append');

        $this->service($values)->syncNewEnrolment($this->enrolment(), true);
    }

    public function test_missing_sheet_triggers_initial_sync(): void
    {
        GoogleSheetMaster::where('integration_key', 'enrolment')->delete();
        $service = Mockery::mock(EnrolmentGoogleSheetService::class)->makePartial();
        $service->shouldReceive('sync')->once()->with(Mockery::on(function ($enrolments) {
            return $enrolments->isEmpty();
        }))->andReturn('https://docs.google.com/spreadsheets/d/new-sheet/edit');

        $service->syncNewEnrolment($this->enrolment());
    }

    public function test_unexpected_header_is_not_overwritten(): void
    {
        $values = Mockery::mock(SpreadsheetsValues::class);
        $values->shouldReceive('get')->once()->with('sheet-id', 'Enrolments!A1:AT1')
            ->andReturn(new Sheets\ValueRange(['values' => [['Other report']]]));
        $values->shouldNotReceive('update');
        $values->shouldNotReceive('append');

        $this->expectException(\RuntimeException::class);
        $this->service($values)->syncNewEnrolment($this->enrolment());
    }

    public function test_automatic_sync_runs_only_after_commit_and_not_after_rollback(): void
    {
        $enrolment = Enrolment::create(['code' => 'NEW']);
        $service = Mockery::mock(EnrolmentGoogleSheetService::class)->makePartial();
        $service->shouldReceive('syncNewEnrolment')->once()
            ->with(Mockery::on(function ($saved) use ($enrolment) {
                return $saved->id === $enrolment->id;
            }));

        DB::beginTransaction();
        $service->scheduleNewEnrolment($enrolment);
        DB::rollBack();

        DB::beginTransaction();
        $service->scheduleNewEnrolment($enrolment);
        DB::commit();
    }

    public function test_automatic_sync_failure_is_logged_without_failing_enrolment(): void
    {
        $enrolment = Enrolment::create(['code' => 'NEW']);
        $service = Mockery::mock(EnrolmentGoogleSheetService::class)->makePartial();
        $service->shouldReceive('syncNewEnrolment')->once()->andThrow(new \RuntimeException('unavailable'));
        Log::shouldReceive('error')->once()->with('Automatic Enrolment Google Sheets sync failed.', [
            'enrolment_id' => $enrolment->id,
            'exception' => 'unavailable',
        ]);

        $service->scheduleNewEnrolment($enrolment);
    }

    private function expectHeader($values): void
    {
        $headings = array_merge((new EnrolmentExport(collect()))->headings()[2], ['DP / Other Payments']);
        $values->shouldReceive('get')->once()->with('sheet-id', 'Enrolments!A1:AT1')
            ->andReturn(new Sheets\ValueRange(['values' => [$headings]]));
    }

    private function service($values, bool $checkSpreadsheet = false): EnrolmentGoogleSheetService
    {
        $spreadsheets = Mockery::mock(Spreadsheets::class);
        if ($checkSpreadsheet) {
            $spreadsheets->shouldReceive('get')->once()
                ->with('sheet-id', ['fields' => 'spreadsheetId'])
                ->andReturn(new Sheets\Spreadsheet(['spreadsheetId' => 'sheet-id']));
        }
        $spreadsheets->shouldReceive('get')->once()
            ->with('sheet-id', ['fields' => 'sheets.properties.title'])
            ->andReturn(new Sheets\Spreadsheet([
                'sheets' => [['properties' => ['title' => 'Enrolments']]],
            ]));

        $sheets = new Sheets(new Client());
        $sheets->spreadsheets = $spreadsheets;
        $sheets->spreadsheets_values = $values;
        $service = new EnrolmentGoogleSheetService();
        $property = new \ReflectionProperty($service, 'sheets');
        $property->setAccessible(true);
        $property->setValue($service, $sheets);

        return $service;
    }

    private function enrolment(): Enrolment
    {
        $enrolment = new Enrolment(['code' => 'NEW', 'child_name' => 'Student']);
        foreach (['branch', 'level', 'grade', 'initialPaymentTransaction', 'prospect'] as $relation) {
            $enrolment->setRelation($relation, null);
        }
        $enrolment->setRelation('transactions', collect());

        return $enrolment;
    }
}
