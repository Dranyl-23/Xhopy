<?php

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductImage;
use App\Domain\Customer\Models\CustomerAddress;
use App\Domain\Identity\Enums\StaffPermission;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Seller\Enums\SellerDocumentType;
use App\Domain\Seller\Enums\SellerStatus;
use App\Domain\Seller\Enums\StoreStatus;
use App\Domain\Seller\Models\SellerProfile;
use App\Domain\Seller\Models\SellerVerificationDocument;
use App\Domain\Seller\Models\Store;
use App\Domain\Seller\Models\StoreMembership;
use App\Models\User;
use App\Support\FriendlyExceptionHandler;
use App\Support\PrivateStorageDisk;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request as LaravelRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

uses(RefreshDatabase::class);

/**
 * @return array{user: User, profile: SellerProfile, store: Store}
 */
function createMv7SellerWorkspace(
    string $name,
    string $slug,
    SellerStatus $sellerStatus = SellerStatus::Approved,
    StoreStatus $storeStatus = StoreStatus::Active,
): array {
    $user = User::factory()->seller()->create();
    $store = Store::query()->create([
        'owner_user_id' => $user->id,
        'name' => $name,
        'slug' => $slug,
        'description' => "{$name} storefront.",
        'contact_email' => "{$slug}@xhopy.example",
        'contact_phone' => '+63 917 555 0300',
        'status' => $storeStatus,
        'is_official' => false,
    ]);

    StoreMembership::query()->create([
        'store_id' => $store->id,
        'user_id' => $user->id,
        'role' => 'owner',
    ]);

    $profile = SellerProfile::query()->create([
        'user_id' => $user->id,
        'store_id' => $store->id,
        'business_name' => "{$name} Corp",
        'business_type' => 'corporation',
        'contact_phone' => '+63 917 555 0300',
        'business_address' => '210 Chino Roces Ave, Makati City',
        'status' => $sellerStatus,
        'submitted_at' => now()->subDays(2),
        'reviewed_at' => now()->subDay(),
        'approved_at' => $sellerStatus === SellerStatus::Approved ? now()->subDay() : null,
        'suspended_at' => $sellerStatus === SellerStatus::Suspended ? now() : null,
    ]);

    return compact('user', 'profile', 'store');
}

