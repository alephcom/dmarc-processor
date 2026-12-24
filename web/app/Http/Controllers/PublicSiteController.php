<?php

namespace App\Http\Controllers;

use App\AccountRequests\AccountRequestService;
use App\AccountRequests\Turnstile;
use App\Dns\Checks\DmarcAnalyzer;
use App\Dns\Checks\SpfAnalyzer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** The public home page and "request a free account" form (only when dmarc.public_site.enabled). */
class PublicSiteController
{
    public function home(): View|RedirectResponse
    {
        if (! config('dmarc.public_site.enabled')) {
            return redirect('/app');
        }

        return view('public.home');
    }

    public function check(Request $request, DmarcAnalyzer $dmarc, SpfAnalyzer $spf): View
    {
        $this->ensureEnabled();

        $raw = (string) $request->query('domain', '');

        // When Turnstile is enabled, GET only pre-fills the field so checks cannot bypass verification.
        if (Turnstile::enabled() || trim($raw) === '') {
            return view('public.check', [
                'input' => $raw,
                'domain' => null,
                'dmarc' => null,
                'spf' => null,
                'error' => null,
            ]);
        }

        return $this->performCheck($request, $raw, $dmarc, $spf);
    }

    public function runCheck(Request $request, DmarcAnalyzer $dmarc, SpfAnalyzer $spf, Turnstile $turnstile): View
    {
        $this->ensureEnabled();

        $raw = (string) $request->input('domain', '');

        if (Turnstile::enabled() && ! $turnstile->verify($request->input('cf-turnstile-response'), $request->ip(), Turnstile::CHECK_ACTION)) {
            return view('public.check', [
                'input' => $raw,
                'domain' => null,
                'dmarc' => null,
                'spf' => null,
                'error' => 'We couldn\'t confirm you\'re a person. Please try again.',
            ]);
        }

        return $this->performCheck($request, $raw, $dmarc, $spf);
    }

    private function performCheck(Request $request, string $raw, DmarcAnalyzer $dmarc, SpfAnalyzer $spf): View
    {
        $domain = null;
        $dmarcResult = null;
        $spfResult = null;
        $error = null;

        if (trim($raw) !== '') {
            $candidate = $this->normalizeDomain($raw);

            if (! $this->isValidDomain($candidate)) {
                $error = 'Please enter a domain name like example.com.';
            } else {
                $key = 'public-domain-check:'.($request->ip() ?? 'unknown');
                if (RateLimiter::tooManyAttempts($key, 20)) {
                    $seconds = RateLimiter::availableIn($key);
                    $error = "Too many checks right now. Please try again in {$seconds} seconds.";
                } else {
                    RateLimiter::hit($key, 60);
                    $domain = $candidate;
                    $dmarcResult = $dmarc->analyze($domain);
                    $spfResult = $spf->analyze($domain);
                }
            }
        }

        return view('public.check', [
            'input' => $raw,
            'domain' => $domain,
            'dmarc' => $dmarcResult,
            'spf' => $spfResult,
            'error' => $error,
        ]);
    }

    public function privacy(): View
    {
        $this->ensureEnabled();

        return view('public.privacy');
    }

    public function create(): View
    {
        $this->ensureEnabled();

        return view('public.request');
    }

    public function store(Request $request, AccountRequestService $service, Turnstile $turnstile): RedirectResponse
    {
        $this->ensureEnabled();

        // Honeypot: real people never see or fill this field. Pretend it worked.
        if (filled($request->input('website'))) {
            return redirect()->route('public.requested');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'organisation' => ['required', 'string', 'max:255'],
            'domains' => ['required', 'string', 'max:2000'],
            'message' => ['nullable', 'string', 'max:2000'],
            'volume' => ['accepted'],
        ], [
            'volume.accepted' => 'Please confirm your domains send no more than '.number_format(config('dmarc.public_site.free_monthly_emails')).' emails a month.',
        ], [
            // The column keeps its original spelling; people see Canadian spelling.
            'organisation' => 'organization',
        ]);

        $domains = $this->parseDomains($data['domains']);
        if ($domains === []) {
            throw ValidationException::withMessages([
                'domains' => 'Please enter at least one domain name, such as example.com.',
            ]);
        }

        $invalid = array_values(array_filter($domains, fn (string $d) => ! $this->isValidDomain($d)));
        if ($invalid !== []) {
            $sample = implode(', ', array_slice($invalid, 0, 3));
            throw ValidationException::withMessages([
                'domains' => "These don't look like valid domain names: {$sample}. Enter one domain per line, such as example.com.",
            ]);
        }
        $data['domains'] = implode("\n", $domains);

        if (Turnstile::enabled() && ! $turnstile->verify($request->input('cf-turnstile-response'), $request->ip())) {
            throw ValidationException::withMessages(['turnstile' => 'We couldn\'t confirm you\'re a person. Please try again.']);
        }

        $service->submit($data, $request->ip(), $request->userAgent());

        return redirect()->route('public.requested');
    }

    public function requested(): View
    {
        $this->ensureEnabled();

        return view('public.requested');
    }

    private function ensureEnabled(): void
    {
        abort_unless(config('dmarc.public_site.enabled'), 404);
    }

    /** @return list<string> */
    private function parseDomains(string $raw): array
    {
        $lines = preg_split('/[\r\n,]+/', $raw) ?: [];
        $normalized = [];

        foreach ($lines as $line) {
            $domain = $this->normalizeDomain($line);
            if ($domain !== '' && ! in_array($domain, $normalized, true)) {
                $normalized[] = $domain;
            }
        }

        return $normalized;
    }

    private function normalizeDomain(string $raw): string
    {
        $d = strtolower(trim($raw));
        $d = preg_replace('#^(?:https?://|mailto:)#i', '', $d) ?? $d;
        if (str_contains($d, '@')) {
            $d = substr($d, strrpos($d, '@') + 1);
        }
        $d = preg_split('/[\/?#\s]/', $d)[0] ?? $d;

        return rtrim($d, '.');
    }

    private function isValidDomain(string $domain): bool
    {
        if (strlen($domain) > 253 || ! str_contains($domain, '.')) {
            return false;
        }

        return (bool) preg_match('/^(?!-)(?:[a-z0-9-]{1,63}\.)+[a-z]{2,63}$/', $domain);
    }
}
