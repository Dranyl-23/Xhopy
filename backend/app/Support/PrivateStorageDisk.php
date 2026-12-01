<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

final class PrivateStorageDisk
{
    public const string DEFAULT_DISK = 'local';

    /**
     * Resolve the configured private disk for non-public media and seller KYC documents.
     */
    public static function name(): string
    {
        $configured = config('filesystems.private_disk', self::DEFAULT_DISK);
        $disk = is_string($configured) && trim($configured) !== ''
            ? trim($configured)
            : self::DEFAULT_DISK;

        self::assertSafePrivateDisk($disk);

        return $disk;
    }

    public static function disk(?string $explicitDisk = null): Filesystem
    {
        $disk = $explicitDisk !== null && trim($explicitDisk) !== ''
            ? trim($explicitDisk)
            : self::name();

        self::assertSafePrivateDisk($disk);

        return Storage::disk($disk);
    }

    public static function isAllowedStoredDisk(string $disk): bool
    {
        $normalized = trim($disk);
        if ($normalized === '' || $normalized === 'public') {
            return false;
        }

        $configuredPrivateDisk = config('filesystems.private_disk', self::DEFAULT_DISK);
        $activeDisk = is_string($configuredPrivateDisk) && trim($configuredPrivateDisk) !== ''
            ? trim($configuredPrivateDisk)
            : self::DEFAULT_DISK;

        if (! in_array($normalized, [self::DEFAULT_DISK, $activeDisk], true)) {
            return false;
        }

        $disks = config('filesystems.disks', []);

        return is_array($disks) && array_key_exists($normalized, $disks);
    }

    private static function assertSafePrivateDisk(string $disk): void
    {
        if ($disk === 'public') {
            throw new InvalidArgumentException('Private marketplace storage cannot use the public filesystem disk.');
        }

        $disks = config('filesystems.disks', []);
        if (! is_array($disks) || ! array_key_exists($disk, $disks)) {
            throw new InvalidArgumentException("Configured private filesystem disk [{$disk}] is not defined.");
        }
    }
}
