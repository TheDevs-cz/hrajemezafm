<?php

declare(strict_types=1);

namespace App\Command\AddPartner;

use App\Entity\Partner;
use App\Exception\InvalidPartnerUrl;
use App\Exception\PartnerNameRequired;
use App\Repository\EditionRepository;
use App\Repository\PartnerRepository;
use App\Service\Audit\AuditTrail;
use App\Service\Identity\ProvideIdentity;
use App\Service\Upload\LogoUploader;
use App\Service\Upload\UploadTarget;
use Psr\Clock\ClockInterface;
use App\Service\Text\Text;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler]
final readonly class AddPartnerHandler
{
    public function __construct(
        private EditionRepository $editions,
        private PartnerRepository $partners,
        private LogoUploader $uploader,
        private AuditTrail $audit,
        private ProvideIdentity $identity,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(AddPartnerCommand $command): Uuid
    {
        $edition = $this->editions->lockActiveForWrite();

        $name = trim($command->name);
        if ('' === $name) {
            throw new PartnerNameRequired();
        }
        $url = self::normalizeUrl($command->url);

        $partner = new Partner(
            $this->identity->next(),
            $edition,
            $name,
            $url,
            null === $command->logo ? null : $this->uploader->store($command->logo, UploadTarget::Partners),
            $command->type,
            $this->partners->nextPosition($edition),
            \DateTimeImmutable::createFromInterface($this->clock->now()),
        );
        $this->partners->save($partner);

        $this->audit->record('partner.added', 'partner', $partner->id, ['name' => $partner->name, 'type' => $partner->type->value]);

        return $partner->id;
    }

    /**
     * „pivovar.cz“ becomes „https://pivovar.cz“ (brief §6.6); only http(s) links are accepted.
     */
    private static function normalizeUrl(?string $url): ?string
    {
        $url = Text::nullIfBlank($url);
        if (null === $url) {
            return null;
        }
        if (1 !== preg_match('~^[a-z][a-z0-9+.-]*://~i', $url)) {
            $url = 'https://'.$url;
        }
        if (false === filter_var($url, \FILTER_VALIDATE_URL) || !\in_array(strtolower((string) parse_url($url, \PHP_URL_SCHEME)), ['http', 'https'], true)) {
            throw new InvalidPartnerUrl();
        }

        return $url;
    }
}
