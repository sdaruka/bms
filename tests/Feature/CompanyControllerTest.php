<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Holiday;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyControllerTest extends TestCase
{
    use RefreshDatabase;

    private function company(string $name): Company
    {
        return Company::create([
            'name' => $name,
            'is_active' => true,
            'attendance_check_in' => '09:00',
            'attendance_check_out' => '18:00',
            'weekends' => 'Sunday',
        ]);
    }

    private function user(Company $company, string $role = 'admin'): User
    {
        $user = User::create([
            'name' => ucfirst($role) . ' User',
            'email' => fake()->unique()->safeEmail(),
            'password' => bcrypt('password'),
            'role' => $role,
            'is_active' => true,
            'company_id' => $company->id,
        ]);

        $user->companies()->attach($company->id, ['role' => $role]);

        return $user;
    }

    public function test_admin_can_update_company_and_staff_settings(): void
    {
        $company = $this->company('Original Company');
        $admin = $this->user($company);
        $staff = $this->user($company, 'staff');

        $response = $this->actingAs($admin)->put('/company/settings', [
            'name' => 'Updated Company',
            'attendance_check_in' => '10:00',
            'attendance_check_out' => '19:00',
            'weekends' => ['Saturday', 'Sunday'],
            'overtime_multiplier' => '1.50',
            'active_tab' => 'attendance',
            'staff' => [
                $staff->id => [
                    'check_in' => '11:00',
                    'check_out' => '20:00',
                    'weekends' => ['Sunday'],
                ],
            ],
        ]);

        $response->assertRedirect(route('company.edit', ['tab' => 'attendance']));
        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'Updated Company',
            'weekends' => 'Saturday,Sunday',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'attendance_check_in' => '11:00',
            'attendance_check_out' => '20:00',
            'weekends' => 'Sunday',
        ]);
    }

    public function test_holiday_deletion_is_limited_to_the_current_company(): void
    {
        $companyA = $this->company('Company A');
        $companyB = $this->company('Company B');
        $admin = $this->user($companyA);
        $holidayB = Holiday::create([
            'company_id' => $companyB->id,
            'date' => '2026-12-25',
            'name' => 'Company B Holiday',
        ]);

        $response = $this->actingAs($admin)->put('/company/settings', [
            'active_tab' => 'holidays',
            'delete_holiday' => $holidayB->id,
        ]);

        $response->assertRedirect(route('company.edit', ['tab' => 'holidays']));
        $this->assertDatabaseHas('holidays', ['id' => $holidayB->id]);
    }

    public function test_staff_settings_cannot_update_users_from_another_company(): void
    {
        $companyA = $this->company('Company A');
        $companyB = $this->company('Company B');
        $admin = $this->user($companyA);
        $staffB = $this->user($companyB, 'staff');

        $this->actingAs($admin)->put('/company/settings', [
            'active_tab' => 'attendance',
            'staff' => [
                $staffB->id => [
                    'check_in' => '11:00',
                    'check_out' => '20:00',
                    'weekends' => ['Sunday'],
                ],
            ],
        ])->assertRedirect(route('company.edit', ['tab' => 'attendance']));

        $this->assertDatabaseHas('users', [
            'id' => $staffB->id,
            'attendance_check_in' => null,
            'attendance_check_out' => null,
        ]);
    }

    public function test_general_settings_update_does_not_clear_weekends(): void
    {
        $company = $this->company('Company A');
        $admin = $this->user($company);

        $this->actingAs($admin)->put('/company/settings', [
            'name' => 'Renamed Company',
            'active_tab' => 'general',
        ])->assertRedirect(route('company.edit', ['tab' => 'general']));

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'weekends' => 'Sunday',
        ]);
    }

    public function test_user_can_switch_to_a_member_company_and_sync_role(): void
    {
        $companyA = $this->company('Company A');
        $companyB = $this->company('Company B');
        $user = $this->user($companyA, 'staff');
        $user->companies()->attach($companyB->id, ['role' => 'admin']);

        $this->actingAs($user)->post('/company/switch/' . $companyB->id)
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'company_id' => $companyB->id,
            'role' => 'admin',
        ]);
    }

    public function test_user_cannot_switch_to_a_suspended_company(): void
    {
        $companyA = $this->company('Company A');
        $companyB = $this->company('Company B');
        $companyB->update(['is_active' => false]);
        $user = $this->user($companyA, 'staff');
        $user->companies()->attach($companyB->id, ['role' => 'admin']);

        $this->actingAs($user)->post('/company/switch/' . $companyB->id)
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'company_id' => $companyA->id,
        ]);
    }
}
