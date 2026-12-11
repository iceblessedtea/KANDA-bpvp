<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\AgendaDocument;
use App\Models\Category;
use App\Models\User;
use App\Services\AgendaDocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class AgendaDocumentTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create([
            'name' => 'Rapat',
            'slug' => 'rapat',
            'form_type' => 'rapat',
            'color' => 'blue',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    public function test_agenda_creation_stores_attached_documents_and_displays_on_detail_and_dashboard(): void
    {
        Storage::fake('local');

        $staff = User::factory()->create(['name' => 'Staf Administrasi']);
        $pdf = UploadedFile::fake()->create('Undangan Rapat.pdf', 250, 'application/pdf');
        $txt = UploadedFile::fake()->create('catatan-ringkas.txt', 12, 'text/plain');

        $now = Carbon::now('Asia/Makassar');

        $response = $this->actingAs($staff)->post(route('agendas.store'), [
            'started_at' => $now->format('Y-m-d\TH:i'),
            'title' => 'Rapat Persiapan Sertifikasi',
            'location' => 'Ruang Rapat Utama',
            'category_id' => $this->category->id,
            'meeting' => [
                'chairperson' => 'Kepala Balai',
                'participants' => 'Tim Penyelenggara',
                'discussion' => 'Pembahasan jadwal dan dokumen pendukung.',
            ],
            'documents' => [$pdf, $txt],
        ]);

        $agenda = Agenda::first();
        $this->assertNotNull($agenda);
        $response->assertRedirect(route('agendas.show', $agenda));

        $this->assertDatabaseCount('agenda_documents', 2);

        $docs = $agenda->documents()->get();
        $this->assertSame('Undangan Rapat.pdf', $docs[0]->original_name);
        $this->assertSame('pdf', $docs[0]->extension);
        $this->assertSame($staff->id, $docs[0]->uploaded_by);
        Storage::disk('local')->assertExists($docs[0]->path);
        Storage::disk('local')->assertExists($docs[1]->path);

        // Detail page renders both documents and PDF preview button
        $detail = $this->actingAs($staff)->get(route('agendas.show', $agenda));
        $detail->assertOk();
        $detail->assertSee('Undangan Rapat.pdf');
        $detail->assertSee('catatan-ringkas.txt');
        $detail->assertSee('Lihat PDF');

        // Dashboard shows document count badge
        $dashboard = $this->actingAs($staff)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('2 dokumen');
    }

    public function test_document_download_preview_and_policy_authorization(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['role' => 'staff']);
        $otherStaff = User::factory()->create(['role' => 'staff']);
        $admin = User::factory()->admin()->create();

        $agenda = Agenda::create([
            'user_id' => $owner->id,
            'category_id' => $this->category->id,
            'title' => 'Rapat Evaluasi',
            'location' => 'Ruang 2',
            'started_at' => Carbon::now('Asia/Makassar'),
        ]);

        $pdf = UploadedFile::fake()->create('Notulensi Final.pdf', 120, 'application/pdf');

        $this->actingAs($owner)->post(route('agendas.documents.store', $agenda), [
            'documents' => [$pdf],
        ])->assertRedirect();

        $doc = AgendaDocument::first();
        $this->assertNotNull($doc);

        // Owner can download and preview PDF
        $downloadRes = $this->actingAs($owner)->get(route('documents.download', $doc));
        $downloadRes->assertOk();
        $downloadRes->assertHeader('content-disposition');

        $previewRes = $this->actingAs($owner)->get(route('documents.download', ['document' => $doc, 'preview' => 1]));
        $previewRes->assertOk();
        $previewRes->assertHeader('content-type', 'application/pdf');

        // Admin can also download
        $this->actingAs($admin)->get(route('documents.download', $doc))->assertOk();

        // Other staff is forbidden from downloading, uploading, or deleting
        $this->actingAs($otherStaff)->get(route('documents.download', $doc))->assertForbidden();
        $this->actingAs($otherStaff)->post(route('agendas.documents.store', $agenda), [
            'documents' => [UploadedFile::fake()->create('susup.pdf', 50, 'application/pdf')],
        ])->assertForbidden();
        $this->actingAs($otherStaff)->delete(route('documents.destroy', $doc))->assertForbidden();
    }

    public function test_disallowed_document_type_or_exceeding_quota_is_rejected(): void
    {
        Storage::fake('local');

        $staff = User::factory()->create();

        $badFile = UploadedFile::fake()->create('script.php', 10, 'application/x-httpd-php');

        $this->actingAs($staff)->post(route('agendas.store'), [
            'started_at' => Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'title' => 'Agenda Uji Validasi',
            'location' => 'Ruang 1',
            'category_id' => $this->category->id,
            'meeting' => [
                'chairperson' => 'Ketua',
                'participants' => 'Tim',
                'discussion' => 'Pembahasan',
            ],
            'documents' => [$badFile],
        ])->assertSessionHasErrors('documents.0');

        $this->assertDatabaseCount('agendas', 0);
        $this->assertDatabaseCount('agenda_documents', 0);

        // Quota limit (10 total per agenda)
        $agenda = Agenda::create([
            'user_id' => $staff->id,
            'category_id' => $this->category->id,
            'title' => 'Agenda Kuota Penuh',
            'location' => 'Ruang 1',
            'started_at' => Carbon::now('Asia/Makassar'),
        ]);

        for ($i = 1; $i <= 10; $i++) {
            $agenda->documents()->create([
                'uploaded_by' => $staff->id,
                'path' => "agenda-documents/2026/12/doc-{$i}.pdf",
                'original_name' => "doc-{$i}.pdf",
                'extension' => 'pdf',
                'mime_type' => 'application/pdf',
                'size_bytes' => 1024,
                'uploaded_at' => Carbon::now('Asia/Makassar'),
            ]);
        }

        $this->actingAs($staff)->post(route('agendas.documents.store', $agenda), [
            'documents' => [UploadedFile::fake()->create('extra.pdf', 20, 'application/pdf')],
        ])->assertSessionHasErrors('documents');
    }

    public function test_deleting_document_removes_file_and_record(): void
    {
        Storage::fake('local');

        $staff = User::factory()->create();
        $agenda = Agenda::create([
            'user_id' => $staff->id,
            'category_id' => $this->category->id,
            'title' => 'Agenda Hapus Dokumen',
            'location' => 'Ruang 3',
            'started_at' => Carbon::now('Asia/Makassar'),
        ]);

        $file = UploadedFile::fake()->create('daftar-hadir.csv', 15, 'text/csv');

        $this->actingAs($staff)->post(route('agendas.documents.store', $agenda), [
            'documents' => [$file],
        ])->assertRedirect();

        $doc = AgendaDocument::first();
        $this->assertNotNull($doc);
        Storage::disk('local')->assertExists($doc->path);

        $this->actingAs($staff)->delete(route('documents.destroy', $doc))->assertRedirect();

        $this->assertDatabaseMissing('agenda_documents', ['id' => $doc->id]);
        Storage::disk('local')->assertMissing($doc->path);
    }

    public function test_failed_document_storage_rolls_back_agenda_with_zero_orphan_files(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $staff = User::factory()->create();

        $mockService = $this->createMock(AgendaDocumentService::class);
        $mockService->expects($this->once())
            ->method('storeMany')
            ->willThrowException(new RuntimeException('Simulasi gagal simpan dokumen'));
        $mockService->expects($this->once())
            ->method('cleanupFiles');

        $this->app->instance(AgendaDocumentService::class, $mockService);

        $response = $this->actingAs($staff)->post(route('agendas.store'), [
            'started_at' => Carbon::now('Asia/Makassar')->format('Y-m-d\TH:i'),
            'title' => 'Agenda Rollback Dokumen',
            'location' => 'Ruang Rapat',
            'category_id' => $this->category->id,
            'meeting' => [
                'chairperson' => 'Pimpinan',
                'participants' => 'Peserta',
                'discussion' => 'Uji rollback',
            ],
            'photos' => [UploadedFile::fake()->image('foto.jpg', 800, 600)],
            'documents' => [UploadedFile::fake()->create('lampiran.pdf', 50, 'application/pdf')],
        ]);

        $response->assertSessionHasErrors('general');
        $this->assertDatabaseCount('agendas', 0);
        $this->assertDatabaseCount('agenda_photos', 0);
        $this->assertDatabaseCount('agenda_documents', 0);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }
}
