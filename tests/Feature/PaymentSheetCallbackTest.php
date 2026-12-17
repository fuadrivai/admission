<?php

namespace Tests\Feature;

use App\Google\EnrolmentGoogleSheetService;
use App\Google\UniformOrderGoogleSheetService;
use App\Models\Enrolment;
use App\Models\UniformOrder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class PaymentSheetCallbackTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        ]);
        DB::purge('sqlite');

        foreach (['branches', 'levels', 'grades', 'academic_years'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
            });
        }
        Schema::create('uniform_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('student_name')->nullable();
            $table->string('parent_email')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('level_id')->nullable();
            $table->unsignedBigInteger('grade_id')->nullable();
            $table->string('payment_status')->nullable();
            $table->timestamp('payment_date')->nullable();
            $table->timestamps();
        });
        Schema::create('uniform_order_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('uniform_order_id');
        });
        Schema::create('enrolments', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('status')->nullable();
            $table->unsignedBigInteger('prospects_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('academic_year_id')->nullable();
            $table->timestamps();
        });
        Schema::create('enrolment_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enrolment_id');
            $table->string('code')->nullable();
            $table->string('invoice_id');
            $table->string('payment_status');
            $table->timestamp('payment_date')->nullable();
            $table->timestamps();
        });
        Schema::create('enrolment_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enrolment_transaction_id');
            $table->string('type');
        });
        Schema::create('prospect_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('prospects_id')->nullable();
            $table->unsignedBigInteger('activityable_id');
            $table->string('activityable_type');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * @dataProvider paymentStatuses
     */
    public function test_uniform_callback_schedules_sheet_update(string $status): void
    {
        $id = DB::table('uniform_orders')->insertGetId([
            'code' => 'UORD-TEST', 'student_name' => 'Student', 'payment_status' => 'PENDING',
        ]);
        $googleSheet = Mockery::mock(UniformOrderGoogleSheetService::class);
        $googleSheet->shouldReceive('schedulePaymentSync')->once()
            ->with(Mockery::on(function (UniformOrder $order) use ($id, $status) {
                return $order->id === $id && $order->payment_status === $status;
            }));
        $this->app->instance(UniformOrderGoogleSheetService::class, $googleSheet);

        if ($status === 'PAID') {
            $disk = Mockery::mock(FilesystemAdapter::class);
            $disk->shouldReceive('put')->once();
            $disk->shouldReceive('path')->once()->andReturn('receipt.pdf');
            Storage::shouldReceive('disk')->twice()->with('admission')->andReturn($disk);
        }

        $this->postJson('/api/xendit/callback', [
            'external_id' => 'UORD-TEST',
            'status' => $status,
        ])->assertOk();
        $this->assertSame($status, DB::table('uniform_orders')->where('id', $id)->value('payment_status'));
    }

    /**
     * @dataProvider paymentStatuses
     */
    public function test_other_payment_callback_schedules_enrolment_sheet_update(string $status): void
    {
        $id = DB::table('enrolments')->insertGetId(['code' => 'ENR-TEST', 'status' => 'Active']);
        $transactionId = DB::table('enrolment_transactions')->insertGetId([
            'enrolment_id' => $id, 'invoice_id' => 'INV-ENROL-TEST', 'payment_status' => 'PENDING',
        ]);
        DB::table('enrolment_details')->insert([
            'enrolment_transaction_id' => $transactionId, 'type' => 'dp',
        ]);
        $googleSheet = Mockery::mock(EnrolmentGoogleSheetService::class);
        $googleSheet->shouldReceive('schedulePaymentSync')->once()
            ->with(Mockery::on(function (Enrolment $enrolment) use ($id) {
                return $enrolment->id === $id;
            }));
        $this->app->instance(EnrolmentGoogleSheetService::class, $googleSheet);

        $this->postJson('/api/xendit/callback', [
            'external_id' => 'INV-ENROL-TEST',
            'status' => $status,
        ])->assertOk();
        $this->assertSame($status, DB::table('enrolment_transactions')->where('id', $transactionId)->value('payment_status'));
    }

    public function test_expired_registration_callback_schedules_enrolment_sheet_update(): void
    {
        $id = DB::table('enrolments')->insertGetId(['code' => 'ENR-TEST', 'status' => 'Active']);
        $transactionId = DB::table('enrolment_transactions')->insertGetId([
            'enrolment_id' => $id, 'invoice_id' => 'INV-ENROL-TEST', 'payment_status' => 'PENDING',
        ]);
        DB::table('enrolment_details')->insert([
            'enrolment_transaction_id' => $transactionId, 'type' => 'enrolment',
        ]);
        $googleSheet = Mockery::mock(EnrolmentGoogleSheetService::class);
        $googleSheet->shouldReceive('schedulePaymentSync')->once()
            ->with(Mockery::on(function (Enrolment $enrolment) use ($id) {
                return $enrolment->id === $id;
            }));
        $this->app->instance(EnrolmentGoogleSheetService::class, $googleSheet);

        $this->postJson('/api/xendit/callback', [
            'external_id' => 'INV-ENROL-TEST', 'status' => 'EXPIRED',
        ])->assertOk();
        $this->assertSame('EXPIRED', DB::table('enrolment_transactions')->where('id', $transactionId)->value('payment_status'));
    }

    public function test_sheet_failure_does_not_fail_uniform_payment_callback(): void
    {
        $id = DB::table('uniform_orders')->insertGetId([
            'code' => 'UORD-TEST', 'student_name' => 'Student', 'payment_status' => 'PENDING',
        ]);
        $googleSheet = Mockery::mock(UniformOrderGoogleSheetService::class)->makePartial();
        $googleSheet->shouldReceive('syncNewOrder')->once()->andThrow(new \RuntimeException('unavailable'));
        $this->app->instance(UniformOrderGoogleSheetService::class, $googleSheet);
        Log::shouldReceive('error')->once()->with('Automatic Uniform payment Google Sheets sync failed.', [
            'order_id' => $id, 'exception' => 'unavailable',
        ]);

        $this->postJson('/api/xendit/callback', [
            'external_id' => 'UORD-TEST', 'status' => 'EXPIRED',
        ])->assertOk();
        $this->assertSame('EXPIRED', DB::table('uniform_orders')->where('id', $id)->value('payment_status'));
    }

    public function test_payment_sync_waits_for_commit_and_is_discarded_on_rollback(): void
    {
        $uniformId = DB::table('uniform_orders')->insertGetId([
            'code' => 'UORD-TEST', 'payment_status' => 'PENDING',
        ]);
        $enrolmentId = DB::table('enrolments')->insertGetId([
            'code' => 'ENR-TEST', 'status' => 'Active',
        ]);
        $uniform = UniformOrder::findOrFail($uniformId);
        $enrolment = Enrolment::findOrFail($enrolmentId);
        $uniformSheet = Mockery::mock(UniformOrderGoogleSheetService::class)->makePartial();
        $uniformSheet->shouldReceive('syncNewOrder')->once()
            ->with(Mockery::type(UniformOrder::class), true);
        $enrolmentSheet = Mockery::mock(EnrolmentGoogleSheetService::class)->makePartial();
        $enrolmentSheet->shouldReceive('syncNewEnrolment')->once()
            ->with(Mockery::type(Enrolment::class), true);

        DB::beginTransaction();
        $uniformSheet->schedulePaymentSync($uniform);
        $enrolmentSheet->schedulePaymentSync($enrolment);
        DB::rollBack();

        DB::beginTransaction();
        $uniformSheet->schedulePaymentSync($uniform);
        $enrolmentSheet->schedulePaymentSync($enrolment);
        DB::commit();
    }

    public static function paymentStatuses(): array
    {
        return [['PAID'], ['EXPIRED']];
    }
}
