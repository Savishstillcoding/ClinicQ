<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The admin page: add nurses and receptionists, take their access away.
 */
class StaffAccountsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Dra. Santos']);
    }

    private function addStaff(array $overrides = [])
    {
        return $this->actingAs($this->admin)->post(route('admin.staff.store'), $overrides + [
            'name' => 'Nurse Joy',
            'email' => 'joy@clinic.test',
            'role' => 'staff',
            'password' => 'first-password',
        ]);
    }

    public function test_admin_page_lists_staff_but_not_patients(): void
    {
        User::factory()->staff()->create(['name' => 'Nurse Joy']);
        User::factory()->create(['name' => 'Juan Patient']);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dra. Santos')
            ->assertSee('Nurse Joy')
            ->assertDontSee('Juan Patient')
            ->assertSee('Monday to Friday');
    }

    public function test_admin_adds_a_staff_member_who_can_log_in_and_open_the_line(): void
    {
        $this->addStaff()
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('status');

        $joy = User::where('email', 'joy@clinic.test')->firstOrFail();
        $this->assertSame(Role::Staff, $joy->role);
        $this->assertTrue(Hash::check('first-password', $joy->password));

        auth()->logout();
        $this->post(route('login'), ['email' => 'joy@clinic.test', 'password' => 'first-password'])
            ->assertRedirect(route('staff.dashboard'));
    }

    public function test_admin_can_add_another_admin(): void
    {
        $this->addStaff(['role' => 'admin']);

        $this->assertSame(Role::Admin, User::where('email', 'joy@clinic.test')->value('role'));
    }

    public function test_the_form_cannot_make_patients_or_unknown_roles(): void
    {
        $this->addStaff(['role' => 'patient'])->assertSessionHasErrors('role');
        $this->addStaff(['role' => 'superuser'])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'joy@clinic.test']);
    }

    public function test_an_email_that_already_has_an_account_is_refused(): void
    {
        User::factory()->create(['email' => 'joy@clinic.test']);

        $this->addStaff()->assertSessionHasErrors('email');
        $this->assertSame(1, User::where('email', 'joy@clinic.test')->count());
    }

    public function test_first_password_must_be_at_least_8_characters(): void
    {
        $this->addStaff(['password' => 'short'])->assertSessionHasErrors('password');
    }

    public function test_remove_takes_away_staff_access_but_keeps_the_account(): void
    {
        $joy = User::factory()->staff()->create();

        $this->actingAs($this->admin)->post(route('admin.staff.remove', $joy))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('status');

        $this->assertSame(Role::Patient, $joy->fresh()->role);
        $this->actingAs($joy->fresh())->get(route('staff.dashboard'))->assertForbidden();
    }

    public function test_admin_cannot_remove_themselves(): void
    {
        $this->actingAs($this->admin)->post(route('admin.staff.remove', $this->admin))
            ->assertSessionHas('error');

        $this->assertSame(Role::Admin, $this->admin->fresh()->role);
    }

    public function test_staff_and_patients_cannot_add_or_remove_staff(): void
    {
        $staff = User::factory()->staff()->create();
        $patient = User::factory()->create();

        $this->actingAs($staff)->post(route('admin.staff.store'), ['name' => 'X', 'email' => 'x@clinic.test', 'role' => 'admin', 'password' => 'long-enough'])
            ->assertForbidden();
        $this->actingAs($patient)->post(route('admin.staff.remove', $staff))->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'x@clinic.test']);
        $this->assertSame(Role::Staff, $staff->fresh()->role);
    }
}
