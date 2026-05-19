<?php

namespace App\Http\Controllers;

use App\Models\ShortUrl;
use Illuminate\Http\Request;

class ShortUrlController extends Controller
{
    /**
     * GET /api/short-urls
     *
     * Visibility rules:
     * - SuperAdmin: CANNOT see any short URLs (returns 403)
     * - Admin: Can only see short URLs NOT created in their own company
     * - Member: Can only see short URLs NOT created by themselves
     * - Sales/Manager: Can see their company's short URLs
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // SuperAdmin cannot see list of short URLs
        if ($user->isSuperAdmin()) {
            return response()->json([
                'message' => 'SuperAdmin cannot view the list of short URLs.',
            ], 403);
        }

        if ($user->isAdmin()) {
            // Admin sees short URLs NOT from their own company
            $shortUrls = ShortUrl::with(['creator', 'company'])
                ->where('company_id', '!=', $user->company_id)
                ->get();
        } elseif ($user->isMember()) {
            // Member sees short URLs NOT created by themselves
            $shortUrls = ShortUrl::with(['creator', 'company'])
                ->where('company_id', $user->company_id)
                ->where('created_by', '!=', $user->id)
                ->get();
        } else {
            // Sales / Manager: see their company's URLs
            $shortUrls = ShortUrl::with(['creator', 'company'])
                ->where('company_id', $user->company_id)
                ->get();
        }

        return response()->json($shortUrls->map(function ($url) {
            return [
                'id'           => $url->id,
                'title'        => $url->title,
                'original_url' => $url->original_url,
                'short_code'   => $url->short_code,
                'short_url'    => $url->short_url,
                'clicks'       => $url->clicks,
                'company'      => $url->company?->name,
                'created_by'   => $url->creator?->name,
                'created_at'   => $url->created_at,
            ];
        }));
    }

    /**
     * POST /api/short-urls
     *
     * Only Sales and Manager can create short URLs.
     * Admin, Member, SuperAdmin CANNOT create.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        // Only Sales and Manager can create short URLs
        if (!$user->canCreateShortUrls()) {
            return response()->json([
                'message' => 'You do not have permission to create short URLs.',
            ], 403);
        }

        $request->validate([
            'original_url' => 'required|url|max:2048',
            'title'        => 'nullable|string|max:255',
            'short_code'   => 'nullable|string|max:10|unique:short_urls,short_code|alpha_num',
        ]);

        $shortUrl = ShortUrl::create([
            'company_id'   => $user->company_id,
            'created_by'   => $user->id,
            'original_url' => $request->original_url,
            'title'        => $request->title,
            'short_code'   => $request->short_code ?? null,
        ]);

        return response()->json([
            'message'   => 'Short URL created successfully.',
            'short_url' => [
                'id'           => $shortUrl->id,
                'title'        => $shortUrl->title,
                'original_url' => $shortUrl->original_url,
                'short_code'   => $shortUrl->short_code,
                'short_url'    => $shortUrl->short_url,
                'clicks'       => $shortUrl->clicks,
                'created_at'   => $shortUrl->created_at,
            ],
        ], 201);
    }

    /**
     * GET /api/short-urls/{id}
     */
    public function show(Request $request, ShortUrl $shortUrl)
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            return response()->json(['message' => 'SuperAdmin cannot view short URLs.'], 403);
        }

        // Admin can only see URLs not from their company
        if ($user->isAdmin() && $shortUrl->company_id === $user->company_id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        // Member can only see URLs not created by themselves
        if ($user->isMember() && $shortUrl->created_by === $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json([
            'id'           => $shortUrl->id,
            'title'        => $shortUrl->title,
            'original_url' => $shortUrl->original_url,
            'short_code'   => $shortUrl->short_code,
            'short_url'    => $shortUrl->short_url,
            'clicks'       => $shortUrl->clicks,
            'company'      => $shortUrl->company?->name,
            'created_by'   => $shortUrl->creator?->name,
            'created_at'   => $shortUrl->created_at,
        ]);
    }

    /**
     * PUT /api/short-urls/{id}
     */
    public function update(Request $request, ShortUrl $shortUrl)
    {
        $user = $request->user();

        if (!$user->canCreateShortUrls()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        // Only the creator can update
        if ($shortUrl->created_by !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $request->validate([
            'original_url' => 'sometimes|url|max:2048',
            'title'        => 'sometimes|nullable|string|max:255',
        ]);

        $shortUrl->update($request->only(['original_url', 'title']));

        return response()->json([
            'message'   => 'Short URL updated successfully.',
            'short_url' => $shortUrl,
        ]);
    }

    /**
     * DELETE /api/short-urls/{id}
     */
    public function destroy(Request $request, ShortUrl $shortUrl)
    {
        $user = $request->user();

        if (!$user->canCreateShortUrls()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($shortUrl->created_by !== $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $shortUrl->delete();

        return response()->json(['message' => 'Short URL deleted.']);
    }

    /**
     * GET /s/{code}  — Resolve short URL (authenticated users only)
     *
     * Short URLs are NOT publicly resolvable per spec.
     */
    public function resolve(Request $request, string $code)
    {
        $shortUrl = ShortUrl::where('short_code', $code)->first();

        if (!$shortUrl) {
            return response()->json(['message' => 'Short URL not found.'], 404);
        }

        // Increment click count
        $shortUrl->increment('clicks');

        return response()->json([
            'original_url' => $shortUrl->original_url,
            'redirect'     => true,
        ]);
    }
}
