<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    /**
     * GET /api/companies  (SuperAdmin only)
     */
    public function index(Request $request)
    {
        $this->authorizeRole($request->user(), ['superadmin']);

        $companies = Company::withCount(['users', 'shortUrls'])->get();

        return response()->json($companies);
    }

    /**
     * POST /api/companies  (SuperAdmin only)
     */
    public function store(Request $request)
    {
        $this->authorizeRole($request->user(), ['superadmin']);

        $request->validate([
            'name' => 'required|string|max:255|unique:companies,name',
        ]);

        $company = Company::create(['name' => $request->name]);

        return response()->json([
            'message' => 'Company created successfully.',
            'company' => $company,
        ], 201);
    }

    /**
     * GET /api/companies/{id}
     */
    public function show(Request $request, Company $company)
    {
        $user = $request->user();
        $this->authorizeRole($user, ['superadmin', 'admin', 'manager']);

        // Admin/Manager can only see their own company
        if (!$user->isSuperAdmin() && $user->company_id !== $company->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $company->load(['users', 'shortUrls']);

        return response()->json($company);
    }

    /**
     * DELETE /api/companies/{id}  (SuperAdmin only)
     */
    public function destroy(Request $request, Company $company)
    {
        $this->authorizeRole($request->user(), ['superadmin']);

        $company->delete();

        return response()->json(['message' => 'Company deleted successfully.']);
    }

    private function authorizeRole($user, array $roles)
    {
        if (!in_array($user->role, $roles)) {
            abort(403, 'Forbidden.');
        }
    }
}
