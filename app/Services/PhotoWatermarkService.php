<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\AgendaPhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Geometry\Factories\RectangleFactory;
use Intervention\Image\ImageManager;
use Intervention\Image\Typography\FontFactory;
use Throwable;

class PhotoWatermarkService
{
    public const MAX_PHOTOS_PER_AGENDA = 20;

    private ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver(), autoOrientation: true);
    }

    /**
     * Process and store multiple uploaded photos with server-time WITA watermarks.
     * Cleans up any written files if an error occurs mid-batch.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array{photos: array<int, AgendaPhoto>, writtenPaths: array<int, string>}
     */
    public function storeMany(Agenda $agenda, User $uploader, array $files): array
    {
        $writtenPaths = [];
        $photos = [];

        try {
            foreach ($files as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                [$photo, $paths] = $this->storeSingle($agenda, $uploader, $file);
                $photos[] = $photo;
                $writtenPaths = array_merge($writtenPaths, $paths);
            }
        } catch (Throwable $e) {
            $this->cleanupFiles($writtenPaths);
            throw $e;
        }

        return [
            'photos' => $photos,
            'writtenPaths' => $writtenPaths,
        ];
    }

    /**
     * @return array{0: AgendaPhoto, 1: array<int, string>}
     */
    public function storeSingle(Agenda $agenda, User $uploader, UploadedFile $file): array
    {
        $now = Carbon::now('Asia/Makassar')->locale('id');
        $uuid = (string) Str::uuid();
        $year = $now->format('Y');
        $month = $now->format('m');

        $mainPath = "agenda-photos/{$year}/{$month}/{$uuid}.jpg";
        $thumbPath = "agenda-photos/{$year}/{$month}/thumbs/{$uuid}.jpg";

        $image = $this->manager->read($file->getRealPath());
        $image->scaleDown(width: 1920);

        $width = $image->width();
        $height = $image->height();

        $lines = $this->buildWatermarkLines($agenda, $uploader, $now);
        $watermarkText = implode("\n", $lines);

        $this->applyWatermark($image, $lines, $width, $height);

        $encodedMain = $image->toJpeg(quality: 80);
        $mainBinary = (string) $encodedMain;

        $thumbImage = $this->manager->read($mainBinary);
        $thumbImage->scaleDown(width: 400);
        $thumbBinary = (string) $thumbImage->toJpeg(quality: 78);

        $written = [];

        try {
            Storage::disk('public')->put($mainPath, $mainBinary);
            $written[] = $mainPath;

            Storage::disk('public')->put($thumbPath, $thumbBinary);
            $written[] = $thumbPath;

            $photo = $agenda->photos()->create([
                'uploaded_by' => $uploader->id,
                'path' => $mainPath,
                'thumbnail_path' => $thumbPath,
                'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'mime_type' => 'image/jpeg',
                'size_bytes' => strlen($mainBinary),
                'width' => $width,
                'height' => $height,
                'watermark_text' => $watermarkText,
                'uploaded_at' => $now,
            ]);
        } catch (Throwable $e) {
            $this->cleanupFiles($written);
            throw $e;
        }

        return [$photo, $written];
    }

    public function deletePhoto(AgendaPhoto $photo): void
    {
        $paths = array_filter([$photo->path, $photo->thumbnail_path]);
        $photo->delete();
        $this->cleanupFiles($paths);
    }

    /**
     * @param  array<int, string>  $paths
     */
    public function cleanupFiles(array $paths): void
    {
        if (empty($paths)) {
            return;
        }

        Storage::disk('public')->delete($paths);
    }

    /**
     * @return array<int, string>
     */
    private function buildWatermarkLines(Agenda $agenda, User $uploader, Carbon $now): array
    {
        $dateLine = $now->translatedFormat('l, d F Y');
        $timeLine = $now->format('H:i:s').' WITA';
        $uploaderLine = 'Oleh: '.Str::limit($uploader->name, 50, '…');
        $titleLine = Str::limit($agenda->title, 60, '…');

        return [
            $dateLine,
            $timeLine,
            $uploaderLine,
            $titleLine,
        ];
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function applyWatermark($image, array $lines, int $width, int $height): void
    {
        $fontPath = resource_path('fonts/watermark.ttf');
        $hasTtf = is_file($fontPath);

        $fontSize = (int) max(11, min(40, round($width * 0.022)));
        $lineHeight = (int) round($fontSize * 1.42);
        $paddingX = (int) max(10, round($fontSize * 0.8));
        $paddingY = (int) max(8, round($fontSize * 0.65));
        $margin = (int) max(8, round($width * 0.015));

        $maxChars = max(array_map(fn (string $l): int => mb_strlen($l), $lines));
        $estimatedTextWidth = (int) round($maxChars * $fontSize * 0.58);
        $boxWidth = min($width - ($margin * 2), max(180, $estimatedTextWidth + ($paddingX * 2)));
        $boxHeight = min($height - ($margin * 2), ($lineHeight * count($lines)) + ($paddingY * 2));

        $boxX = $margin;
        $boxY = max($margin, $height - $margin - $boxHeight);

        $image->drawRectangle($boxX, $boxY, function (RectangleFactory $rectangle) use ($boxWidth, $boxHeight): void {
            $rectangle->size($boxWidth, $boxHeight);
            $rectangle->background('rgba(0, 0, 0, 0.58)');
        });

        $textX = $boxX + $paddingX;
        $currentY = $boxY + $paddingY;

        foreach ($lines as $line) {
            $image->text($line, $textX, $currentY, function (FontFactory $font) use ($hasTtf, $fontPath, $fontSize): void {
                if ($hasTtf) {
                    $font->filename($fontPath);
                }
                $font->size($fontSize);
                $font->color('#FFFFFF');
                $font->align('left');
                $font->valign('top');
            });

            $currentY += $lineHeight;
        }
    }
}
