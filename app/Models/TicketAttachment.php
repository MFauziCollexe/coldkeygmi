<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class TicketAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'filename',
        'path',
        'mime_type',
        'size',
    ];

    protected $appends = ['url', 'thumbnail_url'];

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    public function getUrlAttribute(): ?string
    {
        $path = trim((string) $this->path);

        if ($path === '') {
            return null;
        }

        $disk = Storage::disk('public');
        $optimizedPath = $this->getOptimizedPath($path);

        if ($disk->exists($optimizedPath)) {
            return asset('storage/'.$optimizedPath);
        }

        return $disk->exists($path) ? asset('storage/'.$path) : null;
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        $path = trim((string) $this->path);
        if ($path === '') {
            return null;
        }

        $directory = dirname($path);
        $fileName = pathinfo($path, PATHINFO_FILENAME).'.webp';
        $thumbnailDirectory = $directory === '.' ? 'thumbnails' : $directory.'/thumbnails';
        $thumbnailPath = $thumbnailDirectory.'/'.$fileName;

        if (Storage::disk('public')->exists($thumbnailPath)) {
            return asset('storage/'.$thumbnailPath);
        }

        return $this->url;
    }

    private function getOptimizedPath(string $path): string
    {
        $directory = dirname($path);
        $fileName = pathinfo($path, PATHINFO_FILENAME).'.webp';
        $optimizedDirectory = $directory === '.' ? 'optimized' : $directory.'/optimized';

        return $optimizedDirectory.'/'.$fileName;
    }
}