test('cross-seller IDOR attempts fail with 403 or 404 across products, images, media, inventory, orders, and onboarding docs', function (): void {
    Storage::fake('local');

    $category = Category::factory()->create(['is_active' => true]);
    $customer = User::factory()->create();
    $address = CustomerAddress::factory()->defaultShipping()->create(['user_id' => $customer->id]);

    ['user' => $sellerA, 'profile' => $profileA, 'store' => $storeA] = createMv7SellerWorkspace('North Ceramic', 'north-ceramic');
    ['user' => $sellerB] = createMv7SellerWorkspace('South Leather', 'south-leather');

    $activeProductA = Product::factory()->create([
        'category_id' => $category->id,
        'store_id' => $storeA->id,
        'seller_name' => $storeA->name,
        'base_price' => '1500.00',
        'stock_quantity' => 5,
        'status' => ProductStatus::Active,
    ]);

    $pendingProductA = Product::factory()->create([
        'category_id' => $category->id,
        'store_id' => $storeA->id,
        'seller_name' => $storeA->name,
        'base_price' => '1200.00',
        'stock_quantity' => 3,
        'status' => ProductStatus::PendingReview,
    ]);

    Storage::disk('local')->put('catalog/pending-a.jpg', 'fake-image');
    $imageA = ProductImage::query()->create([
        'product_id' => $pendingProductA->id,
        'disk' => 'local',
        'path' => 'catalog/pending-a.jpg',
        'alt_text' => 'Pending preview',
        'sort_order' => 0,
        'is_primary' => true,
    ]);

    Storage::disk('local')->put('seller-docs/gov-id-a.pdf', 'private-pdf');
    $docA = SellerVerificationDocument::query()->create([
        'seller_profile_id' => $profileA->id,
        'document_type' => SellerDocumentType::GovernmentId,
        'original_filename' => 'gov-id-a.pdf',
        'disk' => 'local',
        'path' => 'seller-docs/gov-id-a.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 11,
    ]);

    // Place customer order containing Seller A product so SellerOrder exists.
    $this->actingAs($customer)->post(route('cart.items.store'), ['product_id' => $activeProductA->id, 'quantity' => 1]);
    $this->actingAs($customer)->post(route('checkout.store'), [
        'address_id' => $address->id,
        'idempotency_key' => 'mv7-idor-order-01',
    ])->assertRedirect();

    $order = Order::query()->with('sellerOrders')->firstOrFail();
    $suborderA = $order->sellerOrders->firstWhere('store_id', $storeA->id);

    // Cross-seller product management & images IDOR
    $this->actingAs($sellerB)->get(route('seller.products.edit', $activeProductA))->assertForbidden();
    $this->actingAs($sellerB)->patch(route('seller.products.update', $activeProductA), [
        'category_id' => $category->id,
        'name' => 'Tampered Product',
        'sku' => 'TAMPER-01',
        'status' => ProductStatus::PendingReview->value,
        'base_price' => '1.00',
        'stock_quantity' => 999,
    ])->assertForbidden();
    $this->actingAs($sellerB)->delete(route('seller.products.destroy', $activeProductA))->assertForbidden();

    $this->actingAs($sellerB)->post(route('seller.products.images.store', $pendingProductA), [
        'image' => UploadedFile::fake()->image('hijack.jpg'),
        'alt_text' => 'Hijack',
    ])->assertForbidden();
    $this->actingAs($sellerB)->patch(route('seller.products.images.primary', [$pendingProductA, $imageA]))->assertForbidden();
    $this->actingAs($sellerB)->delete(route('seller.products.images.destroy', [$pendingProductA, $imageA]))->assertForbidden();

    // Private unapproved product media returns 404 to non-owner sellers & customers.
    $this->actingAs($sellerB)->get(route('catalog.media.show', $imageA))->assertNotFound();
    $this->actingAs($customer)->get(route('catalog.media.show', $imageA))->assertNotFound();
    $this->actingAs($sellerA)->get(route('catalog.media.show', $imageA))->assertOk();

    // Cross-seller inventory adjustment IDOR
    $this->actingAs($sellerB)->post(route('seller.inventory.adjust'), [
        'product_id' => $activeProductA->id,
        'stock_quantity' => 1,
        'reference' => 'Cross-tenant hijack attempt',
    ])->assertForbidden();

    // Cross-seller suborder IDOR
    $this->actingAs($sellerB)->get(route('seller.orders.show', $suborderA))->assertForbidden();
    $this->actingAs($sellerB)->patch(route('seller.orders.status.update', $suborderA), ['status' => 'processing'])->assertForbidden();

    // Cross-seller onboarding verification document IDOR
    $this->actingAs($sellerB)->get(route('seller.onboarding.documents.download', $docA))->assertForbidden();
    $this->actingAs($sellerB)->delete(route('seller.onboarding.documents.destroy', $docA))->assertForbidden();
});

