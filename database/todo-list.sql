-- TaskFlow complete database schema (MySQL 8.0+)
-- Import this file in phpMyAdmin or: mysql -u root -p < database/todo-list.sql

CREATE DATABASE IF NOT EXISTS task_manager
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE task_manager;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS task_tags;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS tags;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS priorities;
DROP TABLE IF EXISTS statuses;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE priorities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  weight TINYINT UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE statuses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE tags (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE tasks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(100) NOT NULL,
  description VARCHAR(1000) NULL,
  due_date DATE NULL,
  priority_id INT UNSIGNED NOT NULL,
  status_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  is_archived TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_tasks_priority FOREIGN KEY (priority_id) REFERENCES priorities(id),
  CONSTRAINT fk_tasks_status FOREIGN KEY (status_id) REFERENCES statuses(id),
  CONSTRAINT fk_tasks_category FOREIGN KEY (category_id) REFERENCES categories(id),
  INDEX idx_tasks_status (status_id),
  INDEX idx_tasks_category (category_id),
  INDEX idx_tasks_priority (priority_id),
  INDEX idx_tasks_due_date (due_date),
  INDEX idx_tasks_archived (is_archived),
  FULLTEXT INDEX ft_tasks_search (title, description)
) ENGINE=InnoDB;

-- Many-to-many: one task can have many tags; one tag can belong to many tasks.
CREATE TABLE task_tags (
  task_id BIGINT UNSIGNED NOT NULL,
  tag_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (task_id, tag_id),
  CONSTRAINT fk_task_tags_task FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  CONSTRAINT fk_task_tags_tag FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE,
  INDEX idx_task_tags_tag (tag_id)
) ENGINE=InnoDB;

INSERT INTO priorities (name,weight) VALUES
('Low',1),('Medium',2),('High',3),('Critical',4);

INSERT INTO statuses (name) VALUES
('Pending'),('In Progress'),('Completed'),('Cancelled');

INSERT INTO categories (name) VALUES
('Work'),('Personal'),('Health'),('Shopping'),('Studies'),('Home');

INSERT INTO tags (name) VALUES
('Urgent'),('Important'),('Meeting'),('Deadline'),('Review'),('Bug');

-- Optional sample tasks can be added from the application interface.
