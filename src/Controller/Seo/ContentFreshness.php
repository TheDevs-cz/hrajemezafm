<?php

declare(strict_types=1);

namespace App\Controller\Seo;

use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * When pages last changed, for `<lastmod>` in the sitemap: the live pages change with the tournament data of the
 * active edition (registrations, payments, draw, results, partners), every page also changes with its template
 * (file time of the deployed template).
 */
final readonly class ContentFreshness
{
    public function __construct(
        private Connection $connection,
        #[Autowire('%kernel.project_dir%/templates')]
        private string $templateDir,
    ) {
    }

    /**
     * The latest change of the active edition's public data, or null without an active edition.
     */
    public function tournamentData(): ?\DateTimeImmutable
    {
        $value = $this->connection->fetchOne(<<<'SQL'
            SELECT GREATEST(
                e.created_at,
                (SELECT MAX(GREATEST(p.created_at, p.paid_at)) FROM player p WHERE p.edition_id = e.id),
                (SELECT MAX(GREATEST(c.drawn_at, c.groups_closed_at)) FROM competition c WHERE c.edition_id = e.id),
                (SELECT MAX(m.recorded_at) FROM match_result m JOIN competition c ON c.id = m.competition_id WHERE c.edition_id = e.id),
                (SELECT MAX(pa.created_at) FROM partner pa WHERE pa.edition_id = e.id)
            )
            FROM edition e
            WHERE e.is_active
            SQL);

        return \is_string($value) ? new \DateTimeImmutable($value) : null;
    }

    /**
     * Modification time of templates/<name>, or null when it cannot be read.
     */
    public function template(string $name): ?\DateTimeImmutable
    {
        $time = @filemtime($this->templateDir.'/'.$name);

        return false === $time ? null : new \DateTimeImmutable('@'.$time);
    }
}
