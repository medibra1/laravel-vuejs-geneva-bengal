<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEditorUploadRequest;
use App\Models\EditorUpload;
use Illuminate\Http\JsonResponse;

class EditorUploadController extends Controller
{
    /**
     * Image upload target for the page editor: RichTextEditor.vue's image
     * button (inserts `url` into the HTML — never base64, so content stays
     * small and images are cacheable) and the image/gallery blocks (store
     * `id`, resolved to responsive URLs by PublicPagePresenter).
     */
    public function store(StoreEditorUploadRequest $request): JsonResponse
    {
        $upload = EditorUpload::create();
        $media = $upload->addMedia($request->file('image'))->toMediaCollection('editor-uploads');

        return response()->json(['id' => $media->id, 'url' => $media->getUrl()]);
    }
}
