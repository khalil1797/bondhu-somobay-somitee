<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\AuditLog;
use App\Models\FundTransaction;
use App\Models\Member;
use App\Models\MonthlyDue;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\DueService;
use Database\Seeders\PaymentMethodSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SmartSamityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Member $memberA;
    private Member $memberB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        $this->seed(PaymentMethodSeeder::class);

        $this->admin = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@test.local',
            'phone' => '01700000000',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'password' => Hash::make('secret123'),
        ]);

        $userA = User::query()->create([
            'name' => 'Member One',
            'email' => 'm1@test.local',
            'phone' => '01711111111',
            'role' => User::ROLE_MEMBER,
            'is_active' => true,
            'password' => Hash::make('secret123'),
        ]);

        $this->memberA = Member::query()->create([
            'user_id' => $userA->id,
            'member_code' => 'BSS-001',
            'full_name' => 'Member One',
            'father_name' => 'Father One',
            'mobile' => '01711111111',
            'whatsapp_number' => '8801711111111',
            'email' => 'm1@test.local',
            'address' => 'Dhaka',
            'joining_date' => '2026-01-01',
            'monthly_deposit_amount' => 1000,
            'status' => Member::STATUS_ACTIVE,
            'credentials_claimed_at' => now(),
        ]);

        $userB = User::query()->create([
            'name' => 'Member Two',
            'email' => 'm2@test.local',
            'phone' => '01722222222',
            'role' => User::ROLE_MEMBER,
            'is_active' => true,
            'password' => Hash::make('secret123'),
        ]);

        $this->memberB = Member::query()->create([
            'user_id' => $userB->id,
            'member_code' => 'BSS-002',
            'full_name' => 'Member Two',
            'father_name' => 'Father Two',
            'mobile' => '01722222222',
            'whatsapp_number' => '8801722222222',
            'email' => 'm2@test.local',
            'address' => 'Dhaka',
            'joining_date' => '2026-01-01',
            'monthly_deposit_amount' => 2000,
            'status' => Member::STATUS_ACTIVE,
            'credentials_claimed_at' => now(),
        ]);
    }

    public function test_role_based_access_and_member_code_login(): void
    {
        // Login page separates Admin & Member options and does not expose admin credentials
        $this->get('/login')
            ->assertOk()
            ->assertSee('Member Login')
            ->assertSee('Admin Login')
            ->assertDontSee('Admin@12345')
            ->assertDontSee('admin@bondhusomity.org');

        // Member cannot sign in via Admin tab
        $this->post('/login', [
            'login' => 'BSS-001',
            'password' => 'secret123',
            'login_role' => 'admin',
        ])->assertSessionHasErrors('login');

        // Admin cannot sign in via Member tab
        $this->post('/login', [
            'login' => 'admin@test.local',
            'password' => 'secret123',
            'login_role' => 'member',
        ])->assertSessionHasErrors('login');

        // Member signs in via Member tab using Member ID
        $this->post('/login', [
            'login' => 'BSS -001',
            'password' => 'secret123',
            'login_role' => 'member',
        ])->assertRedirect(route('member.dashboard'));

        $this->get('/admin/dashboard')->assertForbidden();
        $this->get('/member/dashboard')->assertOk();
    }

    public function test_member_self_activation_adds_mobile_creates_password_and_configures_bondhu_payment_methods(): void
    {
        $unclaimed = Member::query()->create([
            'user_id' => null,
            'member_code' => 'BSS-011',
            'full_name' => 'New Member',
            'father_name' => 'Father Name',
            'address' => 'Dhaka',
            'joining_date' => '2026-11-01',
            'monthly_deposit_amount' => 1500,
            'status' => Member::STATUS_ACTIVE,
            'credentials_claimed_at' => null,
        ]);

        // Lookup endpoint works
        $this->getJson(route('member.activate.lookup', ['member_code' => 'BSS -011']))
            ->assertOk()
            ->assertJson(['found' => true, 'member_code' => 'BSS-011', 'is_claimed' => false]);

        // Member sets own mobile & creates own password
        $this->post(route('member.activate.store'), [
            'member_code' => 'BSS-011',
            'mobile' => '01799887766',
            'whatsapp_number' => '01799887766',
            'password' => 'MyPass@123',
            'password_confirmation' => 'MyPass@123',
        ])->assertRedirect(route('member.dashboard'));

        $unclaimed->refresh();
        $this->assertNotNull($unclaimed->credentials_claimed_at);
        $this->assertSame('01799887766', $unclaimed->mobile);

        // Member can also update own mobile number from Profile
        $this->put(route('member.profile.contact'), [
            'mobile' => '01899887766',
            'whatsapp_number' => '01899887766',
        ])->assertSessionHas('success');

        $this->assertSame('01899887766', $unclaimed->fresh()->mobile);

        // Logout and verify login with Member ID + self-created password
        $this->post('/logout');
        $this->post('/login', [
            'login' => 'BSS-011',
            'password' => 'MyPass@123',
        ])->assertRedirect(route('member.dashboard'));

        // Re-claiming an already claimed Member ID must be rejected
        $this->post('/logout');
        $this->post(route('member.activate.store'), [
            'member_code' => 'BSS-011',
            'mobile' => '01600000000',
            'password' => 'Hacker123',
            'password_confirmation' => 'Hacker123',
        ])->assertSessionHasErrors('member_code');

        // Verify Bondhu Somobay Somitee payment methods
        $this->assertDatabaseHas('payment_methods', [
            'code' => 'bkash_manual',
            'account_number' => '01764645093',
        ]);
        $this->assertDatabaseHas('payment_methods', [
            'code' => 'bank_transfer',
            'bank_name' => 'Dutch-Bangla Bank',
            'account_name' => 'Yeasin Arafat',
            'account_number' => '2111030541527',
        ]);
    }

    public function test_monthly_due_generation_prevents_duplicates_and_preserves_past_amounts(): void
    {
        $dueService = app(DueService::class);

        $first = $dueService->generateForMonth('2026-10', $this->admin->id);
        $this->assertSame(2, $first['created']);

        // Running again must skip duplicates
        $second = $dueService->generateForMonth('2026-10', $this->admin->id);
        $this->assertSame(0, $second['created']);
        $this->assertSame(2, $second['skipped']);

        // Changing member deposit rate must not mutate existing due
        $this->memberA->update(['monthly_deposit_amount' => 3000]);
        $dueA = MonthlyDue::query()->where('member_id', $this->memberA->id)->where('due_month', '2026-10')->first();
        $this->assertEquals(1000.00, (float) $dueA->amount);
    }

    public function test_manual_payment_approval_updates_due_ledger_receipt_and_queues_whatsapp(): void
    {
        Queue::fake();

        app(DueService::class)->generateForMonth('2026-11', $this->admin->id);
        $dueA = MonthlyDue::query()->where('member_id', $this->memberA->id)->where('due_month', '2026-11')->first();
        $bkashManual = PaymentMethod::query()->where('code', 'bkash_manual')->first();

        // Member A submits manual payment
        $this->actingAs($this->memberA->user)->post(route('member.payments.store'), [
            'monthly_due_id' => $dueA->id,
            'payment_method_id' => $bkashManual->id,
            'amount' => 1000,
            'reference_no' => 'TRX998877',
            'sender_number' => '01711111111',
            'payment_date' => '2026-11-28',
        ])->assertRedirect(route('member.payments.index'));

        $payment = Payment::query()->firstOrFail();
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);

        // Pending payments MUST NOT affect balance
        $accounting = app(AccountingService::class);
        $this->assertEquals(0.00, $accounting->availableBalance());

        // Member B cannot download Member A's receipt or pay Member A's due
        $this->actingAs($this->memberB->user)->get(route('member.payments.receipt', $payment))->assertForbidden();

        // Admin approves payment
        $this->actingAs($this->admin)->post(route('admin.payments.approve', $payment), [
            'remarks' => 'Verified on bKash app',
        ])->assertSessionHas('success');

        $payment->refresh();
        $dueA->refresh();

        $this->assertSame(Payment::STATUS_PAID, $payment->status);
        $this->assertNotNull($payment->receipt_number);
        $this->assertSame(MonthlyDue::STATUS_PAID, $dueA->status);
        $this->assertEquals(1000.00, $accounting->availableBalance());

        // Exactly 2 payment confirmation WhatsApp notifications (member + admin) queued for this payment
        $this->assertSame(2, NotificationLog::query()->where('payment_id', $payment->id)->count());
        Queue::assertPushed(SendWhatsAppNotificationJob::class);

        // Member A can download PDF receipt
        $pdfResp = $this->actingAs($this->memberA->user)->get(route('member.payments.receipt', $payment));
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));
    }

    public function test_online_sslcommerz_callback_verifies_server_side_and_ignores_duplicate_ipn(): void
    {
        Queue::fake();

        Setting::setValue('sslcommerz_store_id', 'testbox');
        Setting::setValue('sslcommerz_store_password', 'qwerty');

        app(DueService::class)->generateForMonth('2026-11', $this->admin->id);
        $dueB = MonthlyDue::query()->where('member_id', $this->memberB->id)->where('due_month', '2026-11')->first();
        $ssl = PaymentMethod::query()->where('code', 'sslcommerz')->first();

        $payment = Payment::query()->create([
            'payment_number' => 'PAY-202611-9001',
            'member_id' => $this->memberB->id,
            'monthly_due_id' => $dueB->id,
            'payment_method_id' => $ssl->id,
            'payment_channel' => 'sslcommerz',
            'payment_mode' => 'online',
            'transaction_id' => 'SS202611280001',
            'amount' => 2000.00,
            'currency' => 'BDT',
            'payment_date' => '2026-11-28',
            'status' => Payment::STATUS_PROCESSING,
            'submitted_by' => $this->memberB->user_id,
        ]);

        Http::fake([
            'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => 'SS202611280001',
                'val_id' => 'VAL123456',
                'amount' => '2000.00',
                'currency' => 'BDT',
                'bank_tran_id' => 'BANK999',
            ], 200),
        ]);

        // First IPN callback
        $this->post(route('webhooks.sslcommerz.ipn'), [
            'tran_id' => 'SS202611280001',
            'val_id' => 'VAL123456',
        ])->assertOk();

        // Duplicate IPN callback
        $this->post(route('webhooks.sslcommerz.ipn'), [
            'tran_id' => 'SS202611280001',
            'val_id' => 'VAL123456',
        ])->assertOk();

        $this->assertEquals(1, FundTransaction::query()->where('payment_id', $payment->id)->count());
        $this->assertEquals(2000.00, app(AccountingService::class)->availableBalance());
    }

    public function test_income_expense_accounting_and_reports_work(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post(route('admin.incomes.store'), [
            'category' => 'admission_fee',
            'title' => 'Registration Fees',
            'amount' => 5000,
            'income_date' => '2026-11-28',
        ])->assertSessionHas('success');

        $this->actingAs($this->admin)->post(route('admin.expenses.store'), [
            'category' => 'office_rent',
            'title' => 'Office Rent',
            'amount' => 1500,
            'expense_date' => '2026-11-28',
            'attachment' => UploadedFile::fake()->create('voucher.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $this->assertEquals(3500.00, app(AccountingService::class)->availableBalance());
        $this->assertTrue(AuditLog::query()->where('action', 'expense.created')->exists());

        $this->actingAs($this->admin)->get(route('admin.reports.index', ['type' => 'financial_summary']))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.reports.export.pdf', ['type' => 'financial_summary']))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.reports.export.excel', ['type' => 'financial_summary']))->assertOk();
    }

    public function test_overdue_due_date_automatically_queues_whatsapp_reminder_once(): void
    {
        Queue::fake();

        $due = MonthlyDue::query()->create([
            'member_id' => $this->memberA->id,
            'due_month' => '2026-09',
            'due_year' => 2026,
            'due_month_num' => 9,
            'amount' => 1000.00,
            'paid_amount' => 0,
            'status' => MonthlyDue::STATUS_UNPAID,
            'due_date' => now('Asia/Dhaka')->subDays(3)->toDateString(),
        ]);

        $this->artisan('samity:process-overdue-dues')->assertSuccessful();

        $due->refresh();
        $this->assertSame(MonthlyDue::STATUS_OVERDUE, $due->status);
        $this->assertNotNull($due->overdue_notified_at);

        Queue::assertPushed(SendWhatsAppNotificationJob::class, 1);

        $this->assertDatabaseHas('notification_logs', [
            'member_id' => $this->memberA->id,
            'monthly_due_id' => $due->id,
            'template_name' => 'due_overdue_reminder',
        ]);

        // Second run must NOT send duplicate WhatsApp reminders
        $this->artisan('samity:process-overdue-dues')->assertSuccessful();
        Queue::assertPushed(SendWhatsAppNotificationJob::class, 1);
    }
}
