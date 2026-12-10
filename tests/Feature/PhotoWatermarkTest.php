<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\AgendaPhoto;
use App\Models\Category;
use App\Models\User;
use App\Services\PhotoWatermarkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PhotoWatermarkTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create([
            'name' => 'Kegiatan Lainnya',
            'slug' => 'kegiatan-lainnya',
            'form_type' => 'lainnya',
            'color' => 'emerald',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    public function test_photo_upload_resizes_applies_wita_watermark_and_creates_thumbnail(): void
    {
        Storage::fake('public');

        $staff = User::factory()->create(['name' => 'Pegawai Lapangan']);
        $file = UploadedFile::fake()->image('lapangan.jpg', 2400, 1600);

        $beforeUpload = Carbon::now('Asia/Makassar');

        $response = $this->actingAs($staff)->post(route('agendas.store'), [
            'started_at' => $beforeUpload->format('Y-m-d\TH:i'),
            'title' => 'Monitoring Praktik Bengkel Pengelasan Semester Genap Tahun Ini',
            'location' => 'Workshop Las',
            'category_id' => $this->category->id,
            'other' => [
                'description' => 'Pemeriksaan alat keselamatan kerja.',
            ],
            'photos' => [$file],
        ]);

        $agenda = Agenda::first();
        $this->assertNotNull($agenda);
        $response->assertRedirect(route('agendas.show', $agenda));

        $photo = AgendaPhoto::first();
        $this->assertNotNull($photo);
        $this->assertSame(1920, $photo->width);
        $this->assertSame(1280, $photo->height);
        $this->assertSame('image/jpeg', $photo->mime_type);
        $this->assertSame($staff->id, $photo->uploaded_by);
        $this->assertStringContainsString('WITA', $photo->watermark_text);
        $this->assertStringContainsString('Oleh: Pegawai Lapangan', $photo->watermark_text);
        $this->assertLessThanOrEqual(60, abs($photo->uploaded_at->diffInSeconds($beforeUpload)));

        Storage::disk('public')->assertExists($photo->path);
        Storage::disk('public')->assertExists($photo->thumbnail_path);
    }

    public function test_non_image_or_oversized_file_is_rejected(): void
    {
        Storage::fake('public');
        $staff = User::factory()->create();

        $badFile = UploadedFile::fake()->create('dokumen.pdf', 500, 'application/pdf');

        $this->actingAs($staff)->post(route('agendas.store'), [
            'started_at' => Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'title' => 'Agenda Uji',
            'location' => 'Ruang 1',
            'category_id' => $this->category->id,
            'other' => ['description' => 'Deskripsi'],
            'photos' => [$badFile],
        ])->assertSessionHasErrors('photos.0');

        $this->assertDatabaseCount('agendas', 0);
        $this->assertDatabaseCount('agenda_photos', 0);
    }

    public function test_deleting_photo_removes_main_and_thumbnail_files(): void
    {
        Storage::fake('public');
        $staff = User::factory()->create();

        $agenda = Agenda::create([
            'user_id' => $staff->id,
            'category_id' => $this->category->id,
            'title' => 'Kegiatan Foto',
            'location' => 'Aula',
            'started_at' => Carbon::now('Asia/Makassar'),
        ]);

        $file = UploadedFile::fake()->image('kegiatan.png', 1000, 800);

        $this->actingAs($staff)->post(route('agendas.photos.store', $agenda), [
            'photos' => [$file],
        ])->assertRedirect();

        $photo = AgendaPhoto::first();
        $this->assertNotNull($photo);
        Storage::disk('public')->assertExists($photo->path);
        Storage::disk('public')->assertExists($photo->thumbnail_path);

        $this->actingAs($staff)->delete(route('photos.destroy', $photo))->assertRedirect();

        $this->assertDatabaseMissing('agenda_photos', ['id' => $photo->id]);
        Storage::disk('public')->assertMissing($photo->path);
        Storage::disk('public')->assertMissing($photo->thumbnail_path);
    }

    public function test_failed_photo_processing_rolls_back_agenda_with_zero_orphan_files(): void
    {
        Storage::fake('public');
        $staff = User::factory()->create();

        $mockService = $this->createMock(PhotoWatermarkService::class);
        $mockService->expects($this->once())
            ->method('storeMany')
            ->willThrowException(new RuntimeException('Simulasi gagal olah gambar'));
        $mockService->expects($this->once())
            ->method('cleanupFiles');

        $this->app->instance(PhotoWatermarkService::class, $mockService);

        $file = UploadedFile::fake()->image('rusak.jpg', 800, 600);

        $response = $this->actingAs($staff)->post(route('agendas.store'), [
            'started_at' => Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'title' => 'Agenda Gagal Foto',
            'location' => 'Workshop',
            'category_id' => $this->category->id,
            'other' => ['description' => 'Uji rollback'],
            'photos' => [$file],
        ]);

        $response->assertSessionHasErrors('general');
        $this->assertDatabaseCount('agendas', 0);
        $this->assertDatabaseCount('agenda_other_activities', 0);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }
}
