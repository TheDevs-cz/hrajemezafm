<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Initial schema, the team catalog (24 FIFA clubs, 32 NHL teams) and the first edition with its two competitions.
 */
final class Version20261205120000 extends AbstractMigration
{
    /**
     * game, code, name, logo (AssetMapper path), position, badge background/foreground/accent, FIFA tier, NHL division.
     * Order and colours follow the prototype catalog (ECUP_CAT). Seattle Kraken has no logo and shows the badge.
     */
    private const array TEAMS = [
        ['fifa', 'PSG', 'Paris Saint-Germain', 'images/teams/fifa-PSG.png', 1, '#004170', '#ffffff', '#da291c', '5', null],
        ['fifa', 'RMA', 'Real Madrid', 'images/teams/fifa-RMA.png', 2, '#ffffff', '#1c2c5b', '#febe10', '5', null],
        ['fifa', 'MCI', 'Manchester City', 'images/teams/fifa-MCI.png', 3, '#6cabdd', '#1c2c5b', '#1c2c5b', '5', null],
        ['fifa', 'FCB', 'Bayern Mnichov', 'images/teams/fifa-FCB.png', 4, '#dc052d', '#ffffff', '#0066b2', '5', null],
        ['fifa', 'BAR', 'FC Barcelona', 'images/teams/fifa-BAR.png', 5, '#004d98', '#ffffff', '#a50044', '5', null],
        ['fifa', 'ARS', 'Arsenal', 'images/teams/fifa-ARS.png', 6, '#ef0107', '#ffffff', '#063672', '5', null],
        ['fifa', 'LIV', 'Liverpool', 'images/teams/fifa-LIV.png', 7, '#c8102e', '#ffffff', '#00b2a9', '5', null],
        ['fifa', 'ATM', 'Atlético Madrid', 'images/teams/fifa-ATM.png', 8, '#cb3524', '#ffffff', '#272e61', '5', null],
        ['fifa', 'JUV', 'Juventus', 'images/teams/fifa-JUV.png', 9, '#000000', '#ffffff', '#ffffff', '4.5', null],
        ['fifa', 'MUN', 'Manchester United', 'images/teams/fifa-MUN.png', 10, '#da291c', '#ffffff', '#fbe122', '4.5', null],
        ['fifa', 'CHE', 'Chelsea', 'images/teams/fifa-CHE.png', 11, '#034694', '#ffffff', '#dba111', '4.5', null],
        ['fifa', 'NAP', 'SSC Neapol', 'images/teams/fifa-NAP.png', 12, '#12a0d7', '#ffffff', '#003c82', '4.5', null],
        ['fifa', 'BVB', 'Borussia Dortmund', 'images/teams/fifa-BVB.png', 13, '#fde100', '#000000', '#000000', '4.5', null],
        ['fifa', 'ROM', 'AS Řím', 'images/teams/fifa-ROM.png', 14, '#8e1f2f', '#f0bc42', '#f0bc42', '4.5', null],
        ['fifa', 'TOT', 'Tottenham Hotspur', 'images/teams/fifa-TOT.png', 15, '#ffffff', '#132257', '#132257', '4.5', null],
        ['fifa', 'AVL', 'Aston Villa', 'images/teams/fifa-AVL.png', 16, '#670e36', '#ffffff', '#95bfe5', '4.5', null],
        ['fifa', 'INT', 'Inter Milán', 'images/teams/fifa-INT.png', 17, '#010e80', '#ffffff', '#000000', '4.5', null],
        ['fifa', 'B04', 'Bayer Leverkusen', 'images/teams/fifa-B04.png', 18, '#e32221', '#ffffff', '#000000', '4.5', null],
        ['fifa', 'NEW', 'Newcastle United', 'images/teams/fifa-NEW.png', 19, '#241f20', '#ffffff', '#ffffff', '4.5', null],
        ['fifa', 'GAL', 'Galatasaray', 'images/teams/fifa-GAL.png', 20, '#a90432', '#fdb912', '#fdb912', '4.5', null],
        ['fifa', 'BEN', 'SL Benfica', 'images/teams/fifa-BEN.png', 21, '#e83030', '#ffffff', '#ffffff', '4.5', null],
        ['fifa', 'POR', 'FC Porto', 'images/teams/fifa-POR.png', 22, '#00428c', '#ffffff', '#ffffff', '4.5', null],
        ['fifa', 'ACM', 'AC Milán', 'images/teams/fifa-ACM.png', 23, '#fb090b', '#000000', '#000000', '4.5', null],
        ['fifa', 'ATA', 'Atalanta', 'images/teams/fifa-ATA.png', 24, '#1e71b8', '#ffffff', '#000000', '4.5', null],
        ['nhl', 'BOS', 'Boston Bruins', 'images/teams/nhl-BOS.png', 1, '#000000', '#fcb514', '#fcb514', null, 'atlantic'],
        ['nhl', 'BUF', 'Buffalo Sabres', 'images/teams/nhl-BUF.png', 2, '#003087', '#ffffff', '#ffb81c', null, 'atlantic'],
        ['nhl', 'DET', 'Detroit Red Wings', 'images/teams/nhl-DET.png', 3, '#ce1126', '#ffffff', '#ffffff', null, 'atlantic'],
        ['nhl', 'FLA', 'Florida Panthers', 'images/teams/nhl-FLA.png', 4, '#c8102e', '#ffffff', '#041e42', null, 'atlantic'],
        ['nhl', 'MTL', 'Montreal Canadiens', 'images/teams/nhl-MTL.png', 5, '#af1e2d', '#ffffff', '#192168', null, 'atlantic'],
        ['nhl', 'OTT', 'Ottawa Senators', 'images/teams/nhl-OTT.png', 6, '#c52032', '#ffffff', '#000000', null, 'atlantic'],
        ['nhl', 'TBL', 'Tampa Bay Lightning', 'images/teams/nhl-TBL.png', 7, '#002868', '#ffffff', '#ffffff', null, 'atlantic'],
        ['nhl', 'TOR', 'Toronto Maple Leafs', 'images/teams/nhl-TOR.png', 8, '#00205b', '#ffffff', '#ffffff', null, 'atlantic'],
        ['nhl', 'CAR', 'Carolina Hurricanes', 'images/teams/nhl-CAR.png', 9, '#cc0000', '#ffffff', '#000000', null, 'metropolitan'],
        ['nhl', 'CBJ', 'Columbus Blue Jackets', 'images/teams/nhl-CBJ.png', 10, '#002654', '#ffffff', '#ce1126', null, 'metropolitan'],
        ['nhl', 'NJD', 'New Jersey Devils', 'images/teams/nhl-NJD.png', 11, '#ce1126', '#ffffff', '#000000', null, 'metropolitan'],
        ['nhl', 'NYI', 'New York Islanders', 'images/teams/nhl-NYI.png', 12, '#00539b', '#ffffff', '#f47d30', null, 'metropolitan'],
        ['nhl', 'NYR', 'New York Rangers', 'images/teams/nhl-NYR.png', 13, '#0038a8', '#ffffff', '#ce1126', null, 'metropolitan'],
        ['nhl', 'PHI', 'Philadelphia Flyers', 'images/teams/nhl-PHI.png', 14, '#f74902', '#000000', '#000000', null, 'metropolitan'],
        ['nhl', 'PIT', 'Pittsburgh Penguins', 'images/teams/nhl-PIT.png', 15, '#000000', '#fcb514', '#fcb514', null, 'metropolitan'],
        ['nhl', 'WSH', 'Washington Capitals', 'images/teams/nhl-WSH.png', 16, '#041e42', '#ffffff', '#c8102e', null, 'metropolitan'],
        ['nhl', 'CHI', 'Chicago Blackhawks', 'images/teams/nhl-CHI.png', 17, '#cf0a2c', '#ffffff', '#000000', null, 'central'],
        ['nhl', 'COL', 'Colorado Avalanche', 'images/teams/nhl-COL.png', 18, '#6f263d', '#ffffff', '#236192', null, 'central'],
        ['nhl', 'DAL', 'Dallas Stars', 'images/teams/nhl-DAL.png', 19, '#006847', '#ffffff', '#8f8f8c', null, 'central'],
        ['nhl', 'MIN', 'Minnesota Wild', 'images/teams/nhl-MIN.png', 20, '#154734', '#ffffff', '#a6192e', null, 'central'],
        ['nhl', 'NSH', 'Nashville Predators', 'images/teams/nhl-NSH.png', 21, '#ffb81c', '#041e42', '#041e42', null, 'central'],
        ['nhl', 'STL', 'St. Louis Blues', 'images/teams/nhl-STL.png', 22, '#002f87', '#fcb514', '#fcb514', null, 'central'],
        ['nhl', 'UTA', 'Utah Mammoth', 'images/teams/nhl-UTA.webp', 23, '#6cace4', '#010101', '#010101', null, 'central'],
        ['nhl', 'WPG', 'Winnipeg Jets', 'images/teams/nhl-WPG.png', 24, '#041e42', '#ffffff', '#ac162c', null, 'central'],
        ['nhl', 'ANA', 'Anaheim Ducks', 'images/teams/nhl-ANA.png', 25, '#f47a38', '#000000', '#b9975b', null, 'pacific'],
        ['nhl', 'CGY', 'Calgary Flames', 'images/teams/nhl-CGY.png', 26, '#c8102e', '#f1be48', '#f1be48', null, 'pacific'],
        ['nhl', 'EDM', 'Edmonton Oilers', 'images/teams/nhl-EDM.png', 27, '#041e42', '#ff4c00', '#ff4c00', null, 'pacific'],
        ['nhl', 'LAK', 'Los Angeles Kings', 'images/teams/nhl-LAK.png', 28, '#111111', '#a2aaad', '#a2aaad', null, 'pacific'],
        ['nhl', 'SJS', 'San Jose Sharks', 'images/teams/nhl-SJS.png', 29, '#006d75', '#ffffff', '#ea7200', null, 'pacific'],
        ['nhl', 'SEA', 'Seattle Kraken', null, 30, '#001628', '#99d9d9', '#99d9d9', null, 'pacific'],
        ['nhl', 'VAN', 'Vancouver Canucks', 'images/teams/nhl-VAN.png', 31, '#00205b', '#ffffff', '#00843d', null, 'pacific'],
        ['nhl', 'VGK', 'Vegas Golden Knights', 'images/teams/nhl-VGK.png', 32, '#333f42', '#b4975a', '#b4975a', null, 'pacific'],
    ];

