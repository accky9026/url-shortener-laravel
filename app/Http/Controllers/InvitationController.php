<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class InvitationController extends Controller
{
    /**
     * POST /api/invitations
     *
     * Rules:
     * - SuperAdmin CAN invite Admin to a company (but NOT to a "new" company without specifying one)
     *   Actually per spec: "SuperAdmin can't invite an Admin in a new company"
     *   Interpretation: SuperAdmin can invite roles other than admin, or invite admin only to existing company.
     *   We enforce: SuperAdmin cannot invite role=admin.
     * - Admin CAN invite Sales/Manager/Member to their own company.
     *   Admin CANNOT invite another Admin or Member.
     *   Wait — spec says: "An Admin can't invite another Admin or Member in their own company"
     *   So Admin can invite: Sales, Manager
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $this->ensureCanInvite($user);

        $request->validate([
            'email'      => 'required|email',
            'role'       => 'required|in:admin,member,sales,manager',
            'company_id' => 'sometimes|exists:companies,id',
        ]);

        $role      = $request->role;
        $companyId = $request->company_id;

        // SuperAdmin cannot invite role=admin (per spec: can't invite Admin in new company)
        if ($user->isSuperAdmin()) {
            if ($role === 'admin') {
                return response()->json([
                    'message' => 'SuperAdmin cannot send an Admin invitation.',
                ], 403);
            }
            // SuperAdmin must specify a company
            if (!$companyId) {
                return response()->json([
                    'message' => 'company_id is required for SuperAdmin invitations.',
                ], 422);
            }
        }

        // Admin rules
        if ($user->isAdmin()) {
            if (in_array($role, ['admin', 'member'])) {
                return response()->json([
                    'message' => 'Admin cannot invite another Admin or Member.',
                ], 403);
            }
            // Admin can only invite to their own company
            $companyId = $user->company_id;
        }

        // Manager/Sales can invite member to their own company
        if (in_array($user->role, ['manager', 'sales'])) {
            if ($role !== 'member') {
                return response()->json([
                    'message' => 'You can only invite Members.',
                ], 403);
            }
            $companyId = $user->company_id;
        }

        // Check if user already exists
        if (User::where('email', $request->email)->exists()) {
            return response()->json(['message' => 'User with this email already exists.'], 422);
        }

        // Check if pending invitation already exists
        $existing = Invitation::where('email', $request->email)
            ->where('company_id', $companyId)
            ->where('status', 'pending')
            ->first();

        if ($existing && !$existing->isExpired()) {
            return response()->json(['message' => 'A pending invitation already exists for this email.'], 422);
        }

        $invitation = Invitation::create([
            'company_id' => $companyId,
            'invited_by' => $user->id,
            'email'      => $request->email,
            'role'       => $role,
        ]);

        return response()->json([
            'message'    => 'Invitation sent successfully.',
            'invitation' => [
                'id'         => $invitation->id,
                'email'      => $invitation->email,
                'role'       => $invitation->role,
                'company_id' => $invitation->company_id,
                'token'      => $invitation->token,
                'expires_at' => $invitation->expires_at,
                'accept_url' => url('/api/invitations/accept/' . $invitation->token),
            ],
        ], 201);
    }

    /**
     * GET /api/invitations  — list invitations
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            $invitations = Invitation::with(['company', 'invitedBy'])->get();
        } else {
            $invitations = Invitation::with(['company', 'invitedBy'])
                ->where('company_id', $user->company_id)
                ->get();
        }

        return response()->json($invitations);
    }

    /**
     * POST /api/invitations/accept/{token}  — accept invitation (no auth required)
     */
    public function accept(Request $request, string $token)
    {
        $invitation = Invitation::where('token', $token)->first();

        if (!$invitation) {
            return response()->json(['message' => 'Invalid invitation token.'], 404);
        }

        if (!$invitation->isPending()) {
            return response()->json(['message' => 'This invitation has already been used or has expired.'], 422);
        }

        $request->validate([
            'name'     => 'required|string|max:255',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name'       => $request->name,
            'email'      => $invitation->email,
            'password'   => Hash::make($request->password),
            'role'       => $invitation->role,
            'company_id' => $invitation->company_id,
        ]);

        $invitation->update(['status' => 'accepted']);

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Invitation accepted. Account created.',
            'token'   => $token,
            'user'    => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
            ],
        ], 201);
    }

    /**
     * DELETE /api/invitations/{id}
     */
    public function destroy(Request $request, Invitation $invitation)
    {
        $user = $request->user();

        if (!$user->isSuperAdmin() && $invitation->company_id !== $user->company_id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $invitation->delete();

        return response()->json(['message' => 'Invitation cancelled.']);
    }

    private function ensureCanInvite(User $user): void
    {
        $allowed = ['superadmin', 'admin', 'manager', 'sales'];
        if (!in_array($user->role, $allowed)) {
            abort(403, 'You do not have permission to send invitations.');
        }
    }
}
