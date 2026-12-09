<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\SharedCatalogData;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * Closures: solo se evalúan al armar una respuesta Inertia (no en JSON puro).
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => fn () => [
                'user' => $this->sharedUser($request),
            ],
            'printZones' => fn () => SharedCatalogData::printZones(),
            'printSizes' => fn () => SharedCatalogData::printSizes(),
            'shippingFreeFrom' => fn () => SharedCatalogData::shippingFreeFrom(),
            'provinces' => fn () => SharedCatalogData::provinces(),
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'desactivado' => $request->session()->get('desactivado'),
            ],
        ];
    }

    /**
     * @return array{id: int, is_admin: bool}|null
     */
    private function sharedUser(Request $request): ?array
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return null;
        }

        return [
            'id' => $user->id,
            'is_admin' => $user->is_admin,
        ];
    }
}
