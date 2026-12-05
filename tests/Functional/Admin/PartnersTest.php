<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use Symfony\Component\DomCrawler\Field\FileFormField;

final class PartnersTest extends AdminWebTestCase
{
    public function testAddWithLogoAndDeleteAfterConfirmation(): void
    {
        $this->signIn();
        $crawler = $this->get('/admin/partneri');
        self::assertSelectorTextSame('.a-empty', 'Zatím žádní partneři. Na webu se zobrazují zástupné texty.');

        $logo = sys_get_temp_dir().'/partner-logo-'.bin2hex(random_bytes(4)).'.png';
        imagepng(imagecreatetruecolor(120, 40), $logo);
        $form = $crawler->selectButton('Přidat partnera')->form(['nazev' => 'Pivovar Radegast', 'web' => 'radegast.cz', 'typ' => 'title']);
        $field = $form['logo'];
        self::assertInstanceOf(FileFormField::class, $field);
        $field->upload($logo);
        $this->client->submit($form);
        $crawler = $this->client->followRedirect();
        unlink($logo);

        $this->assertFlash('Pivovar Radegast přidán mezi partnery, na webu už je vidět.');
        $row = $crawler->filter('.a-partner');
        self::assertCount(1, $row);
        self::assertSame('Pivovar Radegast', $row->filter('.a-partner__name')->text());
        self::assertSame('https://radegast.cz', $row->filter('.a-partner__url')->text());
        self::assertSame('Titulární partner', $row->filter('.a-partner__type')->text());
        self::assertStringContainsString('/uploads/partners/', (string) $row->filter('img')->attr('src'));

        $crawler = $this->client->click($crawler->selectLink('Smazat')->link());
        self::assertSelectorTextSame('.a-partner .a-confirm', 'Opravdu odebrat?');
        self::assertCount(1, $crawler->filter('.a-partner'));

        $this->press($crawler, 'Ano, odebrat');
        $this->assertFlash('Pivovar Radegast odebrán z partnerů.');
        self::assertSelectorNotExists('.a-partner');
    }

    public function testNameIsRequiredAndTheInputStays(): void
    {
        $this->signIn();

        $crawler = $this->press($this->get('/admin/partneri'), 'Přidat partnera', ['nazev' => ' ', 'web' => 'pivovar.cz', 'typ' => 'title']);

        $this->assertFlash('Vyplň název partnera.', 'error');
        self::assertSame('pivovar.cz', $crawler->filter('input[name="web"]')->attr('value'));
        self::assertSame('title', $crawler->filter('select[name="typ"] option[selected]')->attr('value'));
        self::assertSelectorNotExists('.a-partner');
    }

    public function testUnknownPartnerIsNotFound(): void
    {
        $this->signIn();

        $this->client->request('GET', '/admin/partneri/0193a1c4-8a7e-7cc3-9a4b-3f1d2e3c4b5a/smazat');

        self::assertResponseStatusCodeSame(404);
    }
}
