<?php

declare(strict_types=1);

namespace App\Tests\Integration\Command;

use App\Command\AnonymizeEdition\AnonymizeEditionCommand;
use App\Command\MarkPlayerPaid\MarkPlayerPaidCommand;
use App\Command\SendPendingPaymentInstructions\SendPendingPaymentInstructionsCommand;
use App\Command\SetPaymentDetails\SetPaymentDetailsCommand;
use App\Entity\AuditLog;
use App\Exception\InvalidPaymentAccount;
use App\Exception\PaymentAccountMissing;
use App\Exception\PaymentAccountRequired;
use App\Query\AdminDashboardQuery;
use App\Repository\PlayerRepository;
use App\Tests\Support\IntegrationTestCase;
use App\Tournament\Game;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\DriverException;
use Symfony\Component\Messenger\Exception\ValidationFailedException;
use Symfony\Component\Mime\Email;

final class PaymentInstructionsTest extends IntegrationTestCase
{
    private const string NOTE = 'Do zprávy pro příjemce napiš svou přezdívku.';

    public function testPaymentDetailsAreNormalisedAndAudited(): void
    {
        $this->signInAs('spravce@example.test');

        $this->dispatchCommand(new SetPaymentDetailsCommand(' 19-2000145399 / 0800 ', '  '.self::NOTE.' '));

        $edition = $this->activeEdition();
        self::assertSame('19-2000145399/0800', $edition->paymentAccount);
        self::assertSame(self::NOTE, $edition->paymentNote);

        $this->dispatchCommand(new SetPaymentDetailsCommand('cz6508000000192000145399', ' '));
        $edition = $this->activeEdition();
        self::assertSame('CZ65 0800 0000 1920 0014 5399', $edition->paymentAccount);
        self::assertNull($edition->paymentNote, 'A blank note is removed.');

        $audit = $this->entityManager()->getRepository(AuditLog::class)->findBy(['action' => 'edition.payment_details_set'], ['createdAt' => 'ASC', 'id' => 'ASC']);
        self::assertCount(2, $audit);
        self::assertSame('spravce@example.test', $audit[0]->actor);
        self::assertSame(['account' => '19-2000145399/0800', 'note' => self::NOTE], $audit[0]->payload);
    }

    public function testPaymentDetailsValidation(): void
    {
        $this->assertFails(fn () => $this->dispatchCommand(new SetPaymentDetailsCommand(' ', null)), PaymentAccountRequired::class, 'Vyplň číslo účtu.');
        $this->assertFails(fn () => $this->dispatchCommand(new SetPaymentDetailsCommand('123456789', null)), InvalidPaymentAccount::class);
        $this->assertFails(fn () => $this->dispatchCommand(new SetPaymentDetailsCommand('CZ6508000000192000145398', null)), InvalidPaymentAccount::class);
        $this->assertFails(fn () => $this->dispatchCommand(new SetPaymentDetailsCommand('123456789/0800', str_repeat('a', 201))), ValidationFailedException::class);

        self::assertNull($this->activeEdition()->paymentAccount, 'Nothing was saved.');
        self::assertSame(0, $this->entityManager()->getRepository(AuditLog::class)->count(['action' => 'edition.payment_details_set']));

        $this->dispatchCommand(new SetPaymentDetailsCommand('123456789/0800', str_repeat('a', 200)));
        self::assertSame(200, mb_strlen((string) $this->activeEdition()->paymentNote));
    }

    public function testBothCommandsWaitForTheEditionLock(): void
    {
        $rival = DriverManager::getConnection($this->entityManager()->getConnection()->getParams());
        $rival->beginTransaction();
        $rival->fetchOne('SELECT id FROM edition WHERE is_active FOR UPDATE');
        $this->entityManager()->getConnection()->executeStatement("SET LOCAL lock_timeout = '300ms'");

        try {
            foreach ([new SetPaymentDetailsCommand('123456789/0800', null), new SendPendingPaymentInstructionsCommand()] as $command) {
                $this->assertFails(fn () => $this->dispatchCommand($command), DriverException::class);
            }
        } finally {
            $rival->rollBack();
            $rival->close();
        }
    }

