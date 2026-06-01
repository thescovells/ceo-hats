# Database Table Definitions

The following MySQL tables are required to run the "CEO Hats" application.

```sql
CREATE TABLE IF NOT EXISTS `ceo_hats_users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `login_token` VARCHAR(255) NULL,
  `login_token_expires` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS `ceo_hats_decks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `deck_id` VARCHAR(50) NOT NULL UNIQUE,
  `deck_name` VARCHAR(255) NOT NULL,
  `shared_prov_1` TEXT NULL,
  `shared_prov_2` TEXT NULL,
  `shared_prov_3` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `ceo_hats_users`(`id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `ceo_hats_sessions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `deck_id` VARCHAR(50) NOT NULL,
  `session_code` VARCHAR(50) NOT NULL UNIQUE,
  `status` VARCHAR(20) NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS `ceo_hats_claims` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `session_code` VARCHAR(50) NOT NULL,
  `card_name` VARCHAR(100) NOT NULL,
  `team_name` VARCHAR(100) NOT NULL,
  `claimed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_session_card` (`session_code`, `card_name`),
  UNIQUE KEY `uq_session_team` (`session_code`, `team_name`)
);
```
