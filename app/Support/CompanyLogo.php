<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CompanyLogo
{
    private const DIRECTORY = 'company';

    private const ALLOWED_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp'];

    public static function path(): ?string
    {
        $disk = Storage::disk('public');

        foreach (self::ALLOWED_EXTENSIONS as $extension) {
            $candidate = self::DIRECTORY.'/logo.'.$extension;

            if ($disk->exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    public static function exists(): bool
    {
        return self::path() !== null;
    }

    public static function url(): ?string
    {
        $path = self::path();

        if ($path !== null) {
            return route('company.logo', ['v' => Storage::disk('public')->lastModified($path)]);
        }

        if (! app()->runningUnitTests() && is_file(public_path('images/lubitech-logo.jpg'))) {
            return asset('images/lubitech-logo.jpg').'?v='.filemtime(public_path('images/lubitech-logo.jpg'));
        }

        return null;
    }

    public static function dataUri(): ?string
    {
        $path = self::path();

        if ($path !== null) {
            $disk = Storage::disk('public');
            $contents = $disk->get($path);

            if ($contents !== null) {
                $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    default => 'image/png',
                };

                return 'data:'.$mime.';base64,'.base64_encode($contents);
            }
        }

        $bundled = public_path('images/lubitech-logo.jpg');
        if (! app()->runningUnitTests() && is_file($bundled)) {
            return 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($bundled));
        }

        return null;
    }

    public static function store(UploadedFile $file): string
    {
        self::delete();

        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension());

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            $extension = 'png';
        }

        return (string) $file->storeAs(self::DIRECTORY, 'logo.'.$extension, 'public');
    }

    public static function delete(): void
    {
        $disk = Storage::disk('public');

        foreach (self::ALLOWED_EXTENSIONS as $extension) {
            $candidate = self::DIRECTORY.'/logo.'.$extension;

            if ($disk->exists($candidate)) {
                $disk->delete($candidate);
            }
        }
    }
}
