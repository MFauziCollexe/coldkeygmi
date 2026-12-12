<?php

namespace Tests\Unit;

use App\Services\TicketImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketImageServiceTest extends TestCase
{
    public function test_it_stores_resized_webp_full_image_and_thumbnail(): void
    {
        Storage::fake('public');

        $stored = app(TicketImageService::class)->store(
            UploadedFile::fake()->image('evidence.jpg', 2400, 1200),
            42,
        );
        $thumbnailPath = 'tickets/42/thumbnails/'.basename($stored['path']);

        $this->assertSame('image/webp', $stored['mime_type']);
        Storage::disk('public')->assertExists($stored['path']);
        Storage::disk('public')->assertExists($thumbnailPath);

        $fullImage = getimagesizefromstring(Storage::disk('public')->get($stored['path']));
        $thumbnail = getimagesizefromstring(Storage::disk('public')->get($thumbnailPath));

        $this->assertSame('image/webp', $fullImage['mime']);
        $this->assertSame([1920, 960], [$fullImage[0], $fullImage[1]]);
        $this->assertSame([480, 240], [$thumbnail[0], $thumbnail[1]]);
    }

    public function test_it_deletes_full_image_and_derived_thumbnail(): void
    {
        Storage::fake('public');

        $service = app(TicketImageService::class);
        $stored = $service->store(UploadedFile::fake()->image('evidence.jpg', 640, 480), 42);
        $thumbnailPath = 'tickets/42/thumbnails/'.basename($stored['path']);
        $optimizedPath = 'tickets/42/optimized/'.basename($stored['path']);

        $service->deleteStoredFiles($stored['path']);

        Storage::disk('public')->assertMissing($stored['path']);
        Storage::disk('public')->assertMissing($thumbnailPath);
        Storage::disk('public')->assertMissing($optimizedPath);
    }

    public function test_it_creates_webp_display_variants_for_existing_images(): void
    {
        Storage::fake('public');

        $uploadedImage = UploadedFile::fake()->image('legacy.jpg', 640, 480);
        $path = 'tickets/57/legacy.jpg';
        Storage::disk('public')->put($path, file_get_contents($uploadedImage->getRealPath()));

        app(TicketImageService::class)->ensureDisplayVariants($path);

        $thumbnailPath = 'tickets/57/thumbnails/legacy.webp';
        $optimizedPath = 'tickets/57/optimized/legacy.webp';
        Storage::disk('public')->assertExists($thumbnailPath);
        Storage::disk('public')->assertExists($optimizedPath);
        $thumbnail = getimagesizefromstring(Storage::disk('public')->get($thumbnailPath));
        $optimized = getimagesizefromstring(Storage::disk('public')->get($optimizedPath));

        $this->assertSame('image/webp', $thumbnail['mime']);
        $this->assertSame([480, 360], [$thumbnail[0], $thumbnail[1]]);
        $this->assertSame('image/webp', $optimized['mime']);
        $this->assertSame([640, 480], [$optimized[0], $optimized[1]]);
    }
}
