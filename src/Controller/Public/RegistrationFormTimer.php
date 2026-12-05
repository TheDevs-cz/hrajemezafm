<?php

declare(strict_types=1);

namespace App\Controller\Public;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Anti-spam: the registration form carries the signed time it was rendered (`registration[started_at]`), and a
 * submit sooner than MIN_SECONDS after that is refused. A value older than MAX_SECONDS has expired, so a signed value
 * cannot be collected once and replayed forever. A genuine visitor with an expired form gets the form back with the
 * typed values and a fresh timer. Works without JavaScript, the value is rendered by the server.
 */
final readonly class RegistrationFormTimer
{
    public const int MIN_SECONDS = 3;
    public const int MAX_SECONDS = 12 * 3600;

    private const string PATTERN = '/^(\d{1,12})\.([0-9a-f]{64})$/D';

    public function __construct(
        private ClockInterface $clock,
        #[Autowire('%kernel.secret%')]
        private string $secret,
    ) {
    }

    /**
     * „{unix time}.{signature}“ for the hidden field.
     */
    public function issue(?\DateTimeImmutable $at = null): string
    {
        $time = ($at ?? $this->clock->now())->getTimestamp();

        return $time.'.'.$this->signature($time);
    }

    /**
     * A value this server issued (unchanged) at least MIN_SECONDS and at most MAX_SECONDS ago.
     */
    public function isHumanPaced(string $value): bool
    {
        $age = $this->age($value);

        return null !== $age && $age >= self::MIN_SECONDS && $age <= self::MAX_SECONDS;
    }

    /**
     * A value this server issued, but more than MAX_SECONDS ago (e.g. a tab left open overnight).
     */
    public function isExpired(string $value): bool
    {
        $age = $this->age($value);

        return null !== $age && $age > self::MAX_SECONDS;
    }

    /**
     * Keeps the original start time through a re-rendered form, or starts a new one when the value is not ours.
     * An expired value is replaced by one that is already MIN_SECONDS old: the visitor filled the form in long
     * ago, so sending it again right away must not fail as „too fast“.
     */
    public function carryOver(string $value): string
    {
        if ($this->isExpired($value)) {
            return $this->issue(\DateTimeImmutable::createFromInterface($this->clock->now())->modify(sprintf('-%d seconds', self::MIN_SECONDS)));
        }

        return null !== $this->age($value) ? $value : $this->issue();
    }

    /**
     * Seconds since the value was issued, or null when this server did not sign it.
     */
    private function age(string $value): ?int
    {
        if (1 !== preg_match(self::PATTERN, $value, $matches)) {
            return null;
        }
        $time = (int) $matches[1];
        if (!hash_equals($this->signature($time), $matches[2])) {
            return null;
        }

        return $this->clock->now()->getTimestamp() - $time;
    }

    private function signature(int $time): string
    {
        return hash_hmac('sha256', 'registration-started-at:'.$time, $this->secret);
    }
}
