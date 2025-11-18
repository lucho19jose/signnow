<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Template;
use App\Models\Document;
use App\Services\TemplateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TemplateController extends Controller
{
    protected TemplateService $templateService;

    public function __construct(TemplateService $templateService)
    {
        $this->templateService = $templateService;
    }

    /**
     * Display a listing of templates
     */
    public function index(Request $request)
    {
        $query = Template::query();

        // Show user's templates or public templates
        if ($request->get('scope') === 'public') {
            $query->where('is_public', true);
        } else {
            $query->where(function($q) {
                $q->where('created_by', auth()->id())
                  ->orWhere('is_public', true);
            });
        }

        // Filter by category
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        // Search
        if ($request->has('search')) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        $query->where('is_active', true);

        $templates = $query->latest()->paginate($request->get('per_page', 15));

        return response()->json($templates);
    }

    /**
     * Store a newly created template
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:100',
            'file' => 'required|file|mimes:pdf|max:10240',
            'is_public' => 'nullable|boolean',
            'fields_config' => 'nullable|array',
        ]);

        try {
            $template = $this->templateService->createTemplate(
                $request->file('file'),
                $validated,
                auth()->id()
            );

            return response()->json([
                'message' => 'Template created successfully',
                'template' => $template
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create template',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified template
     */
    public function show(Template $template)
    {
        if (!$template->is_public && $template->created_by !== auth()->id()) {
            return response()->json([
                'message' => 'Template not found'
            ], 404);
        }

        return response()->json($template);
    }

    /**
     * Update the specified template
     */
    public function update(Request $request, Template $template)
    {
        if ($template->created_by !== auth()->id()) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:100',
            'is_public' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'fields_config' => 'nullable|array',
        ]);

        $template->update($validated);

        return response()->json([
            'message' => 'Template updated successfully',
            'template' => $template
        ]);
    }

    /**
     * Remove the specified template
     */
    public function destroy(Template $template)
    {
        if ($template->created_by !== auth()->id()) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $template->delete();

        return response()->json([
            'message' => 'Template deleted successfully'
        ]);
    }

    /**
     * Create a document from template
     */
    public function createFromTemplate(Request $request, Template $template)
    {
        if (!$template->is_public && $template->created_by !== auth()->id()) {
            return response()->json([
                'message' => 'Template not found'
            ], 404);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        try {
            $document = $this->templateService->createDocumentFromTemplate(
                $template,
                $validated,
                auth()->id()
            );

            return response()->json([
                'message' => 'Document created from template successfully',
                'document' => $document
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create document from template',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
