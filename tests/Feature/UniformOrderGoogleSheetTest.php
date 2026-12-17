<?php

namespace Tests\Feature;

use App\Exports\UniformOrderExport;
use App\Google\UniformOrderGoogleSheetService;
use App\Models\GoogleSheetMaster;
use App\Models\UniformOrder;
use App\Models\UniformOrderDetail;
use Google\Client;
use Google\Service\Sheets;
use Google\Service\Sheets\Resource\Spreadsheets;
use Google\Service\Sheets\Resource\SpreadsheetsValues;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class UniformOrderGoogleSheetTest extends TestCase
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

        GoogleSheetMaster::create([
            'integration_key' => 'uniform',
            'name' => 'Uniform',
            'google_sheet_url' => 'https://docs.google.com/spreadsheets/d/sheet-id/edit',
        ]);
    }

    public function test_new_order_appends_all_items_without_rewriting_existing_rows(): void
    {
        $values = Mockery::mock(SpreadsheetsValues::class);
        $this->expectHeader($values);
        $values->shouldReceive('get')->once()
            ->with('sheet-id', "'Uniform Orders'!B2:B")
            ->andReturn(new Sheets\ValueRange(['values' => [['UORD-OLD']]]));
        $values->shouldReceive('append')->once()
            ->with('sheet-id', "'Uniform Orders'!A:W", Mockery::on(function ($range) {
                $rows = $range->getValues();

                return count($rows) === 2
                    && $rows[0][0] === 2
                    && $rows[1][0] === 3
                    && $rows[0][1] === 'UORD-NEW'
                    && $rows[1][1] === 'UORD-NEW'
                    && $rows[0][11] === 'Shirt'
                    && $rows[1][11] === 'Trousers';
            }), ['valueInputOption' => 'RAW', 'insertDataOption' => 'INSERT_ROWS']);
        $values->shouldNotReceive('update');
        $values->shouldNotReceive('clear');

        $this->service($values)->syncNewOrder($this->order());
    }

    public function test_existing_order_is_not_appended_again(): void
    {
        $values = Mockery::mock(SpreadsheetsValues::class);
        $this->expectHeader($values);
        $values->shouldReceive('get')->once()
            ->with('sheet-id', "'Uniform Orders'!B2:B")
            ->andReturn(new Sheets\ValueRange(['values' => [['UORD-NEW']]]));
        $values->shouldNotReceive('append');

        $this->service($values)->syncNewOrder($this->order());
    }

    public function test_payment_update_changes_every_matching_item_row(): void
    {
        $values = Mockery::mock(SpreadsheetsValues::class);
        $this->expectHeader($values);
        $values->shouldReceive('get')->once()
            ->with('sheet-id', "'Uniform Orders'!B2:B")
            ->andReturn(new Sheets\ValueRange(['values' => [['UORD-NEW'], ['OTHER'], ['UORD-NEW']]]));
        $values->shouldReceive('batchUpdate')->once()
            ->with('sheet-id', Mockery::on(function ($request) {
                $updates = $request->getData();

                return count($updates) === 2
                    && $updates[0]->getRange() === "'Uniform Orders'!U2:V2"
                    && $updates[1]->getRange() === "'Uniform Orders'!U4:V4"
                    && $updates[0]->getValues() === [['PAID', '17 December 2026 10:30']]
                    && $updates[1]->getValues() === [['PAID', '17 December 2026 10:30']];
            }));
        $values->shouldNotReceive('append');

        $order = $this->order();
        $order->payment_status = 'PAID';
        $order->payment_date = '2026-12-17 10:30:00';
        $this->service($values)->syncNewOrder($order, true);
    }

    public function test_expired_payment_with_no_existing_row_is_appended(): void
    {
        $values = Mockery::mock(SpreadsheetsValues::class);
        $this->expectHeader($values);
        $values->shouldReceive('get')->once()
            ->with('sheet-id', "'Uniform Orders'!B2:B")
            ->andReturn(new Sheets\ValueRange(['values' => []]));
        $values->shouldReceive('append')->once()
            ->with('sheet-id', "'Uniform Orders'!A:W", Mockery::on(function ($range) {
                return $range->getValues()[0][20] === 'EXPIRED'
                    && $range->getValues()[0][21] === '-';
            }), ['valueInputOption' => 'RAW', 'insertDataOption' => 'INSERT_ROWS']);
        $order = $this->order();
        $order->payment_status = 'EXPIRED';

        $this->service($values)->syncNewOrder($order, true);
    }

    public function test_empty_sheet_gets_a_header_before_the_order_is_appended(): void
    {
        $headings = (new UniformOrderExport(collect()))->headings()[3];
        $values = Mockery::mock(SpreadsheetsValues::class);
        $values->shouldReceive('get')->once()
            ->with('sheet-id', "'Uniform Orders'!A1:W1")
            ->andReturn(new Sheets\ValueRange(['values' => []]));
        $values->shouldReceive('update')->once()
            ->with('sheet-id', "'Uniform Orders'!A1:W1", Mockery::on(function ($range) use ($headings) {
                return $range->getValues() === [$headings];
            }), ['valueInputOption' => 'RAW']);
        $values->shouldReceive('get')->once()
            ->with('sheet-id', "'Uniform Orders'!B2:B")
            ->andReturn(new Sheets\ValueRange(['values' => []]));
        $values->shouldReceive('append')->once();

        $this->service($values)->syncNewOrder($this->order());
    }

    public function test_unexpected_header_fails_without_modifying_sheet(): void
    {
        $values = Mockery::mock(SpreadsheetsValues::class);
        $values->shouldReceive('get')->once()
            ->with('sheet-id', "'Uniform Orders'!A1:W1")
            ->andReturn(new Sheets\ValueRange(['values' => [['Other report']]]));
        $values->shouldNotReceive('append');
        $values->shouldNotReceive('update');

        $this->expectException(\RuntimeException::class);
        $this->service($values)->syncNewOrder($this->order());
    }

    private function expectHeader($values): void
    {
        $headings = (new UniformOrderExport(collect()))->headings()[3];
        $values->shouldReceive('get')->once()
            ->with('sheet-id', "'Uniform Orders'!A1:W1")
            ->andReturn(new Sheets\ValueRange(['values' => [$headings]]));
    }

    private function service($values): UniformOrderGoogleSheetService
    {
        $spreadsheets = Mockery::mock(Spreadsheets::class);
        $spreadsheets->shouldReceive('get')->once()
            ->with('sheet-id', ['fields' => 'sheets.properties.title'])
            ->andReturn(new Sheets\Spreadsheet([
                'sheets' => [['properties' => ['title' => 'Uniform Orders']]],
            ]));

        $sheets = new Sheets(new Client());
        $sheets->spreadsheets = $spreadsheets;
        $sheets->spreadsheets_values = $values;

        $service = new UniformOrderGoogleSheetService();
        $property = new \ReflectionProperty($service, 'sheets');
        $property->setAccessible(true);
        $property->setValue($service, $sheets);

        return $service;
    }

    private function order(): UniformOrder
    {
        $order = new UniformOrder([
            'code' => 'UORD-NEW',
            'student_name' => 'Student',
            'branch_name' => 'Branch',
            'level_name' => 'Level',
            'grade_name' => 'Grade',
            'payment_status' => 'PENDING',
        ]);
        $details = collect();
        foreach (['Shirt', 'Trousers'] as $name) {
            $detail = new UniformOrderDetail(['product_name' => $name, 'qty' => 1]);
            $detail->setRelation('product', null);
            $details->push($detail);
        }
        $order->setRelation('details', $details);
        $order->setRelation('branch', null);
        $order->setRelation('level', null);
        $order->setRelation('grade', null);

        return $order;
    }
}
