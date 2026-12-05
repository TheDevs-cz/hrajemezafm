<?php

declare(strict_types=1);

namespace App\Tests\Functional\Security;

use App\Entity\AdminUser;
use App\Repository\AdminUserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;
use Symfony\Component\Uid\Uuid;

final class LoginTest extends WebTestCase
{
    private const string PASSWORD = 'tajne-heslo-123'; // gitleaks:allow (test fixture)

    public function testAdminAreaNeedsAtLeastTheScorerRole(): void
    {
        self::bootKernel();
        $accessMap = self::getContainer()->get('security.access_map');

        self::assertSame([AdminUser::ROLE_SCORER], $accessMap->getPatterns(Request::create('/admin/hraci'))[0]);
        self::assertNull($accessMap->getPatterns(Request::create('/prihlaseni'))[0]);

        $hierarchy = self::getContainer()->get(RoleHierarchyInterface::class);
        self::assertContains(AdminUser::ROLE_SCORER, $hierarchy->getReachableRoleNames([AdminUser::ROLE_ADMIN]));
        self::assertNotContains(AdminUser::ROLE_ADMIN, $hierarchy->getReachableRoleNames([AdminUser::ROLE_SCORER]));
    }

    public function testWrongPasswordShowsACzechError(): void
    {
        $client = self::createClient();
        $this->createAdmin();

        $this->submitLogin($client, 'spravce@example.test', 'spatne-heslo');
        $client->followRedirect();

        self::assertSelectorTextContains('[role="alert"]', 'Neplatné přihlašovací údaje.');
        self::assertInputValueSame('_username', 'spravce@example.test');
    }

    public function testSuccessfulLoginRecordsTheLoginTime(): void
    {
        $client = self::createClient();
        $this->createAdmin();

        $this->submitLogin($client, 'spravce@example.test', self::PASSWORD, targetPath: '/');

        self::assertResponseRedirects('/');
        $user = self::getContainer()->get(AdminUserRepository::class)->findByEmail('spravce@example.test');
        self::assertNotNull($user?->lastLoginAt);
    }

    public function testLogoutIsAPostFromTheAdminHeaderWithTheCsrfToken(): void
    {
        $client = self::createClient();
        $client->loginUser($this->createAdmin());

        $crawler = $client->request('GET', '/admin');
        self::assertResponseIsSuccessful();
        $form = $crawler->selectButton('Odhlásit')->form();
        self::assertSame('POST', $form->getMethod());
        self::assertStringEndsWith('/odhlaseni', $form->getUri());

        // A link or a form on another site does not sign the organiser out.
        $client->request('GET', '/odhlaseni');
        self::assertResponseStatusCodeSame(405);
        $client->request('POST', '/odhlaseni', $form->getPhpValues(), [], ['HTTP_SEC_FETCH_SITE' => 'cross-site']);
        self::assertResponseStatusCodeSame(403);
        $client->request('GET', '/admin');
        self::assertResponseIsSuccessful();

        $client->request('POST', '/odhlaseni', $form->getPhpValues(), [], ['HTTP_SEC_FETCH_SITE' => 'same-origin']);
        self::assertResponseRedirects('http://localhost/');
        $client->request('GET', '/admin');
        self::assertResponseRedirects('http://localhost/prihlaseni');
    }

    private function createAdmin(): AdminUser
    {
        $container = self::getContainer();
        $user = new AdminUser(Uuid::v7(), 'spravce@example.test', '', [AdminUser::ROLE_ADMIN], new \DateTimeImmutable());
        $user->update($container->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD), [AdminUser::ROLE_ADMIN]);
        $entityManager = $container->get(EntityManagerInterface::class);
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }

    private function submitLogin(KernelBrowser $client, string $email, string $password, ?string $targetPath = null): void
    {
        $crawler = $client->request('GET', '/prihlaseni');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Přihlásit se')->form(['_username' => $email, '_password' => $password]);
        $values = $form->getPhpValues();
        if (null !== $targetPath) {
            $values['_target_path'] = $targetPath;
        }
        $client->request('POST', '/prihlaseni', $values);
    }
}
