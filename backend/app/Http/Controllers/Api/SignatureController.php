<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DocumentSigner;
use App\Models\Signature;
use App\Services\SignatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class SignatureController extends Controller
{
    protected $signatureService;

    public function __construct(SignatureService $signatureService)
    {
        $this->signatureService = $signatureService;
    }

    /**
     * List user's signatures
     */
    public function index()
    {
        $signatures = Signature::forUser(Auth::id())
            ->orderBy('is_default', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->successResponse($signatures);
    }

    /**
     * Create a new signature
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'signature_type' => ['required', 'in:typed,drawn,image'],
            'signature_data' => ['required_if:signature_type,typed,drawn', 'string'],
            'signature_image' => ['required_if:signature_type,image', 'image', 'max:2048'],
            'initials_data' => ['nullable', 'string'],
            'font_family' => ['nullable', 'string'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        try {
            $signature = $this->signatureService->createSignature(
                Auth::user(),
                $request->all()
            );

            return $this->successResponse($signature, 'Signature created successfully', 201);

        } catch (\Exception $e) {
            return $this->errorResponse(
                'Failed to create signature: ' . $e->getMessage(),
                'CREATE_FAILED',
                500
            );
        }
    }

    /**
     * Get a specific signature
     */
    public function show($id)
    {
        $signature = Signature::findOrFail($id);

        if ($signature->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this signature');
        }

        return $this->successResponse($signature);
    }

    /**
     * Update a signature
     */
    public function update(Request $request, $id)
    {
        $signature = Signature::findOrFail($id);

        if ($signature->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this signature');
        }

        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $signature->update($request->all());

        return $this->successResponse($signature->fresh(), 'Signature updated successfully');
    }

    /**
     * Delete a signature
     */
    public function destroy($id)
    {
        $signature = Signature::findOrFail($id);

        if ($signature->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this signature');
        }

        $signature->delete();

        return $this->successResponse(null, 'Signature deleted successfully');
    }

    /**
     * Set signature as default
     */
    public function setDefault($id)
    {
        $signature = Signature::findOrFail($id);

        if ($signature->user_id !== Auth::id()) {
            return $this->forbiddenResponse('You do not have access to this signature');
        }

        $signature->update(['is_default' => true]);

        return $this->successResponse($signature->fresh(), 'Default signature set');
    }

    /**
     * Show signing page (public)
     */
    public function showSigningPage($token)
    {
        $signer = DocumentSigner::where('access_token', $token)
            ->with(['document.fields', 'document.user'])
            ->firstOrFail();

        if (!$signer->canSign()) {
            return $this->errorResponse(
                'This document is not available for signing',
                'SIGNING_NOT_AVAILABLE',
                403
            );
        }

        // Mark as viewed
        $signer->markAsViewed(request()->ip(), request()->userAgent());

        return $this->successResponse([
            'document' => $signer->document,
            'signer' => $signer,
            'fields' => $signer->document->fields()->forSigner($signer->id)->get(),
        ]);
    }

    /**
     * Sign document (public)
     */
    public function sign(Request $request, $token)
    {
        $signer = DocumentSigner::where('access_token', $token)
            ->with('document.fields')
            ->firstOrFail();

        if (!$signer->canSign()) {
            return $this->errorResponse(
                'This document is not available for signing',
                'SIGNING_NOT_AVAILABLE',
                403
            );
        }

        $validator = Validator::make($request->all(), [
            'signature_data' => ['required', 'string'],
            'signature_type' => ['required', 'in:typed,drawn,image'],
            'fields' => ['nullable', 'array'],
            'fields.*.field_id' => ['required', 'exists:document_fields,id'],
            'fields.*.value' => ['required'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        try {
            $this->signatureService->signDocument(
                $signer,
                $request->all(),
                $request->ip(),
                $request->userAgent()
            );

            return $this->successResponse(
                $signer->fresh(),
                'Document signed successfully'
            );

        } catch (\Exception $e) {
            return $this->errorResponse(
                'Failed to sign document: ' . $e->getMessage(),
                'SIGNING_FAILED',
                500
            );
        }
    }
}
