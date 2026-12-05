<?php

declare(strict_types=1);

namespace App\Entity;

use App\Exception\RegistrationClosed;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * One tournament day with its two competitions. New editions are new rows, history is never rewritten.
 * Every write of an edition locks this row first (EditionRepository::lockActiveForWrite).
 */
#[ORM\Entity]
#[ORM\Table(name: 'edition')]
#[ORM\UniqueConstraint(name: 'uniq_edition_slug', columns: ['slug'])]
class Edition
{
    #[ORM\Column]
    public private(set) bool $registrationOpen = true;

    #[ORM\Column]
    public private(set) bool $isActive = false;

    /** Last assigned registration number. Numbers are never reused, they are the payment variable symbol. */
    #[ORM\Column]
    public private(set) int $registrationCounter = 0;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: UuidType::NAME, unique: true)]
        public private(set) Uuid $id,
        #[ORM\Column(length: 100)]
        public private(set) string $name,
        #[ORM\Column(length: 100)]
        public private(set) string $slug,
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        public private(set) \DateTimeImmutable $eventDate,
        #[ORM\Column]
        public private(set) int $entryFeeCzk,
        #[ORM\Column]
        public private(set) \DateTimeImmutable $createdAt,
        #[ORM\Column(length: 200, nullable: true)]
        public private(set) ?string $venue = null,
        /** Normalised by BankAccount: „[prefix-]number/bank“ or a grouped CZ IBAN. */
        #[ORM\Column(length: 64, nullable: true)]
        public private(set) ?string $paymentAccount = null,
        /** Short hint for the payment, shown in the payment e-mails (e.g. what to write in the message). */
        #[ORM\Column(length: 200, nullable: true)]
        public private(set) ?string $paymentNote = null,
    ) {
    }

    public function setPaymentDetails(string $account, ?string $note): void
    {
        $this->paymentAccount = $account;
        $this->paymentNote = $note;
    }

    public function activate(): void
    {
        $this->isActive = true;
    }

    public function setRegistrationOpen(bool $open): void
    {
        $this->registrationOpen = $open;
    }

    public function assertRegistrationOpen(): void
    {
        if (!$this->registrationOpen) {
            throw new RegistrationClosed();
        }
    }

    public function assignRegistrationNumber(): int
    {
        return ++$this->registrationCounter;
    }
}