test('suspended stores are locked out of seller routes, storefront views, and active cart checkout', function (): void {
    $category = Category::factory()->create(['is_active' => true]);
    $customer = User::factory()->create();
    $address = CustomerAddress::factory()->defaultShipping()->create(['user_id' => $customer->id]);
    $superAdmin = User::factory()->admin()->create();

    ['user' => $seller, 'profile' => $profile, 'store' => $store] = createMv7SellerWorkspace('Island Goods', 'island-goods');

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'store_id' => $store->id,
        'seller_name' => $store->name,
        'base_price' => '850.00',
        'stock_quantity' => 5,
        'status' => ProductStatus::Active,
    ]);

    // Customer adds product while store is Active.
    $this->actingAs($customer)->post(route('cart.items.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ])->assertRedirect();

    // Super Admin suspends the seller store.
    config(['fortify.require_mfa_for_privileged' => false]);
    $this->actingAs($superAdmin)->patch(route('admin.sellers.status.update', $profile), [
        'status' => SellerStatus::Suspended->value,
        'reason' => 'Repeated fulfillment SLA breaches',
    ])->assertRedirect();

    expect($store->fresh()?->status)->toBe(StoreStatus::Suspended);

    // Seller is locked out of all operational workspace endpoints.
    $this->actingAs($seller)->get(route('seller.dashboard'))->assertRedirect(route('seller.onboarding'));
    $this->actingAs($seller)->get(route('seller.finance.index'))->assertRedirect(route('seller.onboarding'));
    $this->actingAs($seller)->post(route('seller.products.store'), [
        'category_id' => $category->id,
        'name' => 'Blocked Post',
        'sku' => 'BLK-001',
        'status' => ProductStatus::PendingReview->value,
        'base_price' => '100.00',
        'stock_quantity' => 1,
    ])->assertForbidden();
    $this->actingAs($seller)->post(route('seller.finance.payouts.store'), [
        'amount' => '500.00',
        'payout_method' => 'gcash',
        'payout_destination' => '09170001111',
    ])->assertForbidden();

    // Public storefront and checkout must block the suspended store.
    $this->get(route('stores.show', $store->slug))->assertNotFound();
    $this->actingAs($customer)
        ->post(route('checkout.store'), [
            'address_id' => $address->id,
            'idempotency_key' => 'mv7-suspended-checkout-01',
        ])
        ->assertSessionHasErrors('cart');
});

test('flagship brand impersonation, admin MFA gates, least-privilege staff RBAC, and invalid webhook signatures are rejected', function (): void {
    config(['fortify.require_mfa_for_privileged' => false, 'services.paymongo.webhook_secret' => 'whsec_test_secret_123']);

    $applicant = User::factory()->create();
    ['user' => $approvedSeller, 'profile' => $profile] = createMv7SellerWorkspace('Cebu Craft', 'cebu-craft');
    $staffOrdersOnly = User::factory()->staff([StaffPermission::OrdersManage->value])->create();
    $adminWithoutMfa = User::factory()->admin()->create(['two_factor_confirmed_at' => null]);

    // Applicant and existing seller cannot impersonate "XHopy Official".
    $this->actingAs($applicant)->post(route('seller.onboarding.store'), [
        'store_name' => 'XHopy Official',
        'store_slug' => 'xhopy-official',
        'contact_phone' => '+63 917 555 0900',
        'business_name' => 'Fake Flagship Corp',
        'business_type' => 'corporation',
        'business_address' => 'Manila City',
    ])->assertSessionHasErrors('store_name');

    $this->actingAs($approvedSeller)->patch(route('seller.store.update'), [
        'name' => 'XHopy Official',
    ])->assertSessionHasErrors('name');

    // Admin/staff cannot submit seller onboarding or approve themselves.
    $this->actingAs($staffOrdersOnly)->post(route('seller.onboarding.store'), [
        'store_name' => 'Staff Rogue Store',
        'contact_phone' => '+63 917 555 0901',
        'business_name' => 'Rogue LLC',
        'business_type' => 'individual',
        'business_address' => 'Manila City',
    ])->assertForbidden();

    $this->actingAs($approvedSeller)->patch(route('admin.sellers.status.update', $profile), [
        'status' => SellerStatus::Approved->value,
    ])->assertForbidden();

    // Staff with orders.manage only is denied admin finance, users, catalog, and seller review.
    $this->actingAs($staffOrdersOnly)->get(route('admin.finance.index'))->assertForbidden();
    $this->actingAs($staffOrdersOnly)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($staffOrdersOnly)->get(route('admin.catalog.index'))->assertForbidden();
    $this->actingAs($staffOrdersOnly)->get(route('admin.sellers.index'))->assertForbidden();

    // Strict privileged MFA enforcement blocks admin without 2FA/Passkey from /admin/finance & mutations.
    config(['fortify.require_mfa_for_privileged' => true]);
    $this->actingAs($adminWithoutMfa)->get(route('admin.finance.index'))->assertRedirect(route('security.edit'));
    $this->actingAs($adminWithoutMfa)->post(route('admin.finance.commission-rules.store'), [
        'rate_percent' => 10,
        'hold_days' => 5,
        'minimum_payout_amount' => 500,
    ])->assertForbidden();

    // Forged PayMongo webhook signature returns 401 and leaves orders untouched.
    $customer = User::factory()->create();
    $category = Category::factory()->create(['is_active' => true]);
    $address = CustomerAddress::factory()->defaultShipping()->create(['user_id' => $customer->id]);
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'base_price' => '500.00',
        'stock_quantity' => 5,
        'status' => ProductStatus::Active,
    ]);

    $this->actingAs($customer)->post(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);
    $this->actingAs($customer)->post(route('checkout.store'), [
        'address_id' => $address->id,
        'idempotency_key' => 'mv7-webhook-tamper-01',
    ])->assertRedirect();

    $order = Order::query()->firstOrFail();

    $this->postJson(route('webhooks.paymongo'), [
        'data' => ['id' => 'evt_forged', 'attributes' => ['type' => 'payment.paid']],
    ], [
        'Paymongo-Signature' => 't=1700000000,te=invalid_hmac_signature,li=',
    ])->assertUnauthorized();

    expect($order->fresh()?->status)->toBe(OrderStatus::PendingPayment);
});

