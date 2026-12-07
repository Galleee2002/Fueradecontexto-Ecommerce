<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDesignImageRequest;
use App\Services\DesignImageStorage;
use Illuminate\Http\JsonResponse;

class DesignImageController extends Controller
{
    public function store(StoreDesignImageRequest $request, DesignImageStorage $storage): JsonResponse
    {
        $image = $storage->store($request->file('file'));

        return response()->json([
            'id' => $image->id,
            'url' => $image->url(),
            'width_px' => $image->width_px,
            'height_px' => $image->height_px,
        ], 201);
    }
}
