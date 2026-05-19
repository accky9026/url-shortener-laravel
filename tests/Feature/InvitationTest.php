<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, ?Company $company = null): User
    {
        return User::factory()->create([
            'role'       => $role,
            'company_id' => $company?->id,
        ]);
    }

    private function actingAsWithToken(User $user)
    {
        $token = $user->createToken('test')->plainTextToken;
        return $this->withHeaders(['Authorization' => 'Bearer ' . $token]);
    }

    /** @test */
    public function superadmin_cannot_invite_admin()
    {
        $superadmin = $this->createUser('superadmin');
        $company    = Company::factory()->create();

        $response = $this->actingAsWithToken($superadmin)
            ->postJson('/api/invitations', [
                'email'      => 'newadmin@test.com',
                'role'       => 'admin',
                'company_id' => $company->id,
            ]);

        $response->assertStatus(403);
        $response->assertJson(['message' => 'SuperAdmin cannot send an Admin invitation.']);
    }

    /** @test */
    public function admin_cannot_invite_another_admin()
    {
        $company = Company::factory()->create();
        $admin   = $this->createUser('admin', $company);

        $response = $this->actingAsWithToken($admin)
            ->postJson('/api/invitations', [
                'email' => 'newadmin@test.com',
                'role'  => 'admin',
            ]);

        $response->assertStatus(403);
        $response->assertJson(['message' => 'Admin cannot invite another Admin or Member.']);
    }

    /** @test */
    public function admin_cannot_invite_member()
    {
        $company = Company::factory()->create();
        $admin   = $this->createUser('admin', $company);

        $response = $this->actingAsWithToken($admin)
            ->postJson('/api/invitations', [
                'email' => 'newmember@test.com',
                'role'  => 'member',
            ]);

        $response->assertStatus(403);
        $response->assertJson(['message' => 'Admin cannot invite another Admin or Member.']);
    }

    /** @test */
    public function admin_can_invite_sales_to_own_company()
    {
        $company = Company::factory()->create();
        $admin   = $this->createUser('admin', $company);

        $response = $this->actingAsWithToken($admin)
            ->postJson('/api/invitations', [
                'email' => 'newsales@test.com',
                'role'  => 'sales',
            ]);

        $response->assertStatus(201);
        $response->assertJson(['message' => 'Invitation sent successfully.']);
    }

    /** @test */
    public function member_cannot_send_invitations()
    {
        $company = Company::factory()->create();
        $member  = $this->createUser('member', $company);

        $response = $this->actingAsWithToken($member)
            ->postJson('/api/invitations', [
                'email' => 'someone@test.com',
                'role'  => 'sales',
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function invitation_can_be_accepted()
    {
        $company    = Company::factory()->create();
        $admin      = $this->createUser('admin', $company);
        $invitation = Invitation::factory()->create([
            'company_id' => $company->id,
            'invited_by' => $admin->id,
            'email'      => 'invitee@test.com',
            'role'       => 'sales',
            'status'     => 'pending',
            'expires_at' => now()->addDays(7),
        ]);

        $response = $this->postJson('/api/invitations/accept/' . $invitation->token, [
            'name'                  => 'New Sales User',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['token', 'user']);
        $this->assertDatabaseHas('users', ['email' => 'invitee@test.com', 'role' => 'sales']);
    }
}
