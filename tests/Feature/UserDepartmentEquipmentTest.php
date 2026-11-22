<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\BorrowRequest;
use App\Models\Department;
use App\Models\DepartmentAccount;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\Student;
use App\Models\UserAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Borrowers see and borrow only their own department's equipment, and staff
 * cannot approve a request whose borrower is from another department.
 */
class UserDepartmentEquipmentTest extends TestCase
{
    use RefreshDatabase;

    private Department $nursing;

    private Department $engineering;

    private EquipmentCategory $category;

    private UserAccount $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->nursing = Department::create(['department_name' => 'College of Nursing', 'department_code' => 'CON']);
        $this->engineering = Department::create(['department_name' => 'College of Engineering', 'department_code' => 'COE']);
        $this->category = EquipmentCategory::create(['category_name' => 'Medical Instruments']);

        $this->user = $this->makeUser('student@example.com', $this->nursing->department_id);
    }

    private function makeUser(string $email, ?int $departmentId): UserAccount
    {
        $user = UserAccount::create([
            'email_verified_at' => now(),
            'role' => 'Student',
            'email' => $email,
            'password' => Hash::make('password'),
            'department_id' => $departmentId,
            'status' => 'Active',
        ]);

        Student::create([
            'user_id' => $user->user_id,
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'id_number' => 'ID-' . $user->user_id,
            'year_level' => '3',
            'address' => 'Cebu City',
        ]);

        return $user;
    }

    private function makeEquipment(string $name, Department $department, string $classification = 'Not Expensive'): Equipment
    {
        return Equipment::create([
            'classification' => $classification,
            'name' => $name,
            'brand' => 'Brand',
            'serial_number' => 'EQ-' . uniqid(),
            'image' => '',
            'available_qty' => 1,
            'total_qty' => 1,
            'status' => 'Available',
            'category_id' => $this->category->category_id,
            'department_id' => $department->department_id,
        ]);
    }

    private function borrow(UserAccount $user, Equipment $equipment)
    {
        return $this->actingAs($user, 'user')->postJson(route('user.borrow.store'), [
            'equipment_id' => $equipment->equipment_id,
            'borrow_date' => now()->addDay()->toDateString(),
            'return_date' => now()->addDays(3)->toDateString(),
            'purpose' => 'Laboratory class',
            'instructor_name' => 'Prof. Santos',
        ]);
    }

    /** A request saved before the restriction existed (borrower from another department). */
    private function crossDepartmentRequest(Equipment $equipment): BorrowRequest
    {
        $borrower = $this->makeUser('engineer@example.com', $this->engineering->department_id);

        return BorrowRequest::create([
            'user_id' => $borrower->user_id,
            'equipment_id' => $equipment->equipment_id,
            'quantity' => 1,
            'equipment_classification' => $equipment->classificationLabel(),
            'purpose' => 'Laboratory class',
            'instructor_name' => 'Prof. Santos',
            'date_needed' => now()->addDay()->startOfDay(),
            'borrow_date' => now()->addDay()->startOfDay(),
            'return_date' => now()->addDays(3)->setTime(17, 0),
            'due_date' => now()->addDays(3)->setTime(17, 0),
        ]);
    }

    public function test_equipment_page_lists_only_the_borrowers_department(): void
    {
        $own = $this->makeEquipment('Otoscope', $this->nursing);
        $other = $this->makeEquipment('Oscilloscope', $this->engineering);

        $this->actingAs($this->user, 'user')
            ->get(route('user.equipment'))
            ->assertOk()
            ->assertViewHas('dbEquipment', fn ($list) => $list->pluck('equipment_id')->all() === [$own->equipment_id])
            ->assertViewHas('categoryCounts', ['Medical Instruments' => 1])
            ->assertSee('Otoscope')
            ->assertDontSee('Oscilloscope');
    }

    public function test_borrower_without_a_department_sees_no_equipment(): void
    {
        $this->makeEquipment('Otoscope', $this->nursing);
        $user = $this->makeUser('nodept@example.com', null);

        $this->actingAs($user, 'user')
            ->get(route('user.equipment'))
            ->assertOk()
            ->assertViewHas('dbEquipment', fn ($list) => $list->isEmpty());
    }

    public function test_borrower_can_request_own_department_equipment(): void
    {
        $own = $this->makeEquipment('Otoscope', $this->nursing);

        $this->borrow($this->user, $own)->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('borrow_request', ['user_id' => $this->user->user_id, 'equipment_id' => $own->equipment_id]);
    }

    public function test_borrower_cannot_request_another_departments_equipment(): void
    {
        $other = $this->makeEquipment('Oscilloscope', $this->engineering);

        $this->borrow($this->user, $other)
            ->assertNotFound()
            ->assertJson(['success' => false]);

        $this->assertDatabaseCount('borrow_request', 0);
    }

    public function test_borrower_without_a_department_cannot_request_equipment(): void
    {
        $equipment = $this->makeEquipment('Otoscope', $this->nursing);
        $user = $this->makeUser('nodept@example.com', null);

        $this->borrow($user, $equipment)->assertNotFound();
        $this->assertDatabaseCount('borrow_request', 0);
    }

    public function test_department_cannot_approve_a_cross_department_request_but_can_reject_it(): void
    {
        $equipment = $this->makeEquipment('Otoscope', $this->nursing);
        $borrow = $this->crossDepartmentRequest($equipment);

        $dept = DepartmentAccount::create([
            'full_name' => 'Nursing Head',
            'email' => 'head@example.com',
            'password' => Hash::make('password'),
            'role' => 'Department Head',
            'department_id' => $this->nursing->department_id,
            'status' => 'Active',
        ]);

        $this->actingAs($dept, 'dept')
            ->postJson(route('department.requests.update'), ['request_id' => $borrow->request_id, 'status' => 'Approved'])
            ->assertForbidden();
        $this->assertSame('Pending', $borrow->fresh()->dept_status);

        $this->actingAs($dept, 'dept')
            ->postJson(route('department.requests.update'), [
                'request_id' => $borrow->request_id,
                'status' => 'Rejected',
                'reject_reason' => 'Not from our department.',
            ])
            ->assertOk();
        $this->assertSame('Rejected', $borrow->fresh()->overall_status);
    }

    public function test_admin_cannot_approve_a_cross_department_request(): void
    {
        $equipment = $this->makeEquipment('Ventilator', $this->nursing, Equipment::CLASS_EXPENSIVE);
        $borrow = $this->crossDepartmentRequest($equipment);

        $admin = Admin::create(['name' => 'System Admin', 'username' => 'admin', 'password' => Hash::make('password')]);

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.requests.update'), ['request_id' => $borrow->request_id, 'status' => 'Approved'])
            ->assertForbidden();
        $this->assertSame('Pending', $borrow->fresh()->admin_status);
    }
}