test('configurable private storage disk supports s3 switching, preserves legacy local files, and blocks public disk misconfiguration', function (): void {
    Storage::fake('local');
    Storage::fake('s3');

    $category = Category::factory()->create(['is_active' => true]);
    ['user' => $seller, 'store' => $store] = createMv7SellerWorkspace('Cebu Pottery', 'cebu-pottery');
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'store_id' => $store->id,
        'seller_name' => $store->name,
        'status' => ProductStatus::Active,
    ]);

    // Default private disk is "local".
    $this->actingAs($seller)->post(route('seller.products.images.store', $product), [
        'image' => UploadedFile::fake()->image('legacy-local.png', 100, 100),
        'alt_text' => 'Legacy local image',
        'is_primary' => true,
    ])->assertRedirect();

    $localImage = ProductImage::query()->where('product_id', $product->id)->firstOrFail();
    expect($localImage->disk)->toBe('local')
        ->and(Storage::disk('local')->exists($localImage->path))->toBeTrue();

    // Switching FILESYSTEM_PRIVATE_DISK=s3 writes new media & KYC docs to private S3 while still serving historical local files.
    config(['filesystems.private_disk' => 's3']);

    $this->actingAs($seller)->post(route('seller.products.images.store', $product), [
        'image' => UploadedFile::fake()->image('cloud-s3.png', 100, 100),
        'alt_text' => 'Cloud private image',
        'is_primary' => false,
    ])->assertRedirect();

    $s3Image = ProductImage::query()->where('product_id', $product->id)->where('id', '!=', $localImage->id)->firstOrFail();
    expect($s3Image->disk)->toBe('s3')
        ->and(Storage::disk('s3')->exists($s3Image->path))->toBeTrue();

    $this->get(route('catalog.media.show', $localImage))->assertOk();
    $this->get(route('catalog.media.show', $s3Image))->assertOk();

    ['user' => $pendingSeller, 'profile' => $pendingProfile] = createMv7SellerWorkspace(
        'Iloilo Apparel',
        'iloilo-apparel',
        SellerStatus::Pending,
        StoreStatus::Pending,
    );

    Storage::disk('local')->put("seller-verification/{$pendingProfile->id}/legacy.pdf", 'legacy-kyc');
    $legacyDoc = SellerVerificationDocument::query()->create([
        'seller_profile_id' => $pendingProfile->id,
        'document_type' => SellerDocumentType::GovernmentId,
        'original_filename' => 'legacy.pdf',
        'disk' => 'local',
        'path' => "seller-verification/{$pendingProfile->id}/legacy.pdf",
        'mime_type' => 'application/pdf',
        'size_bytes' => 10,
    ]);

    $this->actingAs($pendingSeller)->post(route('seller.onboarding.documents.store'), [
        'document_type' => SellerDocumentType::BusinessRegistration->value,
        'document' => UploadedFile::fake()->createWithContent('permit.pdf', '%PDF-1.4 sample permit content'),
    ])->assertRedirect();

    $s3Doc = SellerVerificationDocument::query()->where('seller_profile_id', $pendingProfile->id)->where('id', '!=', $legacyDoc->id)->firstOrFail();
    expect($s3Doc->disk)->toBe('s3')
        ->and(Storage::disk('s3')->exists($s3Doc->path))->toBeTrue();

    $this->actingAs($pendingSeller)->get(route('seller.onboarding.documents.download', $legacyDoc))->assertOk();
    $this->actingAs($pendingSeller)->get(route('seller.onboarding.documents.download', $s3Doc))->assertOk();

    // Disallowed disk ("public") or traversal path is always rejected.
    $tamperedImage = ProductImage::query()->create([
        'product_id' => $product->id,
        'disk' => 'public',
        'path' => 'catalog/products/tampered.png',
        'alt_text' => 'Tampered',
        'sort_order' => 99,
        'is_primary' => false,
    ]);
    $this->get(route('catalog.media.show', $tamperedImage))->assertNotFound();

    config(['filesystems.private_disk' => 'public']);
    expect(static fn (): string => PrivateStorageDisk::name())
        ->toThrow(InvalidArgumentException::class);
});