    public function getDescription(): string
    {
        return 'Initial schema with the team catalog and the winter 2027 edition.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE edition (id UUID NOT NULL, name VARCHAR(100) NOT NULL, slug VARCHAR(100) NOT NULL, event_date DATE NOT NULL, venue VARCHAR(200) DEFAULT NULL, entry_fee_czk INT NOT NULL, registration_open BOOLEAN NOT NULL, is_active BOOLEAN NOT NULL, registration_counter INT NOT NULL, payment_account VARCHAR(64) DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_edition_slug ON edition (slug)');

        $this->addSql('CREATE TABLE competition (id UUID NOT NULL, edition_id UUID NOT NULL, game VARCHAR(10) NOT NULL, drawn_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, groups_closed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, group_rankings_snapshot JSON DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_competition_edition_game ON competition (edition_id, game)');
        $this->addSql('CREATE INDEX IDX_B50A2CB174281A5E ON competition (edition_id)');

        $this->addSql('CREATE TABLE team (id UUID NOT NULL, game VARCHAR(10) NOT NULL, code VARCHAR(3) NOT NULL, name VARCHAR(80) NOT NULL, logo VARCHAR(255) DEFAULT NULL, tier VARCHAR(5) DEFAULT NULL, division VARCHAR(20) DEFAULT NULL, position SMALLINT NOT NULL, badge_background VARCHAR(7) NOT NULL, badge_foreground VARCHAR(7) NOT NULL, badge_accent VARCHAR(7) NOT NULL, active BOOLEAN NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_team_game_code ON team (game, code)');

