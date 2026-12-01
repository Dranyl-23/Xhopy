<?php

namespace App\Http\Middleware;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Domain\Customer\Models\WishlistItem;
use App\Domain\Finance\Enums\PayoutStatus;
use App\Domain\Finance\Models\SellerPayout;
use App\Domain\Seller\Enums\SellerStatus;
use App\Domain\Seller\Models\SellerProfile;
use App\Models\User;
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
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $hasMfa = $user instanceof User ? $user->hasMfaEnabled() : false;
        $canAccessAdmin = $user instanceof User && $user->canAccessAdminPanel();
        $canManageCatalog = $user instanceof User && $user->canManageCatalog();
        $canManageOrders = $user instanceof User && $user->canManageOrders();
        $canManageInventory = $user instanceof User && $user->canManageInventory();
        $canReviewSellers = $user instanceof User && $user->canReviewSellers();
        $canManageOperations = $user instanceof User && $user->canManageOperations();
        $canManageUsers = $user instanceof User && $user->isSuperAdmin();
        $wishlistProductIds = $user instanceof User
            ? WishlistItem::query()
                ->where('user_id', $user->id)
                ->pluck('product_id')
                ->map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)
                ->filter(static fn (int $id): bool => $id > 0)
                ->values()
                ->all()
            : [];

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'role' => $user instanceof User ? $user->role->value : null,
                'roleLabel' => $user instanceof User ? $user->role->label() : null,
                'canAccessAdmin' => $canAccessAdmin,
                'canManageCatalog' => $canManageCatalog,
                'canManageOrders' => $canManageOrders,
                'canManageInventory' => $canManageInventory,
                'canReviewSellers' => $canReviewSellers,
                'canManageOperations' => $canManageOperations,
                'canManageUsers' => $canManageUsers,
                'isSeller' => $user instanceof User && $user->isSeller(),
                'isApprovedSeller' => $user instanceof User && $user->hasApprovedStore(),
                'hasMfaEnabled' => $hasMfa,
                'mfaRecommended' => $canAccessAdmin && ! $hasMfa,
            ],
            'wishlistProductIds' => $wishlistProductIds,
            'adminPendingCounts' => $canAccessAdmin
                ? $this->resolveAdminPendingCounts(
                    canReviewSellers: $canReviewSellers,
                    canManageCatalog: $canManageCatalog,
                    canManagePayouts: $canManageUsers,
                )
                : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Resolve permission-scoped counts of admin items awaiting moderation or approval.
     *
     * @return array{sellers: int, products: int, payouts: int}
     */
    private function resolveAdminPendingCounts(
        bool $canReviewSellers,
        bool $canManageCatalog,
        bool $canManagePayouts,
    ): array {
        return [
            'sellers' => $canReviewSellers
                ? SellerProfile::query()
                    ->whereIn('status', [SellerStatus::Pending->value, SellerStatus::UnderReview->value])
                    ->count()
                : 0,
            'products' => $canManageCatalog
                ? Product::query()
                    ->where('status', ProductStatus::PendingReview->value)
                    ->count()
                : 0,
            'payouts' => $canManagePayouts
                ? SellerPayout::query()
                    ->whereIn('status', [PayoutStatus::Pending->value, PayoutStatus::Approved->value])
                    ->count()
                : 0,
        ];
    }
}
