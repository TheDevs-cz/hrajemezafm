<?php

declare(strict_types=1);

namespace App\Tests\Functional\Public;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PublicPagesTest extends WebTestCase
{
    /**
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function pages(): iterable
    {
        foreach (['fifa', 'nhl'] as $game) {
            yield "homepage $game" => ['/?hra='.$game, $game, ['Jak se zapojit', 'Tabulky skupin', 'Pavouk', 'Program dne', 'Přihláška', 'Partneři turnaje']];
            yield "rules $game" => ['/pravidla?hra='.$game, $game, ['Pravidla', 'Formát', 'Rozhodčí']];
            yield "prizes $game" => ['/o-co-se-hraje?hra='.$game, $game, ['O co se hraje']];
            yield "privacy $game" => ['/ochrana-osobnich-udaju?hra='.$game, $game, ['Ochrana osobních údajů', 'Tvoje práva']];
            yield "parental consent $game" => ['/souhlas-zakonneho-zastupce?hra='.$game, $game, ['Souhlas zákonného zástupce']];
            foreach (['a', 'b', 'c', 'd'] as $letter) {
                yield "group $letter $game" => ['/skupina/'.$letter.'?hra='.$game, $game, ['Skupina '.strtoupper($letter), 'Tabulka', 'Program zápasů']];
            }
        }
    }

    /**
     * @param list<string> $headings
     */
    #[DataProvider('pages')]
    public function testPageRenders(string $url, string $game, array $headings): void
    {
        $client = self::createClient();
        $crawler = $client->request('GET', $url);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('body.theme-'.$game);
        self::assertSelectorExists('main#obsah');
        $texts = $crawler->filter('h1, h2')->each(static fn ($node): string => trim($node->text()));
        foreach ($headings as $heading) {
            self::assertContains($heading, $texts, \sprintf('Heading „%s“ missing on %s', $heading, $url));
        }
    }

    public function testUnknownGameFallsBackToFifa(): void
    {
        $client = self::createClient();
        $client->request('GET', '/?hra=xbox');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('body.theme-fifa');
    }

    public function testUnknownGroupIsNotFound(): void
    {
        $client = self::createClient();
        $client->request('GET', '/skupina/e');

        self::assertResponseStatusCodeSame(404);
    }

    /**
     * Sample states of the temporary data provider; they cover the template branches (drawn groups, results,
     * tie-break „ P“, partners, registration error / success / closed).
     *
     * @return iterable<string, array{string}>
     */
    public static function sampleStates(): iterable
    {
        foreach (['prihlasky', 'losovani', 'vysledky'] as $state) {
            yield "landing $state" => ['/?hra=nhl&ukazka='.$state];
            yield "group $state" => ['/skupina/b?ukazka='.$state];
        }
        foreach (['chyba', 'ok', 'zavreno'] as $variant) {
            yield "registration $variant" => ['/?prihlaska='.$variant];
        }
    }

    #[DataProvider('sampleStates')]
    public function testSampleStatesRender(string $url): void
    {
        $client = self::createClient();
        $client->request('GET', $url);

        self::assertResponseIsSuccessful();
    }

    public function testRegistrationFormFields(): void
    {
        $client = self::createClient();
        $crawler = $client->request('GET', '/?hra=nhl');

        $form = $crawler->filter('form.reg-form');
        self::assertCount(1, $form);
        foreach (['game', 'firstName', 'lastName', 'email', 'phone', 'age', 'nickname', 'team', 'customTeamName', 'parentalConsent', 'gdprConsent', 'website', 'started_at', '_token'] as $field) {
            self::assertCount(1, $form->filter(\sprintf('[name="registration[%s]"]', $field)), $field);
        }
        self::assertSame('nhl', $form->filter('select[name="registration[game]"] option[selected]')->attr('value'));
    }

    public function testClosedRegistrationShowsNotice(): void
    {
        $client = self::createClient();
        $client->request('GET', '/?prihlaska=zavreno');

        self::assertSelectorNotExists('form.reg-form');
        self::assertSelectorTextContains('.form-closed', 'Přihlášky jsou teď uzavřené');
    }
}