        $this->addSql('CREATE TABLE player (id UUID NOT NULL, competition_id UUID NOT NULL, edition_id UUID NOT NULL, registration_number INT NOT NULL, team_id UUID DEFAULT NULL, custom_team_name VARCHAR(80) DEFAULT NULL, custom_team_logo VARCHAR(255) DEFAULT NULL, nickname VARCHAR(60) NOT NULL, first_name VARCHAR(80) NOT NULL, last_name VARCHAR(80) NOT NULL, email VARCHAR(180) DEFAULT NULL, email_canonical VARCHAR(180) DEFAULT NULL, phone VARCHAR(40) DEFAULT NULL, age SMALLINT DEFAULT NULL, note VARCHAR(120) DEFAULT NULL, status VARCHAR(10) NOT NULL, seeded BOOLEAN NOT NULL, parental_consent BOOLEAN NOT NULL, gdpr_consent_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, paid_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, payment_confirmation_sent_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, anonymized_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_player_competition_team ON player (competition_id, team_id) WHERE (team_id IS NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX uniq_player_edition_email ON player (edition_id, email_canonical)');
        $this->addSql('CREATE UNIQUE INDEX uniq_player_edition_registration_number ON player (edition_id, registration_number)');
        $this->addSql('CREATE INDEX idx_player_competition_created_at ON player (competition_id, created_at)');
        $this->addSql('CREATE INDEX IDX_98197A657B39D312 ON player (competition_id)');
        $this->addSql('CREATE INDEX IDX_98197A6574281A5E ON player (edition_id)');
        $this->addSql('CREATE INDEX IDX_98197A65296CD8AE ON player (team_id)');

        $this->addSql('CREATE TABLE group_slot (id UUID NOT NULL, competition_id UUID NOT NULL, group_letter VARCHAR(1) NOT NULL, position SMALLINT NOT NULL, player_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_group_slot_position ON group_slot (competition_id, group_letter, position)');
        $this->addSql('CREATE UNIQUE INDEX uniq_group_slot_player ON group_slot (competition_id, player_id)');
        $this->addSql('CREATE INDEX IDX_85547B177B39D312 ON group_slot (competition_id)');
        $this->addSql('CREATE INDEX IDX_85547B1799E6F5DF ON group_slot (player_id)');

