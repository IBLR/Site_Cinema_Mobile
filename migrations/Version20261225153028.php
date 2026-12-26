<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225153028 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE app_user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE booking (id INT AUTO_INCREMENT NOT NULL, booking_reference VARCHAR(50) NOT NULL, customer_email VARCHAR(180) NOT NULL, customer_first_name VARCHAR(100) NOT NULL, customer_last_name VARCHAR(100) NOT NULL, status VARCHAR(20) NOT NULL, total_amount INT NOT NULL, stripe_session_id VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, expires_at DATETIME DEFAULT NULL, paid_at DATETIME DEFAULT NULL, ticket_sent_at DATETIME DEFAULT NULL, screening_id INT NOT NULL, user_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_E00CEDDE3D918210 (booking_reference), UNIQUE INDEX UNIQ_E00CEDDE1A314A57 (stripe_session_id), INDEX idx_booking_customer_email (customer_email), INDEX idx_booking_status_expires (status, expires_at), INDEX idx_booking_screening_status (screening_id, status), INDEX IDX_E00CEDDE70F5295D (screening_id), INDEX IDX_E00CEDDEA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE booking_snack (id INT AUTO_INCREMENT NOT NULL, snack_name VARCHAR(100) NOT NULL, quantity INT NOT NULL, unit_price INT NOT NULL, booking_id INT NOT NULL, snack_id INT NOT NULL, UNIQUE INDEX uniq_booking_snack_item (booking_id, snack_id), INDEX IDX_EF7031243301C60 (booking_id), INDEX IDX_EF703124F469C3E0 (snack_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE booking_ticket (id INT AUTO_INCREMENT NOT NULL, ticket_name VARCHAR(100) NOT NULL, quantity INT NOT NULL, unit_price INT NOT NULL, booking_id INT NOT NULL, ticket_type_id INT NOT NULL, UNIQUE INDEX uniq_booking_ticket_type (booking_id, ticket_type_id), INDEX IDX_2C3A965D3301C60 (booking_id), INDEX IDX_2C3A965DC980D5C1 (ticket_type_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE genre (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, UNIQUE INDEX UNIQ_835033F85E237E06 (name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE location (id INT AUTO_INCREMENT NOT NULL, city VARCHAR(100) NOT NULL, postal_code VARCHAR(10) NOT NULL, address VARCHAR(255) NOT NULL, is_active TINYINT DEFAULT 1 NOT NULL, INDEX idx_location_active (is_active), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE movie (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, synopsis LONGTEXT NOT NULL, duration_minutes INT NOT NULL, release_year INT NOT NULL, poster_public_id VARCHAR(255) DEFAULT NULL, is_active TINYINT DEFAULT 1 NOT NULL, INDEX idx_movie_active (is_active), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE movie_genre (movie_id INT NOT NULL, genre_id INT NOT NULL, INDEX IDX_FD1229648F93B6FC (movie_id), INDEX IDX_FD1229644296D31F (genre_id), PRIMARY KEY (movie_id, genre_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE screening (id INT AUTO_INCREMENT NOT NULL, date_time DATETIME NOT NULL, end_time DATETIME NOT NULL, max_capacity INT NOT NULL, status VARCHAR(20) DEFAULT \'scheduled\' NOT NULL, movie_id INT NOT NULL, location_id INT NOT NULL, INDEX idx_screening_location_interval (location_id, date_time, end_time), INDEX idx_screening_movie_status_date (movie_id, status, date_time), INDEX IDX_B708297D8F93B6FC (movie_id), INDEX IDX_B708297D64D218E (location_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE snack (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, description LONGTEXT DEFAULT NULL, price INT NOT NULL, stock INT DEFAULT 0 NOT NULL, image_public_id VARCHAR(255) DEFAULT NULL, is_active TINYINT DEFAULT 1 NOT NULL, INDEX idx_snack_active (is_active), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ticket_type (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, price INT NOT NULL, is_active TINYINT DEFAULT 1 NOT NULL, INDEX idx_ticket_type_active (is_active), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE booking ADD CONSTRAINT FK_E00CEDDE70F5295D FOREIGN KEY (screening_id) REFERENCES screening (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE booking ADD CONSTRAINT FK_E00CEDDEA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE booking_snack ADD CONSTRAINT FK_EF7031243301C60 FOREIGN KEY (booking_id) REFERENCES booking (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking_snack ADD CONSTRAINT FK_EF703124F469C3E0 FOREIGN KEY (snack_id) REFERENCES snack (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE booking_ticket ADD CONSTRAINT FK_2C3A965D3301C60 FOREIGN KEY (booking_id) REFERENCES booking (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE booking_ticket ADD CONSTRAINT FK_2C3A965DC980D5C1 FOREIGN KEY (ticket_type_id) REFERENCES ticket_type (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE movie_genre ADD CONSTRAINT FK_FD1229648F93B6FC FOREIGN KEY (movie_id) REFERENCES movie (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE movie_genre ADD CONSTRAINT FK_FD1229644296D31F FOREIGN KEY (genre_id) REFERENCES genre (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE screening ADD CONSTRAINT FK_B708297D8F93B6FC FOREIGN KEY (movie_id) REFERENCES movie (id) ON DELETE RESTRICT');
        $this->addSql('ALTER TABLE screening ADD CONSTRAINT FK_B708297D64D218E FOREIGN KEY (location_id) REFERENCES location (id) ON DELETE RESTRICT');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE booking DROP FOREIGN KEY FK_E00CEDDE70F5295D');
        $this->addSql('ALTER TABLE booking DROP FOREIGN KEY FK_E00CEDDEA76ED395');
        $this->addSql('ALTER TABLE booking_snack DROP FOREIGN KEY FK_EF7031243301C60');
        $this->addSql('ALTER TABLE booking_snack DROP FOREIGN KEY FK_EF703124F469C3E0');
        $this->addSql('ALTER TABLE booking_ticket DROP FOREIGN KEY FK_2C3A965D3301C60');
        $this->addSql('ALTER TABLE booking_ticket DROP FOREIGN KEY FK_2C3A965DC980D5C1');
        $this->addSql('ALTER TABLE movie_genre DROP FOREIGN KEY FK_FD1229648F93B6FC');
        $this->addSql('ALTER TABLE movie_genre DROP FOREIGN KEY FK_FD1229644296D31F');
        $this->addSql('ALTER TABLE screening DROP FOREIGN KEY FK_B708297D8F93B6FC');
        $this->addSql('ALTER TABLE screening DROP FOREIGN KEY FK_B708297D64D218E');
        $this->addSql('DROP TABLE app_user');
        $this->addSql('DROP TABLE booking');
        $this->addSql('DROP TABLE booking_snack');
        $this->addSql('DROP TABLE booking_ticket');
        $this->addSql('DROP TABLE genre');
        $this->addSql('DROP TABLE location');
        $this->addSql('DROP TABLE movie');
        $this->addSql('DROP TABLE movie_genre');
        $this->addSql('DROP TABLE screening');
        $this->addSql('DROP TABLE snack');
        $this->addSql('DROP TABLE ticket_type');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
