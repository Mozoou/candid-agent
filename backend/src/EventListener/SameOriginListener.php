<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * CSRF protection for the session-based API: every write must come from our own origin.
 *
 * Runs after the router (32) and before the firewall (8), which handles login and logout.
 */
#[AsEventListener(priority: 16)]
final readonly class SameOriginListener
{
    public function __construct(private CsrfTokenManagerInterface $csrfTokenManager)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if (!$event->isMainRequest() || $request->isMethodSafe() || !str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }

        // The bare cookie name as value makes Symfony rely on Sec-Fetch-Site, Origin or Referer alone.
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken('api', 'csrf-token'))) {
            throw new AccessDeniedHttpException('Cross-origin request refused.');
        }
    }
}