    public function testSendingNeedsAnAccount(): void
    {
        $this->tournament()->register(Game::Fifa, 'PSG');

        $this->assertFails(fn () => $this->dispatchCommand(new SendPendingPaymentInstructionsCommand()), PaymentAccountMissing::class);
        self::assertSame([], $this->paymentInstructionMails());
    }

    public function testRegistrationWithoutAccountPromisesAFollowUp(): void
    {
        $playerId = $this->tournament()->register(Game::Fifa, 'PSG', ['email' => 'hrac@example.test']);

        $mail = $this->mailTo('hrac@example.test');
        self::assertEmailTextBodyContains($mail, 'Platební údaje ti pošleme v dalším e-mailu.');
        self::assertEmailTextBodyNotContains($mail, 'Číslo účtu');
        self::assertEmailAttachmentCount($mail, 0);
        self::assertEmailHtmlBodyNotContains($mail, 'cid:');
        self::assertNull($this->serviceOf(PlayerRepository::class)->get($playerId)->paymentInstructionsSentAt);
    }

    public function testRegistrationWithAccountCarriesItAndTheNote(): void
    {
        $this->dispatchCommand(new SetPaymentDetailsCommand('19-2000145399/0800', self::NOTE));

        $playerId = $this->tournament()->register(Game::Nhl, 'BOS', ['email' => 'hrac@example.test', 'nickname' => 'Rys_FM']);

        $mail = $this->mailTo('hrac@example.test');
        foreach (['Číslo účtu: 19-2000145399/0800', 'Variabilní symbol: 1', 'Částka: 350 Kč', self::NOTE] as $text) {
            self::assertEmailTextBodyContains($mail, $text);
            self::assertEmailHtmlBodyContains($mail, str_replace(': ', ': <strong>', $text));
        }
        self::assertEmailTextBodyNotContains($mail, 'Platební údaje ti pošleme v dalším e-mailu.');
        $this->assertHasQrPayment($mail);
        self::assertNotNull($this->serviceOf(PlayerRepository::class)->get($playerId)->paymentInstructionsSentAt);

        $this->dispatchCommand(new SendPendingPaymentInstructionsCommand());
        self::assertSame([], $this->paymentInstructionMails(), 'The player already has the account.');
    }

    public function testFollowUpGoesOnlyToReservedPlayersWithoutTheAccount(): void
    {
        $this->signInAs('spravce@example.test');
        $waiting = $this->tournament()->register(Game::Fifa, 'PSG', ['email' => 'ceka@example.test', 'nickname' => 'Lipina_07']);
        $waitingNhl = $this->tournament()->register(Game::Nhl, 'BOS', ['email' => 'ceka-nhl@example.test']);
        $paid = $this->tournament()->register(Game::Fifa, 'RMA', ['email' => 'zaplatil@example.test']);
        $this->dispatchCommand(new MarkPlayerPaidCommand($paid));
        $this->dispatchCommand(new SetPaymentDetailsCommand('19-2000145399/0800', self::NOTE));
        $this->tournament()->register(Game::Fifa, 'BAR', ['email' => 'pozdejsi@example.test']);

        self::assertSame(2, $this->serviceOf(AdminDashboardQuery::class)->payment()->pendingCount);
        self::assertSame(2, $this->dispatchCommand(new SendPendingPaymentInstructionsCommand()));

        $mails = $this->paymentInstructionMails();
        self::assertSame(['ceka@example.test', 'ceka-nhl@example.test'], array_map(static fn (Email $mail): string => $mail->getTo()[0]->getAddress(), $mails));
        $mail = $mails[0];
        self::assertSame('Platební údaje ke startovnému: tým Paris Saint-Germain', $mail->getSubject());
        foreach (['Ahoj Lipina_07!', 'FIFA Cup', 'Paris Saint-Germain', 'Částka: 350 Kč', 'Variabilní symbol: 1', 'Číslo účtu: 19-2000145399/0800', self::NOTE] as $text) {
            self::assertEmailTextBodyContains($mail, $text);
        }
        self::assertEmailHtmlBodyContains($mail, 'Variabilní symbol: <strong>1</strong>');
        self::assertEmailHtmlBodyContains($mail, 'Číslo účtu: <strong>19-2000145399/0800</strong>');
        self::assertEmailHtmlBodyContains($mail, self::NOTE);
        $this->assertHasQrPayment($mail);

        $players = $this->serviceOf(PlayerRepository::class);
        self::assertNotNull($players->get($waiting)->paymentInstructionsSentAt);
        self::assertNotNull($players->get($waitingNhl)->paymentInstructionsSentAt);
        self::assertNull($players->get($paid)->paymentInstructionsSentAt, 'A paid player gets no payment instructions.');

        // Idempotent: a second click sends nothing.
        self::assertSame(0, $this->dispatchCommand(new SendPendingPaymentInstructionsCommand()));
        self::assertCount(2, $this->paymentInstructionMails());
        self::assertSame(0, $this->serviceOf(AdminDashboardQuery::class)->payment()->pendingCount);

        $audit = $this->entityManager()->getRepository(AuditLog::class)->findBy(['action' => 'edition.payment_instructions_sent'], ['createdAt' => 'ASC', 'id' => 'ASC']);
        self::assertSame([['players' => 2], ['players' => 0]], array_map(static fn (AuditLog $log): array => $log->payload, $audit));
        self::assertSame('spravce@example.test', $audit[0]->actor);
    }

