<?php

use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\SiteURI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;
use CodeIgniter\Test\Mock\MockEmail;
use Config\Services;

final class PresentationEmailTest extends CIUnitTestCase
{
    use ControllerTestTrait;

    public static function locales(): array
    {
        return array_map(static fn ($l) => [$l], config('App')->supportedLocales);
    }

    /** @dataProvider locales */
    public function testRendersEveryModuleWithoutMissingTranslations(string $locale): void
    {
        $html = view('emails/aits_modules', ['locale' => $locale, 'name' => 'Maria']);

        $this->assertDoesNotMatchRegularExpression('/\b(Landing|Campaign)\.[a-z_0-9]+/', $html, 'untranslated key in ' . $locale);
        $this->assertStringContainsString('Maria', $html);
        $this->assertStringContainsString('/' . $locale . '?utm_source=email', html_entity_decode($html));
        foreach (array_keys(\App\Models\ContactRequestModel::MODULES) as $m) {
            $this->assertStringContainsString(esc(lang('Landing.mod_' . $m, [], $locale)), $html, "$locale: module $m");
        }
    }

    public function testSendGoesToEachRecipientAndRejectsBadAddresses(): void
    {
        $sent = [];
        Services::injectMock('email', new MockEmail(config('Email')));
        Events::on('email', static function (array $a) use (&$sent): void { $sent[] = $a; });

        $req = static function (array $post): IncomingRequest {
            $r = new IncomingRequest(config('App'), new SiteURI(config('App')), null, new UserAgent());
            $r->setMethod('POST');
            $r->setGlobal('post', $post);
            $r->setGlobal('request', $post);

            return $r;
        };

        $this->withRequest($req(['recipients' => "a@example.com, b@example.com\na@example.com", 'locale' => 'it', 'name' => '']))
            ->controller(\App\Controllers\Admin\EmailTemplate::class)->execute('send');

        $this->assertCount(2, $sent);
        $this->assertSame(lang('Campaign.subject', [], 'it'), $sent[0]['subject']);
        $this->assertStringContainsString('a@example.com, b@example.com', (string) session()->getFlashdata('success'));

        $sent = [];
        $this->withRequest($req(['recipients' => 'not-an-email', 'locale' => 'ro']))
            ->controller(\App\Controllers\Admin\EmailTemplate::class)->execute('send');
        $this->assertSame([], $sent);
        $this->assertStringContainsString('Invalid address', (string) session()->getFlashdata('error'));
    }
}
