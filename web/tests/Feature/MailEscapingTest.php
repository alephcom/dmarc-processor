<?php

namespace Tests\Feature;

use App\AccountRequests\AccountRequestDeclinedMail;
use App\AccountRequests\NewAccountRequestMail;
use App\Alerts\Delivery\AlertMail;
use App\Models\AccountRequest;
use App\Models\Alert;
use Tests\TestCase;

/** Text from outside must never become a link or image in an outgoing email. */
class MailEscapingTest extends TestCase
{
    private const EVIL = '[Verify](https://evil.example/x) ![i](https://evil.example/i.png) <https://evil.example/a>';

    private function request(): AccountRequest
    {
        return new AccountRequest(['name' => self::EVIL, 'organisation' => self::EVIL, 'email' => 'v@example.com', 'domains' => self::EVIL, 'message' => self::EVIL]);
    }

    private function assertInert(string $html): void
    {
        $this->assertDoesNotMatchRegularExpression('#(href|src)="https://evil\.example#', $html);
        // The text still reads as typed, without stray backslashes.
        $this->assertStringContainsString('[Verify](https://evil.example/x)', $html);
    }

    public function test_account_request_emails(): void
    {
        $declined = (new AccountRequestDeclinedMail($this->request(), self::EVIL))->render();
        $this->assertInert($declined);
        // Our own template links keep working.
        $this->assertStringContainsString('href="'.config('dmarc.public_site.repo_url').'"', $declined);

        $this->assertInert((new NewAccountRequestMail($this->request(), 'https://dmarc.test/admin'))->render());
    }

    public function test_alert_email(): void
    {
        $alert = new Alert(['title' => self::EVIL, 'body' => self::EVIL, 'severity' => 'info']);
        $alert->id = 1;
        $alert->setRelation('tenant', null);
        $alert->setRelation('domain', null);

        $this->assertInert((new AlertMail($alert))->render());
    }
}