    public function testAnonymisedPlayersGetNothing(): void
    {
        $this->tournament()->register(Game::Fifa, 'PSG');
        $this->dispatchCommand(new AnonymizeEditionCommand('zimni-edice-2027'));
        $this->dispatchCommand(new SetPaymentDetailsCommand('123456789/0800', null));

        self::assertSame(0, $this->dispatchCommand(new SendPendingPaymentInstructionsCommand()));
        self::assertSame([], $this->paymentInstructionMails());
    }

    public function testAPlayerWhoseMailCouldNotBeQueuedStaysPending(): void
    {
        $broken = $this->tournament()->register(Game::Fifa, 'PSG', ['email' => 'hrac@example.test']);
        $this->tournament()->register(Game::Fifa, 'RMA', ['email' => 'druhy@example.test']);
        // An address saved before the stricter e-mail check: the mailer refuses it.
        $this->entityManager()->getConnection()->executeStatement("UPDATE player SET email = 'hrac,druhy@example.test' WHERE id = ?", [$broken->toRfc4122()]);
        $this->entityManager()->clear();
        $this->dispatchCommand(new SetPaymentDetailsCommand('123456789/0800', null));

        self::assertSame(2, $this->dispatchCommand(new SendPendingPaymentInstructionsCommand()));

        self::assertCount(1, $this->paymentInstructionMails());
        self::assertNull($this->serviceOf(PlayerRepository::class)->get($broken)->paymentInstructionsSentAt, 'Nothing was queued, so nothing counts as sent.');
        self::assertSame(1, $this->serviceOf(AdminDashboardQuery::class)->payment()->pendingCount);

        $this->entityManager()->getConnection()->executeStatement("UPDATE player SET email = 'opraveny@example.test' WHERE id = ?", [$broken->toRfc4122()]);
        $this->entityManager()->clear();

        self::assertSame(1, $this->dispatchCommand(new SendPendingPaymentInstructionsCommand()));
        self::assertSame(['druhy@example.test', 'opraveny@example.test'], array_map(static fn (Email $mail): string => $mail->getTo()[0]->getAddress(), $this->paymentInstructionMails()));
    }

    private function assertHasQrPayment(Email $mail): void
    {
        self::assertEmailHtmlBodyContains($mail, 'src="cid:qr-platba.png"');
        self::assertEmailAttachmentCount($mail, 1);
        $image = $mail->getAttachments()[0];
        self::assertSame('qr-platba.png', $image->getFilename());
        self::assertSame('image/png', $image->getMediaType().'/'.$image->getMediaSubtype());
        self::assertStringStartsWith("\x89PNG", $image->getBody());
        self::assertEmailTextBodyNotContains($mail, 'QR');
    }

    /**
     * @return list<Email>
     */
    private function paymentInstructionMails(): array
    {
        return array_values(array_filter(self::getMailerMessages(), static fn ($message): bool => $message instanceof Email && str_starts_with((string) $message->getSubject(), 'Platební údaje ke startovnému')));
    }

    private function mailTo(string $address): Email
    {
        foreach (self::getMailerMessages() as $message) {
            if ($message instanceof Email && $address === $message->getTo()[0]->getAddress()) {
                return $message;
            }
        }

        self::fail('No e-mail to '.$address);
    }
}
