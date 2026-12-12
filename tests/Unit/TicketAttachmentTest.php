<?php

namespace Tests\Unit;

use App\Models\TicketAttachment;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketAttachmentTest extends TestCase
{
    public function test_url_is_available_only_when_attachment_exists_on_public_disk(): void
    {
        Storage::fake('public');

        $path = 'tickets/57/evidence.jpg';
        $attachment = new TicketAttachment(['path' => $path]);

        $this->assertNull($attachment->url);

        Storage::disk('public')->put($path, 'image-data');

        $this->assertSame(asset('storage/'.$path), $attachment->url);
        $this->assertSame($attachment->url, $attachment->thumbnail_url);

        $optimizedPath = 'tickets/57/optimized/evidence.webp';
        Storage::disk('public')->put($optimizedPath, 'optimized-data');
        $this->assertSame(asset('storage/'.$optimizedPath), $attachment->url);

        $thumbnailPath = 'tickets/57/thumbnails/evidence.webp';
        Storage::disk('public')->put($thumbnailPath, 'thumbnail-data');

        $this->assertSame(asset('storage/'.$thumbnailPath), $attachment->thumbnail_url);
    }
}
