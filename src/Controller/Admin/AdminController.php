<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\AdminUser;
use App\Exception\DomainError;
use App\Query\AdminDashboardQuery;
use App\Service\Demo\DemoTournament;
use App\Tournament\Game;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Exception\ValidationFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Uid\Uuid;

/**
 * Shared plumbing of the admin tabs: competition from `?hra=`, the layout data, CSRF check, command dispatch
 * with flash messages (PRG) and the old input of a failed form.
 */
abstract class AdminController extends AbstractController
{
    public const string GAME_PARAMETER = 'hra';
    public const string CSRF_TOKEN_ID = 'admin';
    public const string CSRF_FIELD = '_token';

    public const string FLASH_OK = 'admin_ok';
    public const string FLASH_ERROR = 'admin_error';
    private const string FLASH_OLD_INPUT = 'admin_old_input';

    public const string UPLOAD_FAILED = 'Uložení se nepovedlo (možná je logo moc velké).';
    public const string CSRF_FAILED = 'Formulář vypršel, zkus to prosím znovu.';

    public static function getSubscribedServices(): array
    {
        return [
            ...parent::getSubscribedServices(),
            MessageBusInterface::class => MessageBusInterface::class,
            AdminDashboardQuery::class => AdminDashboardQuery::class,
            DemoTournament::class => DemoTournament::class,
        ];
    }

    protected function game(Request $request): Game
    {
        return Game::tryFrom($request->query->getString(self::GAME_PARAMETER)) ?? Game::Fifa;
    }

    protected function query(): AdminDashboardQuery
    {
        return $this->container->get(AdminDashboardQuery::class);
    }

    protected function demo(): DemoTournament
    {
        return $this->container->get(DemoTournament::class);
    }

    /**
     * Renders a tab inside the admin layout (header, stats, tabs, flash bar).
     *
     * @param array<string, mixed> $parameters
     */
    protected function renderTab(string $template, Request $request, string $tab, array $parameters = [], ?Response $response = null): Response
    {
        $game = $this->game($request);

        return $this->render($template, [
            'game' => $game->value,
            'game_label' => $game->shortLabel(),
            'tab' => $tab,
            'stats' => $this->query()->stats($game),
            'edition' => $this->query()->edition(),
            'is_admin' => $this->isGranted(AdminUser::ROLE_ADMIN),
            'test_tools' => $this->demo()->isEnabled(),
            'flash' => $this->popFlash($request),
            'old' => $this->popOldInput($request),
            ...$parameters,
        ], $response);
    }

    /**
     * Dispatches a command and redirects (PRG). A broken domain rule becomes the error flash.
     *
     * @param \Closure(): object             $command  builds the command (may throw a DomainError while reading the input)
     * @param string|\Closure(mixed): string $success  flash text, or a callback receiving the handler's result
     * @param array<string, mixed>|null      $oldInput form values to put back into the form after an error
     */
    protected function dispatchAndRedirect(Request $request, \Closure $command, string|\Closure $success, string $redirect, ?string $onError = null, ?array $oldInput = null): RedirectResponse
    {
        return $this->runAndRedirect($request, fn (): mixed => $this->dispatchCommand($command()), $success, $redirect, $onError, $oldInput);
    }