test('trusted proxy middleware honors configured proxy IPs and ignores spoofed forwarding headers by default', function (): void {
    config(['trustedproxy.proxies' => null]);

    $this->withServerVariables([
        'REMOTE_ADDR' => '10.0.0.5',
        'HTTP_X_FORWARDED_FOR' => '203.0.113.42',
        'HTTP_X_FORWARDED_PROTO' => 'https',
    ])->get('/up')->assertOk();

    /** @var LaravelRequest $untrustedRequest */
    $untrustedRequest = request();
    expect($untrustedRequest->ip())->toBe('10.0.0.5')
        ->and($untrustedRequest->isSecure())->toBeFalse();

    config(['trustedproxy.proxies' => '10.0.0.5']);

    $this->withServerVariables([
        'REMOTE_ADDR' => '10.0.0.5',
        'HTTP_X_FORWARDED_FOR' => '203.0.113.42',
        'HTTP_X_FORWARDED_PROTO' => 'https',
    ])->get('/up')->assertOk();

    /** @var LaravelRequest $trustedRequest */
    $trustedRequest = request();
    expect($trustedRequest->ip())->toBe('203.0.113.42')
        ->and($trustedRequest->isSecure())->toBeTrue();

    config(['trustedproxy.proxies' => null]);
    LaravelRequest::setTrustedProxies(
        [],
        LaravelRequest::HEADER_X_FORWARDED_FOR
            | LaravelRequest::HEADER_X_FORWARDED_HOST
            | LaravelRequest::HEADER_X_FORWARDED_PORT
            | LaravelRequest::HEADER_X_FORWARDED_PROTO,
    );
});

