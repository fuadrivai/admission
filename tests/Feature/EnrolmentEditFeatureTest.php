<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EnrolmentEditFeatureTest extends TestCase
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
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('sqlite');

        foreach (['branches', 'academic_years', 'levels'] as $table) {
            Schema::create($table, function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
            });
        }
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('level_id');
        });

        Schema::create('prospects', function (Blueprint $table) {
            $table->id();
            foreach (['code', 'parent_name', 'email', 'phone_number', 'relationship', 'zipcode', 'address',
                'child_name', 'date_of_birth', 'place_of_birth', 'current_school'] as $field) {
                $table->string($field)->nullable();
            }
            $table->timestamps();
        });
        Schema::create('enrolments', function (Blueprint $table) {
            $table->id();
            foreach (['prospects_id', 'branch_id', 'level_id', 'grade_id', 'academic_year_id',
                'merged_into_enrolment_id'] as $field) {
                $table->unsignedBigInteger($field)->nullable();
            }
            foreach (['code', 'academic_year', 'parent_name', 'email', 'phone_number', 'relationship',
                'zipcode', 'address', 'child_name', 'child_nick_name', 'date_of_birth', 'place_of_birth',
                'current_school', 'child_sosmed', 'is_current_student', 'student_branch', 'mhis_portal_username',
                'knowledge_about_program', 'info_from', 'info_from_message', 'reason_for_enrolment',
                'preferred_program', 'expectation_mhis_impact', 'trust_reason', 'recommender_name',
                'recommender_phone', 'recommender_child_name', 'recommender_child_class', 'source_data',
                'status', 'invoice_id', 'payment_status', 'payment_url', 'registration_fee'] as $field) {
                $table->string($field)->nullable();
            }
            $table->boolean('already_visit')->default(false);
            $table->boolean('open_day_visited')->default(false);
            $table->timestamps();
        });
        Schema::create('prospect_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prospects_id')->constrained('prospects');
            $table->morphs('activityable');
            $table->string('note')->nullable();
            $table->timestamps();
        });
        Schema::create('enrolment_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enrolment_id');
            $table->string('invoice_id');
            $table->string('payment_status');
            $table->decimal('total_amount');
            $table->timestamps();
        });
        Schema::create('enrolment_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enrolment_transaction_id');
            $table->string('type');
        });
        Schema::create('admissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enrolment_id');
        });

        DB::table('grades')->insert([
            ['id' => 3, 'name' => 'Grade 1', 'level_id' => 2],
            ['id' => 5, 'name' => 'Grade 2', 'level_id' => 2],
            ['id' => 9, 'name' => 'Other Level', 'level_id' => 9],
        ]);
        DB::table('academic_years')->insert([
            ['id' => 4, 'name' => '2026'],
            ['id' => 8, 'name' => '2027'],
        ]);
        DB::table('prospects')->insert([
            'id' => 1, 'code' => 'P-1', 'parent_name' => 'Different prospect name',
            'child_name' => 'Old child', 'email' => 'old@example.com',
        ]);
        DB::table('enrolments')->insert([
            'id' => 1, 'prospects_id' => 1, 'code' => 'E-1', 'branch_id' => 1,
            'level_id' => 2, 'grade_id' => 3, 'academic_year_id' => 4, 'academic_year' => '2026',
            'parent_name' => 'Old parent', 'child_name' => 'Old child', 'email' => 'old@example.com',
            'phone_number' => '081234', 'date_of_birth' => '2020-01-02', 'is_current_student' => 'no',
            'source_data' => 'external', 'status' => 'Active', 'invoice_id' => 'INV-1',
            'payment_status' => 'PENDING', 'registration_fee' => '100',
        ]);
        DB::table('enrolment_transactions')->insert([
            'id' => 1, 'enrolment_id' => 1, 'invoice_id' => 'INV-1',
            'payment_status' => 'PENDING', 'total_amount' => 100,
        ]);

        $user = new User(['name' => 'Staff', 'email' => 'staff@example.com']);
        $user->id = 7;
        $user->role = 'staff';
        $this->actingAs($user);
    }

    public function test_edit_form_preserves_boolean_values_and_hides_invoice_fields(): void
    {
        $this->get(route('enrolment.edit', 1))
            ->assertOk()
            ->assertSee(route('enrolment.edit-data', 1));

        $this->get(route('enrolment.edit-data', 1))
            ->assertOk()
            ->assertSeeInOrder(['Student Information', 'Parent Information'])
            ->assertSee('value="0" selected', false)
            ->assertDontSee('name="invoice_id"', false)
            ->assertSee('name="grade_id"', false)
            ->assertSee('Grade 2')
            ->assertDontSee('Other Level')
            ->assertSee('name="academic_year_id"', false)
            ->assertSee('name="source_data"', false);
    }

    public function test_update_syncs_changed_prospect_fields_and_records_history_without_touching_invoice(): void
    {
        $this->put(route('enrolment.update', 1), [
            'child_name' => 'New child',
            'date_of_birth' => '2021-02-03',
            'code' => 'FORGED', 'prospects_id' => 9, 'branch_id' => 9, 'level_id' => 9,
            'academic_year' => '2030',
            'invoice_id' => 'FORGED', 'registration_fee' => '1', 'payment_status' => 'PAID',
        ])->assertRedirect(route('enrolment.edit', 1));

        $this->assertDatabaseHas('enrolments', [
            'id' => 1, 'child_name' => 'New child', 'code' => 'E-1', 'prospects_id' => 1,
            'branch_id' => 1, 'level_id' => 2, 'grade_id' => 3, 'academic_year_id' => 4,
            'academic_year' => '2026', 'invoice_id' => 'INV-1', 'payment_status' => 'PENDING',
            'registration_fee' => '100', 'source_data' => 'external',
        ]);
        $this->assertDatabaseHas('prospects', [
            'id' => 1, 'child_name' => 'New child', 'date_of_birth' => '2021-02-03',
            'parent_name' => 'Different prospect name',
        ]);
        $this->assertDatabaseHas('enrolment_transactions', [
            'id' => 1, 'invoice_id' => 'INV-1', 'payment_status' => 'PENDING', 'total_amount' => 100,
        ]);
        $this->assertDatabaseHas('prospect_activities', [
            'prospects_id' => 1, 'activityable_id' => 1, 'activityable_type' => \App\Models\Enrolment::class,
            'note' => 'Enrolment updated by user #7: child_name, date_of_birth',
        ]);
        $this->get(route('enrolment.edit', 1))
            ->assertOk()
            ->assertSee('Enrolment updated by user #7: child_name, date_of_birth');
    }

    public function test_unchanged_data_does_not_create_history(): void
    {
        $this->put(route('enrolment.update', 1), [
            'child_name' => 'Old child', 'date_of_birth' => '2020-01-02', 'already_visit' => '0',
            'grade_id' => 3, 'academic_year_id' => 4, 'source_data' => 'external',
        ])->assertRedirect(route('enrolment.edit', 1));

        $this->assertDatabaseCount('prospect_activities', 0);
    }

    public function test_registration_details_can_change_without_modifying_invoice(): void
    {
        $this->put(route('enrolment.update', 1), [
            'grade_id' => 5, 'academic_year_id' => 8, 'academic_year' => 'FORGED',
            'source_data' => 'internal',
        ])->assertRedirect(route('enrolment.edit', 1));

        $this->assertDatabaseHas('enrolments', [
            'id' => 1, 'grade_id' => 5, 'academic_year_id' => 8, 'academic_year' => '2027',
            'source_data' => 'internal', 'invoice_id' => 'INV-1', 'registration_fee' => '100',
            'payment_status' => 'PENDING',
        ]);
        $this->assertDatabaseHas('enrolment_transactions', [
            'id' => 1, 'invoice_id' => 'INV-1', 'payment_status' => 'PENDING', 'total_amount' => 100,
        ]);
        $history = DB::table('prospect_activities')->where('prospects_id', 1)->value('note');
        foreach (['grade_id', 'academic_year_id', 'academic_year', 'source_data'] as $field) {
            $this->assertStringContainsString($field, $history);
        }
    }

    public function test_registration_details_reject_invalid_grade_and_year(): void
    {
        $this->put(route('enrolment.update', 1), [
            'grade_id' => 9, 'academic_year_id' => 8, 'source_data' => 'internal',
        ])->assertSessionHasErrors('grade_id');
        $this->put(route('enrolment.update', 1), [
            'grade_id' => 5, 'academic_year_id' => 999, 'source_data' => 'internal',
        ])->assertSessionHasErrors('academic_year_id');
        $this->put(route('enrolment.update', 1), [
            'source_data' => 'other',
        ])->assertSessionHasErrors('source_data');
        $this->assertDatabaseHas('enrolments', [
            'id' => 1, 'grade_id' => 3, 'academic_year_id' => 4, 'academic_year' => '2026',
            'source_data' => 'external',
        ]);
        $this->assertDatabaseCount('prospect_activities', 0);
    }

    public function test_missing_prospect_and_merged_enrolment_cannot_be_updated(): void
    {
        DB::table('enrolments')->where('id', 1)->update(['prospects_id' => null]);
        $this->from(route('enrolment.edit-data', 1))
            ->put(route('enrolment.update', 1), ['child_name' => 'New child'])
            ->assertSessionHasErrors('prospect');
        $this->assertDatabaseHas('enrolments', ['id' => 1, 'child_name' => 'Old child']);

        DB::table('enrolments')->where('id', 1)->update(['merged_into_enrolment_id' => 2]);
        $this->get(route('enrolment.edit-data', 1))->assertForbidden();
        $this->put(route('enrolment.update', 1), ['child_name' => 'New child'])->assertForbidden();
    }

    public function test_invalid_input_is_not_saved(): void
    {
        $this->put(route('enrolment.update', 1), ['email' => 'not-an-email'])
            ->assertSessionHasErrors('email');
        $this->assertDatabaseHas('enrolments', ['id' => 1, 'email' => 'old@example.com']);
        $this->assertDatabaseCount('prospect_activities', 0);
    }

    public function test_history_failure_rolls_back_both_records(): void
    {
        DB::statement("CREATE TRIGGER reject_activity BEFORE INSERT ON prospect_activities BEGIN SELECT RAISE(ABORT, 'history failure'); END");

        $this->put(route('enrolment.update', 1), ['child_name' => 'New child'])
            ->assertStatus(500);

        $this->assertDatabaseHas('enrolments', ['id' => 1, 'child_name' => 'Old child']);
        $this->assertDatabaseHas('prospects', ['id' => 1, 'child_name' => 'Old child']);
    }
}
