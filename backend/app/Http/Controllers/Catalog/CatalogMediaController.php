<?php

namespace App\Http\Controllers\Catalog;

use App\Domain\Catalog\Models\ProductImage;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PrivateStorageDisk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogMediaController extends Controller
{
    public function show(Request $request, ProductImage $productImage): StreamedResponse
    {
        $productImage->load('product.category', 'product.store');
        $product = $productImage->product;

        $isPublished = $product->isStorefrontVisible();
        $user = $request->user();

        if (! $isPublished && (! $user instanceof User || ! Gate::forUser($user)->allows('viewMedia', $product))) {
            abort(404);
        }

        if (
            $productImage->path === ''
            || str_contains($productImage->path, '..')
            || ! PrivateStorageDisk::isAllowedStoredDisk($productImage->disk)
        ) {
            abort(404);
        }

        $storage = PrivateStorageDisk::disk($productImage->disk);
        if (! $storage->exists($productImage->path)) {
            abort(404);
        }

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $isPublished ? 'public, max-age=86400' : 'private, no-store',
        ];

        if ($productImage->mime_type !== null && $productImage->mime_type !== '') {
            $headers['Content-Type'] = $productImage->mime_type;
        }

        $stream = $storage->readStream($productImage->path);
        if (! is_resource($stream)) {
            abort(404);
        }

        return response()->stream(function () use ($stream) {
            fpassthru($stream);
            fclose($stream);
        }, 200, $headers);
    }
}
