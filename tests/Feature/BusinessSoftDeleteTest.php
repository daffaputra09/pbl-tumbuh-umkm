<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\AssessmentAnswer;
use App\Models\AssessmentCategoryScore;
use App\Models\AssistanceProgram;
use App\Models\Business;
use App\Models\BusinessType;
use App\Models\CoachingSession;
use App\Models\FollowUp;
use App\Models\ObstacleCategory;
use App\Models\Product;
use App\Models\ProgramRecommendation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessSoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_officer_can_soft_delete_business_and_related_products_while_preserving_history(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/keripik.jpg', 'image-bytes');

        $officer = User::factory()->create(['role' => User::ROLE_OFFICER]);
        $owner = User::factory()->create(['role' => User::ROLE_BUSINESS_OWNER]);
        $type = BusinessType::factory()->create();

        $business = Business::factory()->verified($officer)->create([
            'user_id' => $owner->id,
            'created_by' => $owner->id,
            'business_type_id' => $type->id,
            'business_name' => 'Keripik Sejahtera',
            'operational_status' => 'active',
        ]);

        $product = Product::query()->create([
            'business_id' => $business->id,
            'name' => 'Keripik Pisang',
            'category' => 'Makanan',
            'photo_path' => 'products/keripik.jpg',
            'is_active' => true,
        ]);

        $category = ObstacleCategory::factory()->create();
        $assessment = Assessment::factory()->completed()->create([
            'business_id' => $business->id,
            'filled_by' => $owner->id,
            'primary_obstacle_category_id' => $category->id,
        ]);
        $answer = AssessmentAnswer::factory()->create([
            'assessment_id' => $assessment->id,
        ]);
        $score = AssessmentCategoryScore::factory()->create([
            'assessment_id' => $assessment->id,
            'obstacle_category_id' => $category->id,
        ]);
        $program = AssistanceProgram::factory()->active()->create([
            'created_by' => $officer->id,
        ]);
        $recommendation = ProgramRecommendation::factory()->create([
            'business_id' => $business->id,
            'assistance_program_id' => $program->id,
            'assessment_id' => $assessment->id,
            'obstacle_category_id' => $category->id,
        ]);
        $followUp = FollowUp::query()->create([
            'business_id' => $business->id,
            'program_recommendation_id' => $recommendation->id,
            'assistance_program_id' => $program->id,
            'submitted_by' => $owner->id,
            'planned_activity' => 'Pelatihan Kemasan',
            'planned_on' => now()->addDays(7)->toDateString(),
            'submission_note' => 'Ingin mengikuti pelatihan.',
            'status' => 'approved',
            'decided_by' => $officer->id,
            'decided_at' => now(),
        ]);
        $coaching = CoachingSession::query()->create([
            'follow_up_id' => $followUp->id,
            'business_id' => $business->id,
            'assistance_program_id' => $program->id,
            'recorded_by' => $officer->id,
            'title' => 'Sesi Pembinaan Kemasan',
            'held_on' => now()->addDays(10),
            'description' => 'Pendampingan desain kemasan.',
            'status' => 'scheduled',
        ]);

        $this->actingAs($officer)
            ->get(route('petugas.umkm.detail', $business->id))
            ->assertOk()
            ->assertSee('Hapus UMKM');

        $response = $this->actingAs($officer)
            ->delete(route('petugas.umkm.destroy', $business->id));

        $response->assertRedirect(route('petugas.umkm.verifikasi'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('businesses', ['id' => $business->id]);
        $this->assertDatabaseHas('businesses', [
            'id' => $business->id,
            'operational_status' => 'active',
        ]);

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        Storage::disk('public')->assertExists('products/keripik.jpg');

        $this->assertDatabaseHas('assessments', ['id' => $assessment->id]);
        $this->assertDatabaseHas('assessment_answers', ['id' => $answer->id]);
        $this->assertDatabaseHas('assessment_category_scores', ['id' => $score->id]);
        $this->assertDatabaseHas('program_recommendations', ['id' => $recommendation->id]);
        $this->assertDatabaseHas('follow_ups', ['id' => $followUp->id]);
        $this->assertDatabaseHas('coaching_sessions', ['id' => $coaching->id]);

        $this->actingAs($officer)
            ->get(route('petugas.umkm.verifikasi'))
            ->assertOk()
            ->assertDontSee('Keripik Sejahtera');

        $this->actingAs($officer)
            ->get(route('petugas.umkm.detail', $business->id))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('umkm.dashboard'))
            ->assertRedirect(route('umkm.profil'));

        $this->actingAs($owner)
            ->get(route('umkm.produk'))
            ->assertRedirect(route('umkm.profil'));

        $this->actingAs($owner)
            ->postJson(route('umkm.profil.save'), [
                'business_type_id' => $type->id,
                'business_name' => 'Keripik Baru',
                'owner_name' => $owner->name,
                'phone' => '081234567890',
                'email' => 'baru@desa.test',
                'address' => 'Jl. Melati No. 5',
                'hamlet' => 'Rejoso',
                'established_year' => 2023,
                'employee_count' => 3,
            ])
            ->assertOk()
            ->assertJsonPath('business_name', 'Keripik Baru');
    }

    public function test_owner_and_village_head_cannot_delete_business(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_BUSINESS_OWNER]);
        $villageHead = User::factory()->create(['role' => User::ROLE_VILLAGE_HEAD]);
        $business = Business::factory()->verified()->create([
            'user_id' => $owner->id,
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->delete(route('petugas.umkm.destroy', $business->id))
            ->assertForbidden();

        $this->actingAs($villageHead)
            ->delete(route('petugas.umkm.destroy', $business->id))
            ->assertForbidden();

        $this->actingAs($villageHead)
            ->get(route('petugas.umkm.detail', $business->id))
            ->assertOk()
            ->assertDontSee('Hapus UMKM');

        $this->assertNotSoftDeleted('businesses', ['id' => $business->id]);
    }
}
