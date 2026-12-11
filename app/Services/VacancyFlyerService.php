<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\AgendaVacancyFlyer;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

class VacancyFlyerService
{
    public const MAX_FLYERS_PER_BATCH = 5;

    public const MAX_FLYERS_PER_AGENDA = 10;

    private ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver(), autoOrientation: true);
    }

    /**
     * Store uploaded job vacancy flyer photos (EXIF auto-oriented, sharp JPEG, no watermark covering flyer text).
     *
     * @param  array<int, UploadedFile>  $files
     * @return array{flyers: array<int, AgendaVacancyFlyer>, writtenPaths: array<int, string>}
     */
    public function storeMany(Agenda $agenda, User $uploader, array $files): array
    {
        $writtenPaths = [];
        $flyers = [];

        try {
            foreach ($files as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                [$flyer, $paths] = $this->storeSingle($agenda, $uploader, $file);
                $flyers[] = $flyer;
                $writtenPaths = array_merge($writtenPaths, $paths);
            }
        } catch (Throwable $e) {
            $this->cleanupFiles($writtenPaths);
            throw $e;
        }

        return [
            'flyers' => $flyers,
            'writtenPaths' => $writtenPaths,
        ];
    }

    /**
     * @return array{0: AgendaVacancyFlyer, 1: array<int, string>}
     */
    public function storeSingle(Agenda $agenda, User $uploader, UploadedFile $file): array
    {
        $now = Carbon::now('Asia/Makassar')->locale('id');
        $uuid = (string) Str::uuid();
        $year = $now->format('Y');
        $month = $now->format('m');

        $mainPath = "vacancy-flyers/{$year}/{$month}/{$uuid}.jpg";
        $thumbPath = "vacancy-flyers/{$year}/{$month}/thumbs/{$uuid}.jpg";

        $image = $this->manager->read($file->getRealPath());
        $image->scaleDown(width: 1920);

        $width = $image->width();
        $height = $image->height();

        // Quality 85 so fine print and QR codes on flyers remain sharp and legible
        $mainBinary = (string) $image->toJpeg(quality: 85);

        $thumbImage = $this->manager->read($mainBinary);
        $thumbImage->scaleDown(width: 400);
        $thumbBinary = (string) $thumbImage->toJpeg(quality: 80);

        $written = [];

        try {
            Storage::disk('public')->put($mainPath, $mainBinary);
            $written[] = $mainPath;

            Storage::disk('public')->put($thumbPath, $thumbBinary);
            $written[] = $thumbPath;

            $flyer = $agenda->vacancyFlyers()->create([
                'uploaded_by' => $uploader->id,
                'path' => $mainPath,
                'thumbnail_path' => $thumbPath,
                'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'mime_type' => 'image/jpeg',
                'size_bytes' => strlen($mainBinary),
                'width' => $width,
                'height' => $height,
                'uploaded_at' => $now,
            ]);
        } catch (Throwable $e) {
            $this->cleanupFiles($written);
            throw $e;
        }

        return [$flyer, $written];
    }

    public function deleteFlyer(AgendaVacancyFlyer $flyer): void
    {
        $paths = array_filter([$flyer->path, $flyer->thumbnail_path]);
        $flyer->delete();
        $this->cleanupFiles($paths);
    }

    public function deleteAllForAgenda(Agenda $agenda): void
    {
        $paths = [];
        foreach ($agenda->vacancyFlyers()->get() as $flyer) {
            if ($flyer->path) {
                $paths[] = $flyer->path;
            }
            if ($flyer->thumbnail_path) {
                $paths[] = $flyer->thumbnail_path;
            }
        }

        $agenda->vacancyFlyers()->delete();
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
}
