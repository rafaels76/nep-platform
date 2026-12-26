<?php

namespace Tests\Feature\Cases;

use App\Enums\CaseStatus;
use App\Livewire\Cases\Show;
use App\Models\Company;
use App\Models\OperationalCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\CreatesCompanyContext;
use Tests\TestCase;

class CaseAttachmentTest extends TestCase
{
    use CreatesCompanyContext, RefreshDatabase;

    private Company $company;

    private User $companyUser;

    private User $freelancer;

    private OperationalCase $case;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->company = $this->provisionCompany('Empresa Alfa');
        $this->companyUser = $this->companyUser($this->company, 'empresa');
        $this->freelancer = $this->companyUser($this->company, 'freelancer', ['type' => 'specialist']);

        $this->case = OperationalCase::create([
            'company_id' => $this->company->id,
            'title' => 'Diagnóstico ISO 9001',
            'description' => 'Revisión inicial del sistema de calidad.',
            'type' => 'calidad',
            'status' => CaseStatus::EnEjecucion->value,
            'created_by' => $this->companyUser->id,
            'assigned_to' => $this->freelancer->id,
        ]);
    }

    public function test_freelancer_can_upload_and_company_can_download_case_attachment(): void
    {
        $this->activateCompany($this->freelancer, $this->company);

        Livewire::actingAs($this->freelancer)
            ->test(Show::class, ['caseId' => $this->case->id])
            ->set('attachments', [UploadedFile::fake()->create('informe.pdf', 120, 'application/pdf')])
            ->call('uploadAttachments')
            ->assertHasNoErrors();

        $attachment = $this->case->attachments()->firstOrFail();

        $this->assertSame('informe.pdf', $attachment->original_name);
        $this->assertSame($this->freelancer->id, $attachment->uploaded_by);
        Storage::disk('local')->assertExists($attachment->path);

        $this->activateCompany($this->companyUser, $this->company);

        $this->actingAs($this->companyUser)
            ->withSession($this->sessionFor($this->company))
            ->get(route('casos.adjuntos', ['case' => $this->case, 'attachment' => $attachment]))
            ->assertOk()
            ->assertDownload('informe.pdf');

        $this->assertStringContainsString(
            'Archivo adjuntado',
            $this->get('/casos/'.$this->case->id)->assertOk()->getContent()
        );
    }

    public function test_attachment_extension_and_count_are_validated(): void
    {
        $this->activateCompany($this->freelancer, $this->company);

        Livewire::actingAs($this->freelancer)
            ->test(Show::class, ['caseId' => $this->case->id])
            ->set('attachments', [UploadedFile::fake()->create('script.exe', 10)])
            ->call('uploadAttachments')
            ->assertHasErrors(['attachments.0']);

        Livewire::actingAs($this->freelancer)
            ->test(Show::class, ['caseId' => $this->case->id])
            ->set('attachments', array_map(
                fn (int $i) => UploadedFile::fake()->create('documento-'.$i.'.pdf', 20, 'application/pdf'),
                range(1, 6)
            ))
            ->call('uploadAttachments')
            ->assertHasErrors(['attachments']);

        $this->assertDatabaseCount('case_attachments', 0);
    }

    public function test_closed_case_cannot_receive_attachments(): void
    {
        $this->case->update(['status' => CaseStatus::Cerrado->value]);

        $this->activateCompany($this->freelancer, $this->company);

        Livewire::actingAs($this->freelancer)
            ->test(Show::class, ['caseId' => $this->case->id])
            ->set('attachments', [UploadedFile::fake()->create('informe.pdf', 120, 'application/pdf')])
            ->call('uploadAttachments')
            ->assertForbidden();

        $this->assertDatabaseCount('case_attachments', 0);
    }

    public function test_company_and_assignee_isolation_on_download(): void
    {
        $attachment = $this->case->attachments()->create([
            'uploaded_by' => $this->freelancer->id,
            'original_name' => 'privado.pdf',
            'path' => 'case-attachments/'.$this->case->id.'/privado.pdf',
            'mime_type' => 'application/pdf',
            'size' => 9,
        ]);

        $this->get(route('casos.adjuntos', ['case' => $this->case, 'attachment' => $attachment]))
            ->assertRedirect('/login');

        $otherCompany = $this->provisionCompany('Empresa Beta');
        $otherUser = $this->companyUser($otherCompany, 'empresa');
        $this->activateCompany($otherUser, $otherCompany);

        $this->actingAs($otherUser)
            ->withSession($this->sessionFor($otherCompany))
            ->get(route('casos.adjuntos', ['case' => $this->case, 'attachment' => $attachment]))
            ->assertNotFound();

        $unassignedFreelancer = $this->companyUser($this->company, 'freelancer', ['type' => 'specialist']);
        $this->activateCompany($unassignedFreelancer, $this->company);

        $this->actingAs($unassignedFreelancer)
            ->withSession($this->sessionFor($this->company))
            ->get(route('casos.adjuntos', ['case' => $this->case, 'attachment' => $attachment]))
            ->assertNotFound();
    }

    public function test_uploader_can_delete_attachment_and_history_records_it(): void
    {
        $this->activateCompany($this->freelancer, $this->company);

        $component = Livewire::actingAs($this->freelancer)
            ->test(Show::class, ['caseId' => $this->case->id])
            ->set('attachments', [UploadedFile::fake()->create('borrador.pdf', 50, 'application/pdf')])
            ->call('uploadAttachments')
            ->assertHasNoErrors();

        $attachment = $this->case->attachments()->firstOrFail();

        $component->call('removeAttachment', $attachment->id)
            ->assertHasNoErrors();

        $this->assertDatabaseCount('case_attachments', 0);
        Storage::disk('local')->assertMissing($attachment->path);

        $this->assertStringContainsString(
            'Archivo eliminado',
            $this->get('/casos/'.$this->case->id)->assertOk()->getContent()
        );
    }

    public function test_other_company_user_cannot_delete_attachment(): void
    {
        $attachment = $this->case->attachments()->create([
            'uploaded_by' => $this->freelancer->id,
            'original_name' => 'informe.pdf',
            'path' => 'case-attachments/'.$this->case->id.'/informe.pdf',
            'mime_type' => 'application/pdf',
            'size' => 9,
        ]);

        $this->activateCompany($this->companyUser, $this->company);

        Livewire::actingAs($this->companyUser)
            ->test(Show::class, ['caseId' => $this->case->id])
            ->call('removeAttachment', $attachment->id)
            ->assertForbidden();

        $this->assertDatabaseHas('case_attachments', ['id' => $attachment->id]);
    }
}