        $this->addSql('CREATE TABLE match_result (id UUID NOT NULL, competition_id UUID NOT NULL, stage VARCHAR(10) NOT NULL, match_key VARCHAR(3) NOT NULL, home_score SMALLINT NOT NULL, away_score SMALLINT NOT NULL, tie_winner VARCHAR(4) DEFAULT NULL, recorded_by VARCHAR(180) DEFAULT NULL, recorded_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_match_result_key ON match_result (competition_id, stage, match_key)');
        $this->addSql('CREATE INDEX IDX_B20538127B39D312 ON match_result (competition_id)');

        $this->addSql('CREATE TABLE partner (id UUID NOT NULL, edition_id UUID NOT NULL, name VARCHAR(120) NOT NULL, url VARCHAR(255) DEFAULT NULL, logo VARCHAR(255) DEFAULT NULL, type VARCHAR(10) NOT NULL, position INT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_partner_edition_position ON partner (edition_id, position)');
        $this->addSql('CREATE INDEX IDX_312B3E1674281A5E ON partner (edition_id)');

        $this->addSql('CREATE TABLE admin_user (id UUID NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, roles JSON NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, last_login_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_admin_user_email ON admin_user (email)');

        $this->addSql('CREATE TABLE audit_log (id UUID NOT NULL, actor VARCHAR(180) NOT NULL, action VARCHAR(64) NOT NULL, subject_type VARCHAR(64) NOT NULL, subject_id UUID DEFAULT NULL, payload JSON NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_audit_log_created_at ON audit_log (created_at)');

        $this->addSql('CREATE TABLE sessions (sess_id VARCHAR(128) NOT NULL, sess_data BYTEA NOT NULL, sess_lifetime INT NOT NULL, sess_time INT NOT NULL, PRIMARY KEY (sess_id))');
        $this->addSql('CREATE INDEX sess_lifetime_idx ON sessions (sess_lifetime)');

        $this->addSql('CREATE TABLE messenger_messages (id BIGINT GENERATED BY DEFAULT AS IDENTITY NOT NULL, body TEXT NOT NULL, headers TEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, available_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, delivered_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 ON messenger_messages (queue_name, available_at, delivered_at, id)');

        $this->addSql('ALTER TABLE competition ADD CONSTRAINT FK_B50A2CB174281A5E FOREIGN KEY (edition_id) REFERENCES edition (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE player ADD CONSTRAINT FK_98197A657B39D312 FOREIGN KEY (competition_id) REFERENCES competition (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE player ADD CONSTRAINT FK_98197A6574281A5E FOREIGN KEY (edition_id) REFERENCES edition (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE player ADD CONSTRAINT FK_98197A65296CD8AE FOREIGN KEY (team_id) REFERENCES team (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE group_slot ADD CONSTRAINT FK_85547B177B39D312 FOREIGN KEY (competition_id) REFERENCES competition (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE group_slot ADD CONSTRAINT FK_85547B1799E6F5DF FOREIGN KEY (player_id) REFERENCES player (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE match_result ADD CONSTRAINT FK_B20538127B39D312 FOREIGN KEY (competition_id) REFERENCES competition (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE partner ADD CONSTRAINT FK_312B3E1674281A5E FOREIGN KEY (edition_id) REFERENCES edition (id) NOT DEFERRABLE');

        foreach (self::TEAMS as [$game, $code, $name, $logo, $position, $background, $foreground, $accent, $tier, $division]) {
            $this->addSql(
                'INSERT INTO team (id, game, code, name, logo, tier, division, position, badge_background, badge_foreground, badge_accent, active) VALUES (gen_random_uuid(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, true)',
                [$game, $code, $name, $logo, $tier, $division, $position, $background, $foreground, $accent],
            );
        }

        $this->addSql("INSERT INTO edition (id, name, slug, event_date, venue, entry_fee_czk, registration_open, is_active, registration_counter, payment_account, created_at) VALUES (gen_random_uuid(), 'Zimní edice 2027', 'zimni-edice-2027', '2027-01-16', null, 350, true, true, 0, null, NOW())");
        $this->addSql("INSERT INTO competition (id, edition_id, game) SELECT gen_random_uuid(), id, 'fifa' FROM edition WHERE slug = 'zimni-edice-2027'");
        $this->addSql("INSERT INTO competition (id, edition_id, game) SELECT gen_random_uuid(), id, 'nhl' FROM edition WHERE slug = 'zimni-edice-2027'");
    }

    public function down(Schema $schema): void
    {
        foreach (['messenger_messages', 'sessions', 'audit_log', 'admin_user', 'partner', 'match_result', 'group_slot', 'player', 'team', 'competition', 'edition'] as $table) {
            $this->addSql('DROP TABLE '.$table);
        }
    }
}