test('blank product slugs resolve uniquely across existing and soft-deleted listings while duplicate slugs or SKUs return friendly messages', function (): void {
    $category = Category::factory()->create(['is_active' => true]);
    ['user' => $sellerA] = createMv7SellerWorkspace('Sound Hub Alpha', 'sound-hub-alpha');
    ['user' => $sellerB] = createMv7SellerWorkspace('Sound Hub Beta', 'sound-hub-beta');

    $longTitle = 'FIFINE HD8 Wired Studio Monitor Headphone, Detachable 3.5mm/6.35mm Cables With Closed Back Isolation And Foldable Swivel Earcups For Podcasting Monitoring Mixing And Recording';

    $this->actingAs($sellerA)
        ->post(route('seller.products.store'), [
            'category_id' => $category->id,
            'name' => $longTitle,
            'slug' => '',
            'sku' => 'fifine-hd8-001',
            'status' => ProductStatus::PendingReview->value,
            'currency' => 'PHP',
            'base_price' => '3995.00',
            'stock_quantity' => 10,
        ])
        ->assertRedirect();

    $firstProduct = Product::query()->where('sku', 'FIFINE-HD8-001')->firstOrFail();

    // Soft-delete first product and submit exact same long title from another seller without slug.
    $firstProduct->delete();

    $this->actingAs($sellerB)
        ->post(route('seller.products.store'), [
            'category_id' => $category->id,
            'name' => $longTitle,
            'slug' => '',
            'sku' => 'FIFINE-HD8-002',
            'status' => ProductStatus::PendingReview->value,
            'currency' => 'PHP',
            'base_price' => '3995.00',
            'stock_quantity' => 8,
        ])
        ->assertRedirect();

    $secondProduct = Product::query()->where('sku', 'FIFINE-HD8-002')->firstOrFail();

    expect($secondProduct->slug)->not->toBe($firstProduct->slug)
        ->and($secondProduct->slug)->toEndWith('-2')
        ->and(mb_strlen($secondProduct->slug))->toBeLessThanOrEqual(220);

    // Explicit duplicate SKU (even in lowercase) returns friendly validation feedback instead of SQL error.
    $response = $this->actingAs($sellerB)
        ->from(route('seller.products.create'))
        ->post(route('seller.products.store'), [
            'category_id' => $category->id,
            'name' => 'Another Studio Headphone',
            'slug' => '',
            'sku' => 'fifine-hd8-002',
            'status' => ProductStatus::PendingReview->value,
            'currency' => 'PHP',
            'base_price' => '3995.00',
            'stock_quantity' => 4,
        ]);

    $response->assertRedirect(route('seller.products.create'))
        ->assertSessionHasErrors('sku');

    $skuError = (string) session('errors')->first('sku');
    expect($skuError)->toContain('already assigned to another product')
        ->and($skuError)->not->toContain('SQLSTATE');
});

test('friendly exception handler translates unique constraint violations into non-technical validation errors', function (): void {
    $exception = new UniqueConstraintViolationException(
        'mysql',
        'insert into `products` (`slug`) values (?)',
        ['fifine-hd8-wired'],
        new PDOException("SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry 'fifine-hd8-wired' for key 'products_slug_unique'"),
    );

    $request = LaravelRequest::create('/seller/products', 'POST', [
        'name' => 'FIFINE HD8',
        'password' => 'do-not-flash-me',
    ], server: [
        'HTTP_REFERER' => '/seller/products/create',
        'HTTP_X_INERTIA' => 'true',
    ]);
    $request->setLaravelSession(app('session.store'));

    $handled = FriendlyExceptionHandler::respond(
        new SymfonyResponse('Internal Server Error', 500),
        $exception,
        $request,
    );

    expect($handled->isRedirection())->toBeTrue();

    $slugError = (string) session('errors')->first('slug');
    expect($slugError)->toContain('already in use')
        ->and($slugError)->not->toContain('SQLSTATE')
        ->and($slugError)->not->toContain('products_slug_unique');
});
