<?php

declare(strict_types=1);

namespace App\Controller\Public;

use App\Command\RegisterPlayer\RegisterPlayerCommand;
use App\Command\RegisterPlayer\RegistrationResult;
use App\Exception\DomainError;
use App\Query\PublicTournamentQuery;
use App\Tournament\Game;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Messenger\Exception\ValidationFailedException;
use Symfony\Component\Messenger\HandleTrait;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Uid\Uuid;

/**
 * The public registration form (brief §2.8). Checks, in this order: rate limit per client IP, CSRF (stateless,
 * token id „registration“), honeypot, fill time (signed timer: at least 3 s, at most 12 h), then the RegisterPlayer
 * command. Success redirects to the landing page with the success text in a signed, short-lived query parameter, so
 * no visitor ever gets a session.
 * A refused registration re-renders the landing page with the message and the values the visitor typed.
 */
#[Route('/prihlaska', name: 'registration_submit', methods: ['POST'])]
final class RegistrationController
{
    use HandleTrait;

    public const string CSRF_TOKEN_ID = 'registration';
    private const string OTHER_TEAM = '__jiny';
    private const string SUCCESS_LIFETIME = 'PT15M';

    private const string RATE_LIMITED = 'Z tohoto připojení teď přišlo moc přihlášek. Zkus to prosím za pár minut znovu.';
    private const string CSRF_FAILED = 'Formulář se nepodařilo ověřit. Odešli ho prosím znovu.';
    private const string TOO_FAST = 'Přihláška odešla moc rychle. Zkontroluj údaje a odešli ji prosím znovu.';
    private const string EXPIRED = 'Formulář vypršel, odešli ho prosím znovu.';
    private const string SAVE_FAILED = 'Přihlášku se nepodařilo uložit, zkus to prosím znovu.';

    public function __construct(
        MessageBusInterface $commandBus,
        private readonly LandingPage $landingPage,
        private readonly PublicTournamentQuery $query,
        private readonly RegistrationFormTimer $timer,
        private readonly CsrfTokenManagerInterface $csrfTokens,
        #[Target('registration')]
        private readonly RateLimiterFactoryInterface $rateLimiter,
        private readonly UriSigner $uriSigner,
        private readonly UrlGeneratorInterface $urls,
        private readonly LoggerInterface $logger,
    ) {
        $this->messageBus = $commandBus;
    }

    public function __invoke(Request $request): Response
    {
        $form = $this->formValues($request);
        $game = Game::tryFrom($form['game']) ?? Game::Fifa;
        $refuse = fn (string $message, int $status = Response::HTTP_UNPROCESSABLE_ENTITY): Response => $this->landingPage->render(
            $game,
            error: $message,
            values: $this->valuesToShow($form),
            startedAt: $this->timer->carryOver($form['started_at']),
            status: $status,
        );

        $limit = $this->rateLimiter->create('ip-'.$request->getClientIp())->consume();
        if (!$limit->isAccepted()) {
            $response = $refuse(self::RATE_LIMITED, Response::HTTP_TOO_MANY_REQUESTS);
            $response->headers->set('Retry-After', (string) max(1, $limit->getRetryAfter()->getTimestamp() - time()));

            return $response;
        }

        if (!$this->csrfTokens->isTokenValid(new CsrfToken(self::CSRF_TOKEN_ID, $form['_token']))) {
            return $refuse(self::CSRF_FAILED, Response::HTTP_FORBIDDEN);
        }

        if ('' !== $form['website']) {
            // Honeypot filled in: a bot. Pretend success and save nothing.
            return $this->redirectToSuccess($game, $this->fakeConfirmation($game, $form));
        }

        if ($this->timer->isExpired($form['started_at'])) {
            return $refuse(self::EXPIRED);
        }
        if (!$this->timer->isHumanPaced($form['started_at'])) {
            return $refuse(self::TOO_FAST);
        }

        try {
            /** @var RegistrationResult $result */
            $result = $this->handle($this->command($game, $form));
        } catch (DomainError $error) {
            return $refuse($error->getMessage());
        } catch (ValidationFailedException $exception) {
            return $refuse((string) $exception->getViolations()->get(0)->getMessage());
        } catch (\Doctrine\DBAL\Exception $exception) {
            // The unique indexes are the second line of defence behind the edition lock.
            $this->logger->error('Registration could not be saved.', ['exception' => $exception]);

            return $refuse(self::SAVE_FAILED);
        }

        return $this->redirectToSuccess($game, $result->message());
    }

