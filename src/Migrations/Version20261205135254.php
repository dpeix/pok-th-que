<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261205135254 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE card (name_fr VARCHAR(255) DEFAULT NULL, name_en VARCHAR(255) DEFAULT NULL, image_fr VARCHAR(255) DEFAULT NULL, image_en VARCHAR(255) DEFAULT NULL, category VARCHAR(50) DEFAULT NULL, rarity VARCHAR(100) DEFAULT NULL, hp INT DEFAULT NULL, types JSON NOT NULL, stage VARCHAR(50) DEFAULT NULL, illustrator VARCHAR(255) DEFAULT NULL, dex_ids JSON NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id VARCHAR(50) NOT NULL, local_id VARCHAR(20) NOT NULL, set_id VARCHAR(50) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_161498D325B3548 ON card (name_fr)');
        $this->addSql('CREATE INDEX IDX_161498D33D773AC4 ON card (name_en)');
        $this->addSql('CREATE INDEX IDX_161498D310FB0D18 ON card (set_id)');
        $this->addSql('CREATE TABLE card_pokemon (card_id VARCHAR(50) NOT NULL, pokemon_id INT NOT NULL, PRIMARY KEY (card_id, pokemon_id))');
        $this->addSql('CREATE INDEX IDX_35C61A854ACC9A20 ON card_pokemon (card_id)');
        $this->addSql('CREATE INDEX IDX_35C61A852FE71C3E ON card_pokemon (pokemon_id)');
        $this->addSql('CREATE TABLE card_set (name_fr VARCHAR(255) DEFAULT NULL, name_en VARCHAR(255) DEFAULT NULL, serie_id VARCHAR(50) NOT NULL, serie_name VARCHAR(255) NOT NULL, release_date DATE DEFAULT NULL, logo_url VARCHAR(255) DEFAULT NULL, symbol_url VARCHAR(255) DEFAULT NULL, card_count_total INT NOT NULL, card_count_official INT NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id VARCHAR(50) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE pokemon (name_fr VARCHAR(100) NOT NULL, name_en VARCHAR(100) NOT NULL, generation INT DEFAULT NULL, height INT DEFAULT NULL, weight INT DEFAULT NULL, types JSON NOT NULL, stats JSON NOT NULL, sprite_url VARCHAR(255) DEFAULT NULL, artwork_url VARCHAR(255) DEFAULT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id INT NOT NULL, slug VARCHAR(100) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_62DC90F3989D9B62 ON pokemon (slug)');
        $this->addSql('ALTER TABLE card ADD CONSTRAINT FK_161498D310FB0D18 FOREIGN KEY (set_id) REFERENCES card_set (id) NOT DEFERRABLE');
        $this->addSql('ALTER TABLE card_pokemon ADD CONSTRAINT FK_35C61A854ACC9A20 FOREIGN KEY (card_id) REFERENCES card (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE card_pokemon ADD CONSTRAINT FK_35C61A852FE71C3E FOREIGN KEY (pokemon_id) REFERENCES pokemon (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE card DROP CONSTRAINT FK_161498D310FB0D18');
        $this->addSql('ALTER TABLE card_pokemon DROP CONSTRAINT FK_35C61A854ACC9A20');
        $this->addSql('ALTER TABLE card_pokemon DROP CONSTRAINT FK_35C61A852FE71C3E');
        $this->addSql('DROP TABLE card');
        $this->addSql('DROP TABLE card_pokemon');
        $this->addSql('DROP TABLE card_set');
        $this->addSql('DROP TABLE pokemon');
    }
}
