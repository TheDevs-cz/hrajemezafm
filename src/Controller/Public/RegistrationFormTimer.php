<?php

declare(strict_types=1);

namespace App\Controller\Public;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Anti-spam: the registration form carries the signed time it was rendered (`registration[started_at]`), and a
 * submit sooner than MIN_SECONDS after that is refused. Only the lower bound is checked, so a tab left open for
 * hours still works. Works without JavaScript, the value is rendered by the server.
 */
final readonly class RegistrationFormTimer
{
    public const int MIN_SECONDS = 3;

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
     * A value this server issued (unchanged) at least MIN_SECONDS ago.
     */
    public function isHumanPaced(string $value): bool
    {
        if (1 !== preg_match('/^(\d{1,12})\.([0-9a-f]{64})$/D', $value, $matches)) {
            return false;
        }
        $time = (int) $matches[1];

        return hash_equals($this->signature($time), $matches[2])
            && $this->clock->now()->getTimestamp() - $time >= self::MIN_SECONDS;
    }

    /**
     * Keeps the original start time through a re-rendered form, or starts a new one when the value is not ours.
     */
    public function carryOver(string $value): string
    {
        if (1 === preg_match('/^(\d{1,12})\.([0-9a-f]{64})$/D', $value, $matches) && hash_equals($this->signature((int) $matches[1]), $matches[2])) {
            return $value;
        }

        return $this->issue();
    }

    private function signature(int $time): string
    {
        return hash_hmac('sha256', 'registration-started-at:'.$time, $this->secret);
    }
}
