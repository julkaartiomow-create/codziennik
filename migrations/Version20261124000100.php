<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261124000100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tworzy podstawowy model aplikacji Codziennik.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE "user" (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, roles CLOB NOT NULL, timezone VARCHAR(50) NOT NULL, active BOOLEAN NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_USER_EMAIL ON "user" (email)');
        $this->addSql('CREATE TABLE category (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, owner_id INTEGER DEFAULT NULL, name VARCHAR(100) NOT NULL, description CLOB DEFAULT NULL, color VARCHAR(7) DEFAULT NULL, icon VARCHAR(50) DEFAULT NULL, created_at DATETIME NOT NULL, CONSTRAINT FK_CATEGORY_OWNER FOREIGN KEY (owner_id) REFERENCES "user" (id) ON UPDATE NO ACTION ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_64C19C17E3C61F9 ON category (owner_id)');
        $this->addSql('CREATE TABLE habit (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, owner_id INTEGER NOT NULL, category_id INTEGER DEFAULT NULL, name VARCHAR(150) NOT NULL, description CLOB DEFAULT NULL, start_date DATE NOT NULL, end_date DATE DEFAULT NULL, status VARCHAR(20) NOT NULL, color VARCHAR(7) DEFAULT NULL, icon VARCHAR(50) DEFAULT NULL, sort_order INTEGER NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, CONSTRAINT FK_HABIT_OWNER FOREIGN KEY (owner_id) REFERENCES "user" (id) ON UPDATE NO ACTION ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_HABIT_CATEGORY FOREIGN KEY (category_id) REFERENCES category (id) ON UPDATE NO ACTION ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_44FE21727E3C61F9 ON habit (owner_id)');
        $this->addSql('CREATE INDEX IDX_44FE217212469DE2 ON habit (category_id)');
        $this->addSql('CREATE TABLE habit_schedule (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, habit_id INTEGER NOT NULL, frequency_type VARCHAR(30) NOT NULL, weekly_target SMALLINT DEFAULT NULL, monday BOOLEAN NOT NULL, tuesday BOOLEAN NOT NULL, wednesday BOOLEAN NOT NULL, thursday BOOLEAN NOT NULL, friday BOOLEAN NOT NULL, saturday BOOLEAN NOT NULL, sunday BOOLEAN NOT NULL, valid_from DATE NOT NULL, valid_to DATE DEFAULT NULL, created_at DATETIME NOT NULL, CONSTRAINT FK_SCHEDULE_HABIT FOREIGN KEY (habit_id) REFERENCES habit (id) ON UPDATE NO ACTION ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_3FF9D4FEE7AEB3B2 ON habit_schedule (habit_id)');
        $this->addSql('CREATE TABLE habit_completion (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, habit_id INTEGER NOT NULL, completion_date DATE NOT NULL, completed_at DATETIME NOT NULL, note CLOB DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, CONSTRAINT FK_COMPLETION_HABIT FOREIGN KEY (habit_id) REFERENCES habit (id) ON UPDATE NO ACTION ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_HABIT_COMPLETION_DAY ON habit_completion (habit_id, completion_date)');
        $this->addSql('CREATE TABLE habit_schedule_history (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, habit_id INTEGER NOT NULL, old_schedule_id INTEGER DEFAULT NULL, new_schedule_id INTEGER NOT NULL, changed_by_id INTEGER NOT NULL, changed_at DATETIME NOT NULL, reason CLOB DEFAULT NULL, CONSTRAINT FK_HISTORY_HABIT FOREIGN KEY (habit_id) REFERENCES habit (id) ON UPDATE NO ACTION ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_HISTORY_OLD FOREIGN KEY (old_schedule_id) REFERENCES habit_schedule (id) ON UPDATE NO ACTION ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_HISTORY_NEW FOREIGN KEY (new_schedule_id) REFERENCES habit_schedule (id) ON UPDATE NO ACTION ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_HISTORY_USER FOREIGN KEY (changed_by_id) REFERENCES "user" (id) ON UPDATE NO ACTION ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_F773D79EE7AEB3B2 ON habit_schedule_history (habit_id)');
        $this->addSql('CREATE INDEX IDX_F773D79E28649D11 ON habit_schedule_history (old_schedule_id)');
        $this->addSql('CREATE INDEX IDX_F773D79E360473AD ON habit_schedule_history (new_schedule_id)');
        $this->addSql('CREATE INDEX IDX_F773D79E828AD0A0 ON habit_schedule_history (changed_by_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE habit_schedule_history');
        $this->addSql('DROP TABLE habit_completion');
        $this->addSql('DROP TABLE habit_schedule');
        $this->addSql('DROP TABLE habit');
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE "user"');
    }
}
