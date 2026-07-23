<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260723083008 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE article_translation (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, locale VARCHAR(2) NOT NULL, title VARCHAR(500) NOT NULL, summary CLOB DEFAULT NULL, article_id INTEGER NOT NULL, CONSTRAINT FK_2EEA2F087294869C FOREIGN KEY (article_id) REFERENCES article (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_2EEA2F087294869C ON article_translation (article_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_article_locale ON article_translation (article_id, locale)');
        $this->addSql('ALTER TABLE article ADD COLUMN language VARCHAR(2) DEFAULT \'nl\' NOT NULL');
        $this->addSql('ALTER TABLE source ADD COLUMN language VARCHAR(2) DEFAULT \'nl\' NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE article_translation');
        $this->addSql('CREATE TEMPORARY TABLE __temp__article AS SELECT id, title, url, summary, published_at, image_url, created_at, source_id, category_id FROM article');
        $this->addSql('DROP TABLE article');
        $this->addSql('CREATE TABLE article (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, title VARCHAR(500) NOT NULL, url VARCHAR(700) NOT NULL, summary CLOB DEFAULT NULL, published_at DATETIME NOT NULL, image_url VARCHAR(700) DEFAULT NULL, created_at DATETIME NOT NULL, source_id INTEGER NOT NULL, category_id INTEGER DEFAULT NULL, CONSTRAINT FK_23A0E66953C1C61 FOREIGN KEY (source_id) REFERENCES source (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_23A0E6612469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO article (id, title, url, summary, published_at, image_url, created_at, source_id, category_id) SELECT id, title, url, summary, published_at, image_url, created_at, source_id, category_id FROM __temp__article');
        $this->addSql('DROP TABLE __temp__article');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_23A0E66F47645AE ON article (url)');
        $this->addSql('CREATE INDEX IDX_23A0E66953C1C61 ON article (source_id)');
        $this->addSql('CREATE INDEX IDX_23A0E6612469DE2 ON article (category_id)');
        $this->addSql('CREATE INDEX idx_article_published_at ON article (published_at)');
        $this->addSql('CREATE TEMPORARY TABLE __temp__source AS SELECT id, name, feed_url, region, country, active, last_fetched_at, category_id FROM source');
        $this->addSql('DROP TABLE source');
        $this->addSql('CREATE TABLE source (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(180) NOT NULL, feed_url VARCHAR(500) NOT NULL, region VARCHAR(80) DEFAULT NULL, country VARCHAR(2) DEFAULT \'NL\' NOT NULL, active BOOLEAN DEFAULT 1 NOT NULL, last_fetched_at DATETIME DEFAULT NULL, category_id INTEGER DEFAULT NULL, CONSTRAINT FK_5F8A7F7312469DE2 FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO source (id, name, feed_url, region, country, active, last_fetched_at, category_id) SELECT id, name, feed_url, region, country, active, last_fetched_at, category_id FROM __temp__source');
        $this->addSql('DROP TABLE __temp__source');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_5F8A7F736FAD93B ON source (feed_url)');
        $this->addSql('CREATE INDEX IDX_5F8A7F7312469DE2 ON source (category_id)');
    }
}
