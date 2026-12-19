<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProfileResource;
use App\Models\Profile;
use Illuminate\Http\JsonResponse;

class ProfileController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $profile = Profile::query()
            ->with(['portrait', 'cv', 'socialLinks', 'educations', 'experiences'])
            ->firstOrFail();

        return response()->json([
            'data' => ProfileResource::make($profile),
        ]);
    }
}
