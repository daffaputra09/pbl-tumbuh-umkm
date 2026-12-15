<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OfficerBusinessRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_officer_saves_a_business_and_creates_an_owner_account(): void
    {
        $officer = User::factory()->create(['role' => User::ROLE_OFFICER]);
        $type = BusinessType::factory()->create();

        $response = $this->actingAs($officer)
            ->postJson(route('petugas.umkm.pendataan-umkm.save'), $this->payload($type->id))
            ->assertCreated()
            ->assertJsonPath('business_name', 'Warung Dengan Akun');

        $owner = User::where('email', 'rini@desa.test')->first();

        $this->assertNotNull($owner);
        $this->assertSame(User::ROLE_BUSINESS_OWNER, $owner->role);
        $this->assertSame('Bu Rini', $owner->name);
        $this->assertTrue($owner->is_active);
        $this->assertTrue(Hash::check('password123', $owner->password));
        $response->assertJsonPath('user_id', $owner->id);

        $this->assertDatabaseHas('businesses', [
            'business_name' => 'Warung Dengan Akun',
            'user_id' => $owner->id,
            'created_by' => $officer->id,
            'owner_name' => 'Bu Rini',
        ]);
    }

    public function test_officer_cannot_save_business_without_valid_password_or_with_duplicate_email(): void
    {
        $officer = User::factory()->create(['role' => User::ROLE_OFFICER]);
        $type = BusinessType::factory()->create();
        User::factory()->create(['email' => 'terpakai@desa.test']);

        $this->actingAs($officer)
            ->postJson(route('petugas.umkm.pendataan-umkm.save'), $this->payload($type->id, ['password' => '123']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->actingAs($officer)
            ->postJson(route('petugas.umkm.pendataan-umkm.save'), $this->payload($type->id, ['email' => 'terpakai@desa.test']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertSame(0, Business::query()->count());
    }

    public function test_business_owner_cannot_register_a_business_for_someone_else(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_BUSINESS_OWNER]);
        $type = BusinessType::factory()->create();

        $this->actingAs($owner)
            ->postJson(route('petugas.umkm.pendataan-umkm.save'), $this->payload($type->id))
            ->assertForbidden();

        $this->assertSame(0, Business::query()->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(int $typeId, array $overrides = []): array
    {
        return [
            'business_type_id' => $typeId,
            'business_name' => 'Warung Dengan Akun',
            'owner_name' => 'Bu Rini',
            'phone' => '081234567890',
            'email' => 'rini@desa.test',
            'password' => 'password123',
            'address' => 'Jl. Melati No. 2',
            'hamlet' => 'Krajan',
            'established_year' => 2019,
            'employee_count' => 2,
            ...$overrides,
        ];
    }
}
