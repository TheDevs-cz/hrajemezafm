<?php

declare(strict_types=1);

namespace App\Tests\Functional\Seo;

use App\Command\SetRegistrationOpen\SetRegistrationOpenCommand;
use App\Tournament\Game;

final class LlmsTxtTest extends SeoWebTestCase
{
    public function testSummaryForAnswerEngines(): void
    {
        $this->register(Game::Nhl, overrides: ['firstName' => 'Soukromé', 'lastName' => 'Příjmení', 'email' => 'tajny@example.test']);

        $this->client->request('GET', '/llms.txt');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/plain; charset=UTF-8');
        $this->assertNoCookies('/llms.txt');
        $text = (string) $this->client->getResponse()->getContent();

        self::assertStringStartsWith("# Stovky × Polárka eCup\n\n> ", $text);
        foreach ([
            'sobota 16. 1. 2027',
            '9:00–17:45',
            'Frýdek-Místek',
            'Startovné: 350 Kč včetně vstupenky',
            'Kapacita: 24 hráčů v každé soutěži, celkem 48',
            'hráči mladší 18 let potřebují souhlas rodiče',
            'Stav přihlášek: otevřené. FIFA Cup: 0 z 24 míst obsazeno, NHL Cup: 1 z 24 míst obsazeno.',
            '### Kolik stojí startovné?',
            'samostatné nájezdy',
            self::base().'/#prihlaska',
            '[Pravidla turnaje]('.self::base().'/pravidla)',
            '[Skupina D]('.self::base().'/skupina/d)',
            self::base().'/souhlas-zakonneho-zastupce',
        ] as $fact) {
            self::assertStringContainsString($fact, $text);
        }
        foreach (['Soukromé', 'Příjmení', 'tajny@example.test', '&amp;', '<'] as $private) {
            self::assertStringNotContainsString($private, $text);
        }
    }

    public function testClosedRegistration(): void
    {
        $this->dispatch(new SetRegistrationOpenCommand(false));

        $this->client->request('GET', '/llms.txt');

        self::assertStringContainsString('Stav přihlášek: uzavřené.', (string) $this->client->getResponse()->getContent());
    }
}
