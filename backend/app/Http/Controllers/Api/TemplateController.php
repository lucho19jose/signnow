<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Template;
use App\Services\TemplateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class TemplateController extends Controller
{
    protected $templateService;

    public function __construct(TemplateService $templateService)
    {
        $this->templateService = $templateService;
    }

    /**
     * List all templates
     */
    public function index(Request $request)
    {
        $query = Template::forUser(Auth::id())
            ->active()
            ->orderBy('usage_count', 'desc')
            ->orderBy('created_at', 'desc');

        // Filter by category
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%");
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $templates = $query->paginate($perPage);

        return $this->successResponse($templates);
    }

    /**
     * Create a new template
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['nullable', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:pdf', 'max:52428800'],
            'is_public' => ['nullable', 'boolean'],
            'settings' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        try {
            $template = $this->templateService->createTemplate(
                $request->file('file'),
                $request->all(),
                Auth::user()
            );

            return $this->successResponse(
                $template,
                'Template created successfully',
                201
            );

        } catch (\Exception $e) {
            return $this->errorResponse(
                'Failed to create template: ' . $e->getMessage(),
                'CREATE_FAILED',
                500
            );
        }
    }

    /**
     * Get a specific template
     */
    public function show($id)
    {
        $template = Template::with('fields')->findOrFail($id);

        if (!$template->is_public && $template->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this template');
        }

        return $this->successResponse($template);
    }

    /**
     * Update a template
     */
    public function update(Request $request, $id)
    {
        $template = Template::findOrFail($id);

        if ($template->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this template');
        }

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['nullable', 'string', 'max:255'],
            'is_public' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'settings' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $template->update($request->all());

        return $this->successResponse(
            $template->fresh(),
            'Template updated successfully'
        );
    }

    /**
     * Delete a template
     */
    public function destroy($id)
    {
        $template = Template::findOrFail($id);

        if ($template->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this template');
        }

        $template->delete();

        return $this->successResponse(null, 'Template deleted successfully');
    }

    /**
     * Use a template to create a document
     */
    public function use(Request $request, $id)
    {
        $template = Template::findOrFail($id);

        if (!$template->is_public && $template->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this template');
        }

        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        try {
            $document = $template->createDocumentFromTemplate(
                Auth::id(),
                $request->title
            );

            return $this->successResponse(
                $document->load('signers'),
                'Document created from template',
                201
            );

        } catch (\Exception $e) {
            return $this->errorResponse(
                'Failed to create document from template',
                'CREATE_FAILED',
                500
            );
        }
    }

    /**
     * Duplicate a template
     */
    public function duplicate($id)
    {
        $template = Template::findOrFail($id);

        if (!$template->is_public && $template->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this template');
        }

        try {
            $newTemplate = $this->templateService->duplicateTemplate($template, Auth::user());

            return $this->successResponse(
                $newTemplate,
                'Template duplicated successfully',
                201
            );

        } catch (\Exception $e) {
            return $this->errorResponse(
                'Failed to duplicate template',
                'DUPLICATE_FAILED',
                500
            );
        }
    }
}
