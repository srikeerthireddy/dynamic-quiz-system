<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;

/**
 * Media Service
 *
 * Handles image and video uploads for quizzes and options.
 * Supports local storage and URL validation for videos.
 */
class MediaService
{
    private const QUIZ_MEDIA_PATH = 'quiz/media';
    private const QUESTIONS_PATH = 'quiz/questions';
    private const OPTIONS_PATH = 'quiz/options';
    private const MAX_IMAGE_SIZE = 5120; // 5MB
    private const ALLOWED_IMAGE_TYPES = ['jpeg', 'png', 'jpg', 'gif', 'webp'];

    /**
     * Upload question media (image)
     */
    public function uploadQuestionImage(UploadedFile $file): string
    {
        $this->validateImage($file);

        $path = Storage::disk('public')->putFile(
            self::QUESTIONS_PATH,
            $file,
            'public'
        );

        return Storage::url($path);
    }

    /**
     * Upload option media (image)
     */
    public function uploadOptionImage(UploadedFile $file): string
    {
        $this->validateImage($file);

        $path = Storage::disk('public')->putFile(
            self::OPTIONS_PATH,
            $file,
            'public'
        );

        return Storage::url($path);
    }

    /**
     * Delete media file
     */
    public function deleteMedia(string $filePath): bool
    {
        $path = str_replace('/storage/', 'public/', $filePath);

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->delete($path);
        }

        return false;
    }

    /**
     * Validate video URL (YouTube, Vimeo, etc.)
     */
    public function validateVideoUrl(string $url): bool
    {
        $videoHosts = [
            'youtube.com',
            'youtu.be',
            'vimeo.com',
            'dailymotion.com',
        ];

        foreach ($videoHosts as $host) {
            if (strpos($url, $host) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract video embed URL from various formats
     */
    public function getEmbedUrl(string $url): ?string
    {
        // YouTube
        if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $matches)) {
            return "https://www.youtube.com/embed/{$matches[1]}";
        }

        // Vimeo
        if (preg_match('/vimeo\.com\/(\d+)/', $url, $matches)) {
            return "https://player.vimeo.com/video/{$matches[1]}";
        }

        // If already an embed URL
        if (strpos($url, 'embed') !== false) {
            return $url;
        }

        return null;
    }

    /**
     * Validate image file
     */
    private function validateImage(UploadedFile $file): void
    {
        $mimeType = $file->getMimeType();
        $size = $file->getSize();

        // Check file size
        if ($size > self::MAX_IMAGE_SIZE * 1024) {
            throw new \InvalidArgumentException(
                "Image size must not exceed " . self::MAX_IMAGE_SIZE . "KB"
            );
        }

        // Check MIME type
        $validMimes = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
        ];

        if (!in_array($mimeType, $validMimes)) {
            throw new \InvalidArgumentException(
                "Only JPEG, PNG, GIF, and WebP images are allowed"
            );
        }
    }

    /**
     * Get media URL (converts storage path to public URL)
     */
    public function getPublicUrl(string $path): string
    {
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        return Storage::url($path);
    }

    /**
     * Create thumbnail for image
     */
    public function createThumbnail(string $imagePath, int $width = 200, int $height = 200): string
    {
        // This would typically use an image library like Intervention/Image
        // For now, returning the original path
        return $imagePath;
    }
}
