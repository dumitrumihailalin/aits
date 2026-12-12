<?php

use App\Libraries\ProofOfWork;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\SiteURI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;
use CodeIgniter\Test\Mock\MockEmail;
use Config\Services;

/**
 * A company that signs up (register page, or the landing-page form with
 * modules ticked) must get a confirmation email; a refused send must be
 * logged. Email is mocked: nothing leaves the machine.
 *
 * Needs a MySQL copy of the schema in the "tests" group (see CustomerDeleteTest).
 */
final class SignupEmailTest extends CIUnitTestCase
{
    use ControllerTestTrait;

    /** @var list<array> */
    private array $sent = [];
    private MockEmail $mailer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sent   = [];
        $this->mailer = new MockEmail(config('Email'));
        Services::injectMock('email', $this->mailer);
        Events::on('email', function (array $archive): void { $this->sent[] = $archive; });
        cache()->clean();
    }

    private function postRequest(array $post, string $locale = 'en'): IncomingRequest
    {
        $request = new IncomingRequest(config('App'), new SiteURI(config('App')), null, new UserAgent());
        $request->setMethod('POST');
        $request->setGlobal('post', $post);
        $request->setGlobal('request', $post);
        $request->setLocale($locale);

        return $request;
    }

    /** A valid anti-bot answer, as the browser script would send it. */
    private function solvedPow(): string
    {
        $pow  = new ProofOfWork();
        $key  = (new ReflectionProperty($pow, 'key'))->getValue($pow);
        $t    = time() - 10;
        $salt = bin2hex(random_bytes(12)) . '?t=' . $t . '&e=' . ($t + 1200);
        $n    = 1234;
        $c    = hash('sha256', $salt . $n);

        return base64_encode(json_encode(['salt' => $salt, 'number' => $n, 'challenge' => $c, 'signature' => hash_hmac('sha256', $c, $key)]));
    }

    private function recipients(): array
    {
        return array_map(static fn ($a) => implode(',', (array) $a['recipients']), $this->sent);
    }

    public function testRegisterPageSendsVerificationEmail(): void
    {
        $email = 'company-' . bin2hex(random_bytes(4)) . '@example.com';

        $result = $this->withRequest($this->postRequest([
            'company_name' => 'Firma Test SRL', 'name' => 'Ion Test', 'email' => $email, 'phone' => '0712345678',
            'address' => 'Strada Test 1', 'country' => 'Romania', 'city' => 'Iasi',
            'password' => 'Parola123!', 'password_confirm' => 'Parola123!',
        ]))->controller(\App\Controllers\Auth::class)->execute('registerPost');

        $this->assertTrue($result->isRedirect());
        $this->assertStringContainsString('register/success', $result->getRedirectUrl());
        $this->assertSame([$email], $this->recipients());
        $this->assertStringContainsString('Verify your email', $this->sent[0]['subject']);
        $this->assertStringContainsString('verify-email/', $this->sent[0]['body']);
    }

    public function testLandingFormWithModulesSendsAdminAndCustomerEmails(): void
    {
        $email = 'lead-' . bin2hex(random_bytes(4)) . '@example.com';

        $result = $this->withRequest($this->postRequest([
            'company_name' => 'Firma Lead SRL', 'cui' => 'RO123', 'contact_name' => 'Maria Test', 'email' => $email,
            'phone' => '0712345678', 'city' => 'Iasi', 'country' => 'Romania', 'modules' => ['erp', 'pos'],
            'message' => 'Vrem ERP si POS pentru 3 magazine.', 'gdpr' => '1', 'pow' => $this->solvedPow(),
        ], 'ro'))->controller(\App\Controllers\Leads::class)->execute('store');

        $this->assertTrue($result->isRedirect());
        $this->assertNull(session()->getFlashdata('lead_errors'), json_encode(session()->getFlashdata('lead_errors')));
        $this->assertContains('support@alinitservices.com', $this->recipients(), 'admin notification');
        $this->assertContains($email, $this->recipients(), 'customer confirmation');

        $customerMail = $this->sent[array_search($email, $this->recipients(), true)];
        $this->assertStringContainsString('reset-password/', $customerMail['body'], 'link to choose a password');
    }

    public function testRefusedSendIsLogged(): void
    {
        $this->mailer->returnValue = false;

        $this->withRequest($this->postRequest([
            'company_name' => 'Firma Fail SRL', 'name' => 'Ion Fail', 'email' => 'fail-' . bin2hex(random_bytes(4)) . '@example.com',
            'phone' => '0712345678', 'address' => 'Strada Test 1', 'country' => 'Romania', 'city' => 'Iasi',
            'password' => 'Parola123!', 'password_confirm' => 'Parola123!',
        ]))->controller(\App\Controllers\Auth::class)->execute('registerPost');

        $this->assertLogContains('error', 'Email failed [verification]');
    }
}
