<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\DocumentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Jobs\ProcessOcrDocument;
use App\Models\OcrDocument;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Attributes\Controllers\Middleware;

/**
 * The {document} binding is scoped to the authenticated user in routes/api.php,
 * so another user's document is a 404.
 */
#[Middleware('auth:sanctum')]
#[Middleware('abilities:ocr')]
#[Middleware('throttle:ocr', only: ['store'])]
class DocumentController extends Controller
{
    /**
     * The user's documents, newest first.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $documents = OcrDocument::query()
            ->whereBelongsTo($user)
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);

        return DocumentResource::collection($documents);
    }

    /**
     * Store an upload and queue it for OCR.
     */
    public function store(StoreDocumentRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('file');

        $document = new OcrDocument;
        $document->id = $document->newUniqueId();

        $document->fill([
            'user_id' => $user->id,
            'status' => DocumentStatus::Queued,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime' => (string) $file->getMimeType(),
            'size_bytes' => (int) $file->getSize(),
            'path' => $file->storeAs('ocr', $document->id.'.'.$file->extension(), OcrDocument::DISK),
            'mode' => $request->mode(),
            'model_version' => config('ocr.model_version'),
        ])->save();

        ProcessOcrDocument::dispatch($document);

        return (new DocumentResource($document))
            ->response()
            ->setStatusCode(Response::HTTP_ACCEPTED)
            ->header('Location', route('api.v1.documents.show', $document));
    }

    /**
     * One document, with its text and pages once done.
     */
    public function show(OcrDocument $document): DocumentResource
    {
        return new DocumentResource($document->load('pages'));
    }

    /**
     * Delete the document and its stored file.
     */
    public function destroy(OcrDocument $document): Response
    {
        $document->delete();

        return response()->noContent();
    }
}
