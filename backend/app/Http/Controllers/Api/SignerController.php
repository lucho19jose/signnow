<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentSigner;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class SignerController extends Controller
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * List all signers
     */
    public function index(Request $request)
    {
        $query = DocumentSigner::query();

        if ($request->has('document_id')) {
            $document = Document::findOrFail($request->document_id);

            if ($document->user_id !== Auth::id()) {
                return $this->forbiddenResponse('You do not have access to this document');
            }

            $query->where('document_id', $request->document_id);
        }

        $signers = $query->with('document')->orderBy('order_index')->get();

        return $this->successResponse($signers);
    }

    /**
     * Add a signer to a document
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'document_id' => ['required', 'exists:documents,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company' => ['nullable', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'role' => ['required', 'in:signer,approver,cc,observer'],
            'order_index' => ['nullable', 'integer', 'min:1'],
            'signing_order' => ['required', 'in:sequential,parallel'],
            'personal_message' => ['nullable', 'string'],
            'require_authentication' => ['nullable', 'boolean'],
            'can_delegate' => ['nullable', 'boolean'],
            'can_reject' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $document = Document::findOrFail($request->document_id);

        if ($document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this document');
        }

        if ($document->status !== 'draft') {
            return $this->errorResponse(
                'Can only add signers to draft documents',
                'INVALID_STATUS',
                400
            );
        }

        // Auto-increment order if not provided
        if (!$request->has('order_index')) {
            $maxOrder = $document->signers()->max('order_index') ?? 0;
            $request->merge(['order_index' => $maxOrder + 1]);
        }

        $signer = $document->signers()->create($request->all());

        return $this->successResponse($signer, 'Signer added successfully', 201);
    }

    /**
     * Get a specific signer
     */
    public function show($id)
    {
        $signer = DocumentSigner::with('document')->findOrFail($id);

        if ($signer->document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this signer');
        }

        return $this->successResponse($signer);
    }

    /**
     * Update a signer
     */
    public function update(Request $request, $id)
    {
        $signer = DocumentSigner::findOrFail($id);

        if ($signer->document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this signer');
        }

        if ($signer->document->status !== 'draft') {
            return $this->errorResponse(
                'Can only update signers on draft documents',
                'INVALID_STATUS',
                400
            );
        }

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'company' => ['nullable', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'role' => ['sometimes', 'in:signer,approver,cc,observer'],
            'order_index' => ['sometimes', 'integer', 'min:1'],
            'signing_order' => ['sometimes', 'in:sequential,parallel'],
            'personal_message' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $signer->update($request->all());

        return $this->successResponse($signer->fresh(), 'Signer updated successfully');
    }

    /**
     * Delete a signer
     */
    public function destroy($id)
    {
        $signer = DocumentSigner::findOrFail($id);

        if ($signer->document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this signer');
        }

        if ($signer->document->status !== 'draft') {
            return $this->errorResponse(
                'Can only delete signers from draft documents',
                'INVALID_STATUS',
                400
            );
        }

        $signer->delete();

        return $this->successResponse(null, 'Signer removed successfully');
    }

    /**
     * Send reminder to a specific signer
     */
    public function remind($id)
    {
        $signer = DocumentSigner::with('document')->findOrFail($id);

        if ($signer->document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this signer');
        }

        if ($signer->hasSigned()) {
            return $this->errorResponse(
                'Signer has already signed the document',
                'ALREADY_SIGNED',
                400
            );
        }

        try {
            $this->notificationService->sendSigningReminder($signer);

            return $this->successResponse(null, 'Reminder sent successfully');

        } catch (\Exception $e) {
            return $this->errorResponse(
                'Failed to send reminder',
                'REMIND_FAILED',
                500
            );
        }
    }

    /**
     * Get signer status
     */
    public function status($id)
    {
        $signer = DocumentSigner::with('fieldValues')->findOrFail($id);

        if ($signer->document->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this signer');
        }

        return $this->successResponse([
            'signer' => $signer,
            'can_sign' => $signer->canSign(),
            'has_signed' => $signer->hasSigned(),
            'field_values' => $signer->fieldValues,
        ]);
    }
}
