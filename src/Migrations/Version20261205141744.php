<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261205141744 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add moves, version groups, and the details and evolutions of the Pokémon';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE move (slug VARCHAR(100) NOT NULL, name_fr VARCHAR(100) NOT NULL, name_en VARCHAR(100) NOT NULL, type VARCHAR(30) NOT NULL, damage_class VARCHAR(30) DEFAULT NULL, power INT DEFAULT NULL, accuracy INT DEFAULT NULL, pp INT DEFAULT NULL, description_fr TEXT DEFAULT NULL, description_en TEXT DEFAULT NULL, id INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_EF3E3778989D9B62 ON move (slug)');
        $this->addSql('CREATE TABLE version_group (slug VARCHAR(100) NOT NULL, generation INT NOT NULL, sort_order INT NOT NULL, name_fr VARCHAR(255) NOT NULL, name_en VARCHAR(255) NOT NULL, versions JSON NOT NULL, id INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6A1C90C0989D9B62 ON version_group (slug)');
        $this->addSql('ALTER TABLE pokemon ADD genus_fr VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE pokemon ADD genus_en VARCHAR(100) DEFAULT NULL');
        // Existing rows get an empty list until the next import.
        $this->addSql('ALTER TABLE pokemon ADD descriptions JSON DEFAULT \'[]\' NOT NULL');
        $this->addSql('ALTER TABLE pokemon ALTER descriptions DROP DEFAULT');
        $this->addSql('ALTER TABLE pokemon ADD learnset JSON DEFAULT \'[]\' NOT NULL');
        $this->addSql('ALTER TABLE pokemon ALTER learnset DROP DEFAULT');
        $this->addSql('ALTER TABLE pokemon ADD evolution_chain_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE pokemon ADD evolves_from_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE pokemon ADD evolution_condition JSON DEFAULT NULL');
        $this->addSql('CREATE INDEX IDX_62DC90F3E417AC09 ON pokemon (evolution_chain_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE move');
        $this->addSql('DROP TABLE version_group');
        $this->addSql('DROP INDEX IDX_62DC90F3E417AC09');
        $this->addSql('ALTER TABLE pokemon DROP genus_fr');
        $this->addSql('ALTER TABLE pokemon DROP genus_en');
        $this->addSql('ALTER TABLE pokemon DROP descriptions');
        $this->addSql('ALTER TABLE pokemon DROP learnset');
        $this->addSql('ALTER TABLE pokemon DROP evolution_chain_id');
        $this->addSql('ALTER TABLE pokemon DROP evolves_from_id');
        $this->addSql('ALTER TABLE pokemon DROP evolution_condition');
    }
}
