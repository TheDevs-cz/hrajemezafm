<?php

declare(strict_types=1);

namespace App\Tests\Integration\Command;

use App\Command\AddPartner\AddPartnerCommand;
use App\Command\AnonymizeEdition\AnonymizeEditionCommand;
use App\Command\DeletePartner\DeletePartnerCommand;
use App\Command\DeletePlayer\DeletePlayerCommand;
use App\Command\EditPlayer\EditPlayerCommand;
use App\Command\SetRegistrationOpen\SetRegistrationOpenCommand;
use App\Entity\PartnerType;
use App\Repository\PartnerRepository;
use App\Repository\PlayerRepository;
use App\Service\Demo\DemoTournament;
use App\Tests\Support\IntegrationTestCase;
use App\Tournament\Game;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Uid\Uuid;

/**
 * Uploaded logos are stored by the handler and deleted after commit once nothing points at them.
 */
final class LogoLifecycleTest extends IntegrationTestCase
{
    private string $uploadDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uploadDir = self::getContainer()->getParameter('app.upload_dir');
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->uploadDir);

        parent::tearDown();
    }

    public function testPartnerLogoIsDeletedWithThePartner(): void
    {
        $id = $this->dispatchCommand(new AddPartnerCommand('Pivovar', null, PartnerType::Partner, $this->png()));
        self::assertInstanceOf(Uuid::class, $id);
        $logo = $this->serviceOf(PartnerRepository::class)->listInEdition($this->activeEdition())[0]->logo;
        self::assertNotNull($logo);
        self::assertMatchesRegularExpression('~^uploads/partners/[0-9a-f]{32}\.png$~', $logo);
        self::assertFileExists($this->file($logo));

        $this->dispatchCommand(new DeletePartnerCommand($id));

        self::assertFileDoesNotExist($this->file($logo));
    }

    public function testCustomTeamLogoIsReplacedRemovedAndReleased(): void
    {
        $playerId = $this->tournament()->register(Game::Fifa, 'PSG');

        $this->dispatchCommand($this->edit($playerId, ['customTeamLogo' => $this->png()]));
        $first = $this->logoOf($playerId);
        self::assertFileExists($this->file($first));

        $this->dispatchCommand($this->edit($playerId, ['customTeamLogo' => $this->png()]));
        $second = $this->logoOf($playerId);
        self::assertNotSame($first, $second);
        self::assertFileDoesNotExist($this->file($first));
        self::assertFileExists($this->file($second));

        // Saving again without a new file keeps the logo.
        $this->dispatchCommand($this->edit($playerId, []));
        self::assertSame($second, $this->logoOf($playerId));

        $this->dispatchCommand($this->edit($playerId, ['removeCustomTeamLogo' => true]));
        self::assertNull($this->serviceOf(PlayerRepository::class)->get($playerId)->customTeamLogo);
        self::assertFileDoesNotExist($this->file($second));

        $this->dispatchCommand($this->edit($playerId, ['customTeamLogo' => $this->png()]));
        $third = $this->logoOf($playerId);
        $this->dispatchCommand(new DeletePlayerCommand($playerId));
        self::assertFileDoesNotExist($this->file($third));
    }

    public function testSwitchingBackToACatalogTeamReleasesTheLogo(): void
    {
        $playerId = $this->tournament()->register(Game::Fifa, 'PSG');
        $this->dispatchCommand($this->edit($playerId, ['customTeamLogo' => $this->png()]));
        $logo = $this->logoOf($playerId);

        $this->dispatchCommand($this->edit($playerId, ['customTeam' => false, 'teamCode' => 'RMA']));

        self::assertFileDoesNotExist($this->file($logo));
    }

    public function testAnonymisationDeletesTheCustomTeamLogo(): void
    {
        $playerId = $this->tournament()->register(Game::Fifa, 'PSG');
        $this->dispatchCommand($this->edit($playerId, ['customTeamLogo' => $this->png()]));
        $logo = $this->logoOf($playerId);

        $this->dispatchCommand(new AnonymizeEditionCommand('zimni-edice-2027'));

        self::assertFileDoesNotExist($this->file($logo));
        self::assertNull($this->serviceOf(PlayerRepository::class)->get($playerId)->customTeamLogo);
    }

    public function testDemoResetDeletesLogosRightAway(): void
    {
        $playerId = $this->tournament()->register(Game::Fifa, 'PSG');
        $this->dispatchCommand($this->edit($playerId, ['customTeamLogo' => $this->png()]));
        $playerLogo = $this->logoOf($playerId);
        $this->dispatchCommand(new AddPartnerCommand('Pivovar', null, PartnerType::Partner, $this->png()));
        $partnerLogo = (string) $this->serviceOf(PartnerRepository::class)->listInEdition($this->activeEdition())[0]->logo;

        $this->serviceOf(DemoTournament::class)->reset();

        self::assertFileDoesNotExist($this->file($playerLogo));
        self::assertFileDoesNotExist($this->file($partnerLogo));

        // Nothing is left buffered for the next, unrelated command.
        $this->dispatchCommand(new SetRegistrationOpenCommand(true));
        self::assertQueuedEmailCount(2);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function edit(Uuid $playerId, array $overrides): EditPlayerCommand
    {
        $player = $this->serviceOf(PlayerRepository::class)->get($playerId);

        return new EditPlayerCommand(...[
            'playerId' => $playerId,
            'nickname' => $player->nickname,
            'note' => $player->note,
            'firstName' => $player->firstName,
            'lastName' => $player->lastName,
            'email' => (string) $player->email,
            'phone' => $player->phone,
            'age' => $player->age,
            'parentalConsent' => $player->parentalConsent,
            'teamCode' => null,
            'customTeam' => true,
            'customTeamName' => 'Baník Ostrava',
            'customTeamLogo' => null,
            'removeCustomTeamLogo' => false,
            'seeded' => $player->seeded,
            ...$overrides,
        ]);
    }

    private function logoOf(Uuid $playerId): string
    {
        $logo = $this->serviceOf(PlayerRepository::class)->get($playerId)->customTeamLogo;
        self::assertNotNull($logo);

        return $logo;
    }

    private function file(string $publicPath): string
    {
        return $this->uploadDir.'/'.substr($publicPath, \strlen('uploads/'));
    }

    private function png(): \SplFileInfo
    {
        $image = imagecreatetruecolor(64, 64);
        \assert(false !== $image);
        $path = (string) tempnam(sys_get_temp_dir(), 'logo');
        imagepng($image, $path);

        return new \SplFileInfo($path);
    }
}
