<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\ShortUrl;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShortUrlTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, ?Company $company = null): User
    {
        return User::factory()->create([
            'role'       => $role,
            'company_id' => $company?->id,
        ]);
    }

    private function createCompany(string $name = 'Test Company'): Company
    {
        return Company::factory()->create(['name' => $name]);
    }

    private function actingAsWithToken(User $user)
    {
        $token = $user->createToken('test')->plainTextToken;
        return $this->withHeaders(['Authorization' => 'Bearer ' . $token]);
    }

    /** @test */
    public function admin_cannot_create_short_urls()
    {
        $company = $this->createCompany();
        $admin   = $this->createUser('admin', $company);

        $response = $this->actingAsWithToken($admin)
            ->postJson('/api/short-urls', [
                'original_url' => 'https://example.com',
                'title'        => 'Example',
            ]);

        $response->assertStatus(403);
        $response->assertJson(['message' => 'You do not have permission to create short URLs.']);
    }

    /** @test */
    public function member_cannot_create_short_urls()
    {
        $company = $this->createCompany();
        $member  = $this->createUser('member', $company);

        $response = $this->actingAsWithToken($member)
            ->postJson('/api/short-urls', [
                'original_url' => 'https://example.com',
            ]);

        $response->assertStatus(403);
        $response->assertJson(['message' => 'You do not have permission to create short URLs.']);
    }

    /** @test */
    public function superadmin_cannot_create_short_urls()
    {
        $superadmin = $this->createUser('superadmin');

        $response = $this->actingAsWithToken($superadmin)
            ->postJson('/api/short-urls', [
                'original_url' => 'https://example.com',
            ]);

        $response->assertStatus(403);
        $response->assertJson(['message' => 'You do not have permission to create short URLs.']);
    }

    /** @test */
    public function sales_can_create_short_urls()
    {
        $company = $this->createCompany();
        $sales   = $this->createUser('sales', $company);

        $response = $this->actingAsWithToken($sales)
            ->postJson('/api/short-urls', [
                'original_url' => 'https://example.com',
                'title'        => 'Example',
            ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['message', 'short_url' => ['id', 'short_code', 'short_url']]);
    }

    /** @test */
    public function manager_can_create_short_urls()
    {
        $company = $this->createCompany();
        $manager = $this->createUser('manager', $company);

        $response = $this->actingAsWithToken($manager)
            ->postJson('/api/short-urls', [
                'original_url' => 'https://example.com',
            ]);

        $response->assertStatus(201);
    }

    /** @test */
    public function admin_can_only_see_short_urls_not_from_their_company()
    {
        $companyA = $this->createCompany('Company A');
        $companyB = $this->createCompany('Company B');

        $admin   = $this->createUser('admin', $companyA);
        $salesA  = $this->createUser('sales', $companyA);
        $salesB  = $this->createUser('sales', $companyB);

        // URL in Company A (admin's own company) - should NOT be visible
        ShortUrl::factory()->create([
            'company_id' => $companyA->id,
            'created_by' => $salesA->id,
        ]);

        // URL in Company B (other company) - SHOULD be visible
        $urlB = ShortUrl::factory()->create([
            'company_id' => $companyB->id,
            'created_by' => $salesB->id,
        ]);

        $response = $this->actingAsWithToken($admin)
            ->getJson('/api/short-urls');

        $response->assertStatus(200);

        $ids = collect($response->json())->pluck('id')->toArray();

        // Should see Company B's URL
        $this->assertContains($urlB->id, $ids);

        // Should NOT see Company A's URL
        $companyAUrlIds = ShortUrl::where('company_id', $companyA->id)->pluck('id')->toArray();
        foreach ($companyAUrlIds as $id) {
            $this->assertNotContains($id, $ids);
        }
    }

    /** @test */
    public function member_can_only_see_short_urls_not_created_by_themselves()
    {
        $company = $this->createCompany();
        $member  = $this->createUser('member', $company);
        $sales   = $this->createUser('sales', $company);

        // URL created by the member themselves - should NOT be visible
        $ownUrl = ShortUrl::factory()->create([
            'company_id' => $company->id,
            'created_by' => $member->id,
        ]);

        // URL created by another user - SHOULD be visible
        $otherUrl = ShortUrl::factory()->create([
            'company_id' => $company->id,
            'created_by' => $sales->id,
        ]);

        $response = $this->actingAsWithToken($member)
            ->getJson('/api/short-urls');

        $response->assertStatus(200);

        $ids = collect($response->json())->pluck('id')->toArray();

        $this->assertContains($otherUrl->id, $ids);
        $this->assertNotContains($ownUrl->id, $ids);
    }

    /** @test */
    public function superadmin_cannot_see_list_of_short_urls()
    {
        $superadmin = $this->createUser('superadmin');

        $response = $this->actingAsWithToken($superadmin)
            ->getJson('/api/short-urls');

        $response->assertStatus(403);
    }

    /** @test */
    public function short_urls_are_not_publicly_resolvable()
    {
        $company  = $this->createCompany();
        $sales    = $this->createUser('sales', $company);
        $shortUrl = ShortUrl::factory()->create([
            'company_id'   => $company->id,
            'created_by'   => $sales->id,
            'short_code'   => 'abc123',
            'original_url' => 'https://example.com',
        ]);

        // Without authentication, the resolve endpoint should return 401
        $response = $this->getJson('/api/resolve/abc123');
        $response->assertStatus(401);
    }

    /** @test */
    public function authenticated_user_can_resolve_short_url()
    {
        $company  = $this->createCompany();
        $sales    = $this->createUser('sales', $company);
        $shortUrl = ShortUrl::factory()->create([
            'company_id'   => $company->id,
            'created_by'   => $sales->id,
            'short_code'   => 'xyz789',
            'original_url' => 'https://example.com',
        ]);

        $member = $this->createUser('member', $company);

        $response = $this->actingAsWithToken($member)
            ->getJson('/api/resolve/xyz789');

        $response->assertStatus(200);
        $response->assertJson(['original_url' => 'https://example.com']);
    }
}
