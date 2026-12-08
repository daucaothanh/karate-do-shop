<?php

namespace Tests\Feature;

use App\Mail\EmployeeWelcomeMail;
use App\Models\CaLamViec;
use App\Models\NguoiDung;
use App\Models\QuyenHan;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmployeeWelcomeMailTest extends TestCase
{
    use RefreshDatabase;

    private array $uploadedAvatarPaths = [];
    private bool $avatarDirectoryExisted;

    protected function setUp(): void
    {
        parent::setUp();

        (require database_path('migrations/tao_bang_ca_lam_va_cham_cong.php'))->up();
        (require database_path('migrations/them_ca_mac_dinh_cho_nguoi_dung.php'))->up();

        $this->avatarDirectoryExisted = File::isDirectory(public_path('uploads/avatars'));
    }

    protected function tearDown(): void
    {
        foreach ($this->uploadedAvatarPaths as $path) {
            File::delete(public_path($path));
        }

        $avatarDirectory = public_path('uploads/avatars');
        if (!$this->avatarDirectoryExisted && File::isDirectory($avatarDirectory) && count(File::files($avatarDirectory)) === 0) {
            rmdir($avatarDirectory);
        }

        parent::tearDown();
    }

    public function test_creating_an_active_staff_account_sends_a_welcome_email_with_its_credentials_and_permissions()
    {
        Mail::fake();
        $adminRole = VaiTro::create(['name' => 'admin']);
        $staffRole = VaiTro::create(['name' => 'staff']);
        $staffRole->permissions()->attach(
            QuyenHan::create(['name' => 'manage_products'])->id
        );
        $admin = NguoiDung::create([
            'name' => 'Shop Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('admin-password'),
            'role_id' => $adminRole->id,
            'status' => 'active',
        ]);
        $adminSession = str_repeat('a', 32);

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.users.store', ['admin_session' => $adminSession]), [
                'name' => 'New Staff',
                'email' => 'staff@example.test',
                'password' => 'temporary-password',
                'role_id' => $staffRole->id,
                'status' => 'active',
            ] + $this->completeStaffDetails());

        $staff = NguoiDung::where('email', 'staff@example.test')->firstOrFail();
        $this->uploadedAvatarPaths[] = $staff->avatar;

        $response
            ->assertRedirect(route('admin.users.index', ['admin_session' => $adminSession]))
            ->assertSessionHas('success', 'Đã tạo tài khoản nhân viên thành công và gửi email chào mừng cùng thông tin đăng nhập đến nhân viên.');

        $this->assertTrue(Hash::check('temporary-password', $staff->password));

        Mail::assertSent(EmployeeWelcomeMail::class, function (EmployeeWelcomeMail $mail) use ($staff) {
            return $mail->hasTo($staff->email)
                && $mail->temporaryPassword === 'temporary-password'
                && $mail->user->role->permissions->contains('name', 'manage_products');
        });
    }

    public function test_creating_a_non_active_staff_account_does_not_send_a_login_email()
    {
        Mail::fake();
        $adminRole = VaiTro::create(['name' => 'admin']);
        $staffRole = VaiTro::create(['name' => 'staff']);
        $admin = NguoiDung::create([
            'name' => 'Shop Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('admin-password'),
            'role_id' => $adminRole->id,
            'status' => 'active',
        ]);
        $adminSession = str_repeat('a', 32);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.users.store', ['admin_session' => $adminSession]), [
                'name' => 'Pending Staff',
                'email' => 'pending@example.test',
                'password' => 'temporary-password',
                'role_id' => $staffRole->id,
                'status' => 'pending',
            ] + $this->completeStaffDetails())
            ->assertRedirect(route('admin.users.index', ['admin_session' => $adminSession]));

        $staff = NguoiDung::where('email', 'pending@example.test')->firstOrFail();
        $this->uploadedAvatarPaths[] = $staff->avatar;

        Mail::assertNothingSent();
    }

    public function test_staff_account_cannot_be_created_without_all_required_details()
    {
        $adminRole = VaiTro::create(['name' => 'admin']);
        $staffRole = VaiTro::create(['name' => 'staff']);
        $admin = NguoiDung::create([
            'name' => 'Shop Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('admin-password'),
            'role_id' => $adminRole->id,
            'status' => 'active',
        ]);
        $adminSession = str_repeat('a', 32);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.users.create', ['admin_session' => $adminSession]))
            ->post(route('admin.users.store', ['admin_session' => $adminSession]), [
                'name' => 'Incomplete Staff',
                'email' => 'incomplete@example.test',
                'password' => 'temporary-password',
                'role_id' => $staffRole->id,
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.users.create', ['admin_session' => $adminSession]))
            ->assertSessionHasErrors(['phone_number', 'address', 'default_shift_id', 'avatar']);

        $this->assertDatabaseMissing('users', ['email' => 'incomplete@example.test']);
    }

    private function completeStaffDetails(): array
    {
        return [
            'phone_number' => '0901234567',
            'address' => '123 Karate Street',
            'default_shift_id' => CaLamViec::query()->value('id'),
            'avatar' => UploadedFile::fake()->createWithContent(
                'avatar.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/rXcAAAAASUVORK5CYII=')
            ),
        ];
    }
}
