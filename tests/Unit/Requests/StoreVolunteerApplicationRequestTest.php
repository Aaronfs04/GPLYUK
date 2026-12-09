<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Volunteer\StoreVolunteerApplicationRequest;
use App\Models\Division;
use App\Models\Role;
use App\Models\User;
use App\Models\VolunteerApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreVolunteerApplicationRequestTest extends TestCase
{
    use RefreshDatabase;

    protected User $pendingUser;
    protected Division $division;

    protected function setUp(): void
    {
        parent::setUp();

        $rolePending = Role::firstOrCreate(['slug' => 'pending'], ['name' => 'Pending']);

        $this->division = Division::firstOrCreate(
            ['slug' => 'acara'],
            ['name' => 'Divisi Acara']
        );

        $this->pendingUser = User::factory()->create([
            'role_id' => $rolePending->id,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    public function test_validation_passes_with_valid_payload(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('cv-fulan.pdf', 1024, 'application/pdf');

        $request = new StoreVolunteerApplicationRequest();
        $request->setUserResolver(fn () => $this->pendingUser);

        $validator = Validator::make([
            'division_choice_id' => $this->division->id,
            'cv_file' => $file,
        ], $request->rules(), $request->messages());

        $request->withValidator($validator);

        $this->assertFalse($validator->fails());
    }

    public function test_validation_fails_if_division_is_missing_or_invalid(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('cv.pdf', 500, 'application/pdf');

        $request = new StoreVolunteerApplicationRequest();
        $request->setUserResolver(fn () => $this->pendingUser);

        $validator = Validator::make([
            'division_choice_id' => 99999,
            'cv_file' => $file,
        ], $request->rules(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('division_choice_id', $validator->errors()->toArray());
    }

    public function test_validation_fails_if_cv_file_exceeds_3mb(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('cv-besar.pdf', 3073, 'application/pdf');

        $request = new StoreVolunteerApplicationRequest();
        $request->setUserResolver(fn () => $this->pendingUser);

        $validator = Validator::make([
            'division_choice_id' => $this->division->id,
            'cv_file' => $file,
        ], $request->rules(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('cv_file', $validator->errors()->toArray());
    }

    public function test_validation_fails_if_cv_file_has_disallowed_mime(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('script.sh', 500, 'text/x-shellscript');

        $request = new StoreVolunteerApplicationRequest();
        $request->setUserResolver(fn () => $this->pendingUser);

        $validator = Validator::make([
            'division_choice_id' => $this->division->id,
            'cv_file' => $file,
        ], $request->rules(), $request->messages());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('cv_file', $validator->errors()->toArray());
    }

    public function test_validation_fails_if_user_already_has_pending_application(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('cv.pdf', 500, 'application/pdf');

        VolunteerApplication::create([
            'user_id' => $this->pendingUser->id,
            'division_choice_id' => $this->division->id,
            'cv_path' => 'cvs/applications/dummy.pdf',
            'cv_original_name' => 'dummy.pdf',
            'status' => 'pending',
        ]);

        $request = new StoreVolunteerApplicationRequest();
        $request->setUserResolver(fn () => $this->pendingUser);

        $validator = Validator::make([
            'division_choice_id' => $this->division->id,
            'cv_file' => $file,
        ], $request->rules(), $request->messages());

        $request->withValidator($validator);

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('sedang dalam peninjauan admin', $validator->errors()->first('cv_file'));
    }
}