    /**
     * Every posted field as a string. Anything that is not a scalar becomes empty, so odd input cannot cause a 500.
     *
     * @return array<string, string>
     */
    private function formValues(Request $request): array
    {
        $posted = $request->request->all('registration');
        $values = [];
        foreach (['game', 'firstName', 'lastName', 'email', 'phone', 'age', 'nickname', 'team', 'customTeamName', 'parentalConsent', 'gdprConsent', 'website', 'started_at', '_token'] as $field) {
            $value = $posted[$field] ?? '';
            $values[$field] = \is_scalar($value) ? (string) $value : '';
        }

        return $values;
    }

    /**
     * @param array<string, string> $form
     */
    private function command(Game $game, array $form): RegisterPlayerCommand
    {
        $customTeam = self::OTHER_TEAM === $form['team'];

        return new RegisterPlayerCommand(
            game: $game,
            firstName: $form['firstName'],
            lastName: $form['lastName'],
            email: $form['email'],
            phone: $form['phone'],
            age: $this->age($form['age']),
            nickname: $form['nickname'],
            teamCode: $customTeam ? null : $form['team'],
            customTeam: $customTeam,
            customTeamName: $customTeam ? $form['customTeamName'] : null,
            parentalConsent: '' !== $form['parentalConsent'],
            gdprConsent: '' !== $form['gdprConsent'],
        );
    }

    /**
     * Empty → no age. Anything that is not a whole number in a sane range becomes 0, which the handler refuses with
     * „Zkontroluj věk.“ at its place in the validation order.
     */
    private function age(string $value): ?int
    {
        $value = trim($value);
        if ('' === $value) {
            return null;
        }

        return 1 === preg_match('/^\d{1,3}$/D', $value) ? (int) $value : 0;
    }

    /**
     * Only what the visitor typed goes back into the form.
     *
     * @param array<string, string> $form
     *
     * @return array<string, string|bool>
     */
    private function valuesToShow(array $form): array
    {
        return [
            'game' => $form['game'],
            'firstName' => $form['firstName'],
            'lastName' => $form['lastName'],
            'email' => $form['email'],
            'phone' => $form['phone'],
            'age' => $form['age'],
            'nickname' => $form['nickname'],
            'team' => $form['team'],
            'customTeamName' => $form['customTeamName'],
            'parentalConsent' => '' !== $form['parentalConsent'],
            'gdprConsent' => '' !== $form['gdprConsent'],
        ];
    }

    /**
     * @param array<string, string> $form
     */
    private function fakeConfirmation(Game $game, array $form): string
    {
        $teamName = trim($form['customTeamName']);
        foreach ($this->query->freeTeams($game) as $team) {
            if ($team->code === $form['team']) {
                $teamName = $team->name;
            }
        }
        // Same limits as RegisterPlayerCommand, so a bot cannot put arbitrary text into the signed URL.
        $nickname = mb_substr(trim($form['nickname']), 0, 60);
        $teamName = mb_substr($teamName, 0, 80);

        return new RegistrationResult(Uuid::v7(), '' !== $nickname ? $nickname : 'Hráč', '' !== $teamName ? $teamName : '–', $this->query->edition()->entryFeeCzk)->message();
    }

    private function redirectToSuccess(Game $game, string $message): RedirectResponse
    {
        $url = $this->urls->generate('homepage', [RequestedGame::QUERY_PARAMETER => $game->value, HomepageController::SUCCESS_PARAMETER => $message], UrlGeneratorInterface::ABSOLUTE_URL);

        return new RedirectResponse($this->uriSigner->sign($url, new \DateInterval(self::SUCCESS_LIFETIME)).'#prihlaska', Response::HTTP_SEE_OTHER);
    }
}