    /**
     * Runs a write behind the CSRF check and redirects to $redirect with the success flash, or to $onError
     * (default $redirect) with the error flash.
     *
     * @param \Closure(): mixed              $operation
     * @param string|\Closure(mixed): string $success
     * @param array<string, mixed>|null      $oldInput
     */
    protected function runAndRedirect(Request $request, \Closure $operation, string|\Closure $success, string $redirect, ?string $onError = null, ?array $oldInput = null): RedirectResponse
    {
        $onError ??= $redirect;
        if (!$this->hasValidCsrfToken($request)) {
            // Over post_max_size PHP drops the whole body, token included: that is a too large logo, not a stale form.
            $bodyDropped = 0 === $request->request->count() && (int) $request->headers->get('Content-Length') > 0;

            return $this->failed($request, $bodyDropped ? self::UPLOAD_FAILED : self::CSRF_FAILED, $onError);
        }

        try {
            $result = $operation();
        } catch (DomainError $error) {
            return $this->failed($request, $error->getMessage(), $onError, $oldInput);
        } catch (ValidationFailedException $exception) {
            $messages = [];
            foreach ($exception->getViolations() as $violation) {
                $messages[] = (string) $violation->getMessage();
            }

            return $this->failed($request, implode(' ', $messages), $onError, $oldInput);
        }

        $this->addFlash(self::FLASH_OK, \is_string($success) ? $success : $success($result));

        return $this->redirect($redirect);
    }

    protected function dispatchCommand(object $command): mixed
    {
        return $this->container->get(MessageBusInterface::class)->dispatch($command)->last(HandledStamp::class)?->getResult();
    }

    protected function hasValidCsrfToken(Request $request): bool
    {
        return $this->isCsrfTokenValid(self::CSRF_TOKEN_ID, $request->request->getString(self::CSRF_FIELD));
    }

    /**
     * @param array<string, mixed>|null $oldInput
     */
    protected function failed(Request $request, string $message, string $redirect, ?array $oldInput = null): RedirectResponse
    {
        $this->addFlash(self::FLASH_ERROR, $message);
        if (null !== $oldInput) {
            $this->addFlash(self::FLASH_OLD_INPUT, $oldInput);
        }

        return $this->redirect($redirect);
    }

    /**
     * URL of an admin route for the given competition.
     *
     * @param array<string, mixed> $parameters
     */
    protected function tabUrl(string $route, Game $game, array $parameters = [], ?string $fragment = null): string
    {
        return $this->generateUrl($route, [self::GAME_PARAMETER => $game->value, ...$parameters]).(null !== $fragment ? '#'.$fragment : '');
    }

    /**
     * A form score: digits only, empty or anything else is null („Zadej skóre obou hráčů.“).
     */
    protected static function score(Request $request, string $field): ?int
    {
        $value = trim($request->request->getString($field));

        return '' !== $value && ctype_digit($value) && \strlen($value) <= 3 ? (int) $value : null;
    }

    /**
     * An optional uploaded logo. A file that PHP refused (too large) is reported with the brief's save error.
     */
    protected static function uploadedLogo(Request $request, string $field): ?UploadedFile
    {
        $file = $request->files->get($field);
        if (!$file instanceof UploadedFile) {
            return null;
        }
        if (!$file->isValid()) {
            throw new UploadFailed();
        }

        return $file;
    }

    protected static function uuid(string $id): Uuid
    {
        if (!Uuid::isValid($id)) {
            throw new NotFoundHttpException();
        }

        return Uuid::fromString($id);
    }

    /**
     * @return array{type: 'ok'|'error', message: string}|null
     */
    private function popFlash(Request $request): ?array
    {
        $session = $request->hasSession() ? $request->getSession() : null;
        if (!$session instanceof FlashBagAwareSessionInterface) {
            return null;
        }
        $flashes = $session->getFlashBag();
        $errors = $flashes->get(self::FLASH_ERROR);
        $successes = $flashes->get(self::FLASH_OK);

        if ([] !== $errors) {
            return ['type' => 'error', 'message' => (string) end($errors)];
        }
        if ([] !== $successes) {
            return ['type' => 'ok', 'message' => (string) end($successes)];
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function popOldInput(Request $request): array
    {
        $session = $request->hasSession() ? $request->getSession() : null;
        if (!$session instanceof FlashBagAwareSessionInterface) {
            return [];
        }
        $old = $session->getFlashBag()->get(self::FLASH_OLD_INPUT);
        $last = end($old);

        return \is_array($last) ? $last : [];
    }
}
