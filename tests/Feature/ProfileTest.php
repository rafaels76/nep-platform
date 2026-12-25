<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/profile');

        $response
            ->assertOk()
            ->assertSeeVolt('profile.update-profile-information-form')
            ->assertSeeVolt('profile.update-password-form')
            ->assertSeeVolt('profile.delete-user-form');
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Volt::test('profile.update-profile-information-form')
            ->set('name', 'Test User')
            ->set('email', 'test@example.com')
            ->call('updateProfileInformation');

        $component
            ->assertHasNoErrors()
            ->assertNoRedirect();

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Volt::test('profile.update-profile-information-form')
            ->set('name', 'Test User')
            ->set('email', $user->email)
            ->call('updateProfileInformation');

        $component
            ->assertHasNoErrors()
            ->assertNoRedirect();

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Volt::test('profile.delete-user-form')
            ->set('password', 'password')
            ->call('deleteUser');

        $component
            ->assertHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Volt::test('profile.delete-user-form')
            ->set('password', 'wrong-password')
            ->call('deleteUser');

        $component
            ->assertHasErrors('password')
            ->assertNoRedirect();

        $this->assertNotNull($user->fresh());
    }

    public function test_specialist_can_upload_view_and_replace_cv(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['type' => 'specialist']);

        $this->actingAs($user);

        Volt::test('profile.update-profile-information-form')
            ->set('cv', $this->fakePdf('mi-cv.pdf', 20))
            ->call('updateCv')
            ->assertHasNoErrors();

        $user->refresh();

        $this->assertSame('mi-cv.pdf', $user->cv_original_name);
        $this->assertNotNull($user->cv_uploaded_at);
        $this->assertStringEndsWith('.pdf', $user->cv_path);
        Storage::disk('local')->assertExists($user->cv_path);
        $firstPath = $user->cv_path;

        $this->get(route('profile.cv'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=mi-cv.pdf');

        Volt::test('profile.update-profile-information-form')
            ->set('cv', $this->fakePdf('cv-actualizado.pdf', 25))
            ->call('updateCv')
            ->assertHasNoErrors();

        $user->refresh();

        $this->assertSame('cv-actualizado.pdf', $user->cv_original_name);
        $this->assertNotSame($firstPath, $user->cv_path);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($user->cv_path);

        $this->get(route('profile.cv'))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename=cv-actualizado.pdf');
    }

    public function test_cv_upload_only_accepts_pdf_files(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['type' => 'specialist']);

        $this->actingAs($user);

        Volt::test('profile.update-profile-information-form')
            ->set('cv', UploadedFile::fake()->createWithContent('notas.txt', 'Texto plano'))
            ->call('updateCv')
            ->assertHasErrors('cv');

        Volt::test('profile.update-profile-information-form')
            ->set('cv', UploadedFile::fake()->create('falso.pdf', 10, 'text/plain'))
            ->call('updateCv')
            ->assertHasErrors('cv');

        $this->assertNull($user->refresh()->cv_path);
    }

    public function test_cv_upload_rejects_files_larger_than_ten_megabytes(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['type' => 'specialist']);

        $this->actingAs($user);

        Volt::test('profile.update-profile-information-form')
            ->set('cv', $this->fakePdf('cv-grande.pdf', 10241))
            ->call('updateCv')
            ->assertHasErrors('cv');

        $this->assertNull($user->refresh()->cv_path);
    }

    public function test_cv_is_not_available_for_non_specialists(): void
    {
        Storage::fake('local');

        $user = User::factory()->create([
            'type' => 'company_user',
            'cv_path' => 'users/1/cv/antiguo.pdf',
            'cv_original_name' => 'antiguo.pdf',
        ]);

        $this->actingAs($user);

        $this->get('/profile')
            ->assertOk()
            ->assertDontSee('Curriculum vitae (CV)')
            ->assertDontSee(route('profile.cv'));

        $this->get(route('profile.cv'))->assertNotFound();

        Volt::test('profile.update-profile-information-form')
            ->set('cv', $this->fakePdf())
            ->call('updateCv')
            ->assertForbidden();

        $this->assertSame('users/1/cv/antiguo.pdf', $user->refresh()->cv_path);
    }

    public function test_cv_route_requires_authentication_and_existing_file(): void
    {
        $this->get(route('profile.cv'))->assertRedirect(route('login'));

        Storage::fake('local');

        $user = User::factory()->create([
            'type' => 'specialist',
            'cv_path' => 'users/1/cv/cv.pdf',
            'cv_original_name' => 'cv.pdf',
        ]);

        $this->actingAs($user)->get(route('profile.cv'))->assertNotFound();
    }

    private function fakePdf(string $name = 'cv.pdf', int $kilobytes = 10): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            "%PDF-1.4\n".str_repeat('a', $kilobytes * 1024)
        );
    }
}
