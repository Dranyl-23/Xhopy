<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class FriendlyExceptionHandler
{
    /**
     * Convert database constraint violations and unexpected web/Inertia crashes into calm, non-technical responses.
     */
    public static function respond(Response $response, Throwable $exception, Request $request): Response
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return $response;
        }

        if ($exception instanceof UniqueConstraintViolationException) {
            return self::respondWithUniqueConstraint($exception, $request);
        }

        if ($exception instanceof QueryException && self::isIntegrityViolation($exception)) {
            $message = 'This action could not be completed because this item is still linked to existing marketplace records.';

            return self::redirectBackWithFriendlyError(
                request: $request,
                field: 'error',
                message: $message,
                title: 'Action Could Not Be Completed',
            );
        }

        $status = $response->getStatusCode();

        if ($status === 419) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Your session expired. Please refresh and try again.',
            ]);

            return back();
        }

        if (in_array($status, [403, 404], true)) {
            return Inertia::render('Error', [
                'status' => $status,
            ])
                ->toResponse($request)
                ->setStatusCode($status);
        }

        if (in_array($status, [500, 503], true)) {
            $isInertia = (bool) $request->header('X-Inertia');
            $shouldRenderFriendly = ! app()->hasDebugModeEnabled() || ($isInertia && ! app()->runningUnitTests());

            if ($shouldRenderFriendly) {
                if ($isInertia && ! $request->isMethod('GET')) {
                    return self::redirectBackWithFriendlyError(
                        request: $request,
                        field: 'error',
                        message: 'Something unexpected happened while saving your changes. Your previous data is safe—please try again in a moment.',
                        title: 'We Ran Into a Snag',
                    );
                }

                return Inertia::render('Error', [
                    'status' => $status,
                ])
                    ->toResponse($request)
                    ->setStatusCode($status);
            }
        }

        return $response;
    }

    private static function respondWithUniqueConstraint(UniqueConstraintViolationException $exception, Request $request): Response
    {
        [$field, $message] = self::mapUniqueConstraint($exception->getMessage());

        return self::redirectBackWithFriendlyError(
            request: $request,
            field: $field,
            message: $message,
            title: 'Duplicate Details Found',
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function mapUniqueConstraint(string $rawMessage): array
    {
        $normalized = mb_strtolower($rawMessage);

        return match (true) {
            str_contains($normalized, 'products_slug_unique'),
            str_contains($normalized, 'products.slug') => [
                'slug',
                'That product URL slug is already in use. Leave the URL slug blank to generate a unique link automatically, or choose another slug.',
            ],
            str_contains($normalized, 'products_sku_unique'),
            str_contains($normalized, 'products.sku') => [
                'sku',
                'That SKU is already assigned to another product. Please enter a unique SKU and try again.',
            ],
            str_contains($normalized, 'product_variants_sku_unique'),
            str_contains($normalized, 'product_variants.sku') => [
                'variants',
                'One of your variant SKUs is already used by another product. Please update duplicate SKUs and try again.',
            ],
            str_contains($normalized, 'categories_slug_unique'),
            str_contains($normalized, 'categories.slug') => [
                'slug',
                'A category with that name or URL slug already exists. Please use a different slug.',
            ],
            str_contains($normalized, 'brands_slug_unique'),
            str_contains($normalized, 'brands.slug') => [
                'slug',
                'A brand with that name or URL slug already exists. Please use a different slug.',
            ],
            str_contains($normalized, 'stores_slug_unique'),
            str_contains($normalized, 'stores.slug') => [
                'store_slug',
                'That store web address is already taken. Please try a different store name or slug.',
            ],
            str_contains($normalized, 'users_email_unique'),
            str_contains($normalized, 'users.email') => [
                'email',
                'An account with this email address already exists.',
            ],
            default => [
                'error',
                'Some details conflict with an existing record. Please adjust any duplicate name, slug, or code and try again.',
            ],
        };
    }

    private static function isIntegrityViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());

        return $sqlState === '23000' || $sqlState === '23505';
    }

    private static function redirectBackWithFriendlyError(
        Request $request,
        string $field,
        string $message,
        string $title,
    ): Response {
        Inertia::flash('toast', [
            'type' => 'error',
            'message' => $message,
        ]);
        Inertia::flash('error_modal', [
            'title' => $title,
            'message' => $message,
        ]);

        return back()
            ->withInput($request->except(['password', 'password_confirmation', 'current_password']))
            ->withErrors([$field => $message]);
    }
}
