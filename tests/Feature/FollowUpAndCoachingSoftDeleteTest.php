<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssistanceProgram;
use App\Models\Business;
use App\Models\CoachingSession;
use App\Models\FollowUp;
use App\Models\ObstacleCategory;
use App\Models\ProgramRecommendation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FollowUpAndCoachingSoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_soft_deleting_assistance_program_preserves_follow_up_and_coaching_history_and_displays_program_name(): void
    {
        $officer = User::factory()->create(['role' => User::ROLE_OFFICER]);
        $head = User::factory()->create(['role' => User::ROLE_VILLAGE_HEAD]);
        $owner = User::factory()->create(['role' => User::ROLE_BUSINESS_OWNER]);

        $business = Business::factory()->verified($officer)->create([
            'user_id' => $owner->id,
            'created_by' => $owner->id,
            'business_name' => 'Kopi Gunung Sejahtera',
        ]);

        $program = AssistanceProgram::factory()->active()->create([
            'name' => 'Program Hibah Alat Sangrai',
            'created_by' => $officer->id,
        ]);

        $category = ObstacleCategory::factory()->create();
        $assessment = Assessment::factory()->completed()->create([
            'business_id' => $business->id,
            'filled_by' => $owner->id,
            'primary_obstacle_category_id' => $category->id,
        ]);

        $recommendation = ProgramRecommendation::factory()->create([
            'business_id' => $business->id,
            'assistance_program_id' => $program->id,
            'assessment_id' => $assessment->id,
            'obstacle_category_id' => $category->id,
            'is_active' => true,
            'applied_at' => now(),
        ]);

        $pendingFollowUp = FollowUp::query()->create([
            'business_id' => $business->id,
            'program_recommendation_id' => $recommendation->id,
            'assistance_program_id' => $program->id,
            'submitted_by' => $officer->id,
            'planned_activity' => 'Pengajuan Alat Sangrai Tahap 1',
            'planned_on' => now()->addDays(5)->toDateString(),
            'submission_note' => 'Menunggu persetujuan.',
            'status' => 'pending',
        ]);

        $approvedFollowUp = FollowUp::query()->create([
            'business_id' => $business->id,
            'assistance_program_id' => $program->id,
            'submitted_by' => $officer->id,
            'decided_by' => $head->id,
            'decided_at' => now(),
            'planned_activity' => 'Pelatihan Sangrai Kopi',
            'planned_on' => now()->addDays(7)->toDateString(),
            'submission_note' => 'Sudah disetujui.',
            'decision_note' => 'Disetujui.',
            'status' => 'approved',
        ]);

        $coachingSession = CoachingSession::query()->create([
            'follow_up_id' => $approvedFollowUp->id,
            'business_id' => $business->id,
            'assistance_program_id' => $program->id,
            'recorded_by' => $officer->id,
            'title' => 'Sesi Pembinaan Sangrai Kopi',
            'held_on' => now()->addDays(10),
            'description' => 'Pendampingan penggunaan alat sangrai.',
            'outcome' => 'UMKM siap produksi.',
            'status' => 'completed',
        ]);

        $program->delete();

        $this->assertSoftDeleted('assistance_programs', ['id' => $program->id]);
        $this->assertDatabaseHas('follow_ups', ['id' => $pendingFollowUp->id]);
        $this->assertDatabaseHas('follow_ups', ['id' => $approvedFollowUp->id]);
        $this->assertDatabaseHas('coaching_sessions', ['id' => $coachingSession->id]);

        $this->actingAs($officer)
            ->get(route('petugas.tindak-lanjut'))
            ->assertOk()
            ->assertSee('Program Hibah Alat Sangrai');

        $this->actingAs($head)
            ->get(route('pimpinan.persetujuan-tindak-lanjut'))
            ->assertOk()
            ->assertSee('Program Hibah Alat Sangrai');

        $this->actingAs($officer)
            ->get(route('petugas.catat-pembinaan'))
            ->assertOk()
            ->assertSee('Program Hibah Alat Sangrai');

        $this->actingAs($head)
            ->get(route('pimpinan.riwayat-pembinaan'))
            ->assertOk()
            ->assertSee('Program Hibah Alat Sangrai');

        $this->actingAs($owner)
            ->get(route('umkm.riwayat-pembinaan'))
            ->assertOk()
            ->assertSee('Program Hibah Alat Sangrai');

        $this->actingAs($head)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Program Hibah Alat Sangrai');
    }

    public function test_soft_deleting_business_preserves_follow_up_and_coaching_history_and_displays_business_name(): void
    {
        $officer = User::factory()->create(['role' => User::ROLE_OFFICER]);
        $head = User::factory()->create(['role' => User::ROLE_VILLAGE_HEAD]);
        $owner = User::factory()->create(['role' => User::ROLE_BUSINESS_OWNER]);

        $business = Business::factory()->verified($officer)->create([
            'user_id' => $owner->id,
            'created_by' => $owner->id,
            'business_name' => 'Batik Tulis Lestari',
        ]);

        $program = AssistanceProgram::factory()->active()->create([
            'name' => 'Program Pewarnaan Alami',
            'created_by' => $officer->id,
        ]);

        $pendingFollowUp = FollowUp::query()->create([
            'business_id' => $business->id,
            'assistance_program_id' => $program->id,
            'submitted_by' => $officer->id,
            'planned_activity' => 'Pengajuan Bahan Pewarna Alami',
            'planned_on' => now()->addDays(5)->toDateString(),
            'submission_note' => 'Menunggu persetujuan kepala desa.',
            'status' => 'pending',
        ]);

        $approvedFollowUp = FollowUp::query()->create([
            'business_id' => $business->id,
            'assistance_program_id' => $program->id,
            'submitted_by' => $officer->id,
            'decided_by' => $head->id,
            'decided_at' => now(),
            'planned_activity' => 'Pelatihan Batik Ramah Lingkungan',
            'planned_on' => now()->addDays(7)->toDateString(),
            'submission_note' => 'Sudah disetujui.',
            'decision_note' => 'Disetujui.',
            'status' => 'approved',
        ]);

        $coachingSession = CoachingSession::query()->create([
            'follow_up_id' => $approvedFollowUp->id,
            'business_id' => $business->id,
            'assistance_program_id' => $program->id,
            'recorded_by' => $officer->id,
            'title' => 'Sesi Pembinaan Pewarnaan Batik',
            'held_on' => now()->addDays(10),
            'description' => 'Pendampingan teknik pewarnaan alami.',
            'outcome' => 'Produksi batik ramah lingkungan berjalan.',
            'status' => 'completed',
        ]);

        $business->delete();

        $this->assertSoftDeleted('businesses', ['id' => $business->id]);
        $this->assertDatabaseHas('follow_ups', ['id' => $pendingFollowUp->id]);
        $this->assertDatabaseHas('follow_ups', ['id' => $approvedFollowUp->id]);
        $this->assertDatabaseHas('coaching_sessions', ['id' => $coachingSession->id]);

        $this->actingAs($officer)
            ->get(route('petugas.tindak-lanjut'))
            ->assertOk()
            ->assertSee('Batik Tulis Lestari');

        $this->actingAs($head)
            ->get(route('pimpinan.persetujuan-tindak-lanjut'))
            ->assertOk()
            ->assertSee('Batik Tulis Lestari');

        $this->actingAs($officer)
            ->get(route('petugas.catat-pembinaan'))
            ->assertOk()
            ->assertSee('Batik Tulis Lestari');

        $this->actingAs($head)
            ->get(route('pimpinan.riwayat-pembinaan'))
            ->assertOk()
            ->assertSee('Batik Tulis Lestari');

        $this->actingAs($head)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Batik Tulis Lestari');
    }

    public function test_new_follow_up_form_does_not_offer_or_accept_soft_deleted_assistance_program(): void
    {
        $officer = User::factory()->create(['role' => User::ROLE_OFFICER]);
        $owner = User::factory()->create(['role' => User::ROLE_BUSINESS_OWNER]);

        $business = Business::factory()->verified($officer)->create([
            'user_id' => $owner->id,
            'created_by' => $owner->id,
            'business_name' => 'Kerajinan Bambu Nusantara',
        ]);

        $activeProgram = AssistanceProgram::factory()->active()->create([
            'name' => 'Program Pemasaran Digital Aktif',
            'created_by' => $officer->id,
        ]);

        $deletedProgram = AssistanceProgram::factory()->active()->create([
            'name' => 'Program Lama Sudah Dihapus',
            'created_by' => $officer->id,
        ]);

        $category = ObstacleCategory::factory()->create();
        $assessment = Assessment::factory()->completed()->create([
            'business_id' => $business->id,
            'filled_by' => $owner->id,
            'primary_obstacle_category_id' => $category->id,
        ]);

        ProgramRecommendation::factory()->create([
            'business_id' => $business->id,
            'assistance_program_id' => $activeProgram->id,
            'assessment_id' => $assessment->id,
            'obstacle_category_id' => $category->id,
            'is_active' => true,
            'applied_at' => now(),
        ]);

        $deletedRecommendation = ProgramRecommendation::factory()->create([
            'business_id' => $business->id,
            'assistance_program_id' => $deletedProgram->id,
            'assessment_id' => $assessment->id,
            'obstacle_category_id' => $category->id,
            'is_active' => true,
            'applied_at' => now(),
        ]);

        $deletedProgram->delete();

        $this->actingAs($officer)
            ->get(route('petugas.tindak-lanjut'))
            ->assertOk()
            ->assertSee('Program Pemasaran Digital Aktif')
            ->assertDontSee('Program Lama Sudah Dihapus')
            ->assertDontSee('rec_'.$deletedRecommendation->id);

        $this->actingAs($officer)
            ->postJson(route('petugas.tindak-lanjut.store'), [
                'business_id' => $business->id,
                'program_recommendation_id' => $deletedRecommendation->id,
                'assistance_program_id' => $deletedProgram->id,
                'planned_activity' => 'Mencoba Program Terhapus',
                'planned_on' => now()->addDays(7)->toDateString(),
                'submission_note' => 'Seharusnya ditolak validasi.',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['assistance_program_id']);
    }
}
