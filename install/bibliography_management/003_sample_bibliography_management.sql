-- Bibliography Management: sample genres, book-genre assignments, and curated recommendations.
-- Run AFTER 001_create_genre_tables.sql and 002_create_recommendation_table.sql.

INSERT IGNORE INTO genre
  (code, name, description, sort_order, active_flg, create_dt, last_change_dt, last_change_userid)
VALUES
  ('software-engineering', 'Software Engineering', 'Software architecture, design patterns, UML, and engineering practices.', 10, 'Y', NOW(), NOW(), 1),
  ('programming-systems', 'Programming & Systems', 'Programming languages, operating systems, and developer reference guides.', 20, 'Y', NOW(), NOW(), 1),
  ('children-fiction', 'Children & Juvenile Fiction', 'Classic stories and illustrated fiction for young readers.', 30, 'Y', NOW(), NOW(), 1),
  ('fiction', 'General Fiction', 'Novels, short stories, and literary fiction.', 40, 'Y', NOW(), NOW(), 1),
  ('science-technology', 'Science & Technology', 'Computing magazines, applied science, and technology periodicals.', 50, 'Y', NOW(), NOW(), 1),
  ('news-current-affairs', 'News & Current Affairs', 'World news, journalism, and current affairs periodicals.', 60, 'Y', NOW(), NOW(), 1),
  ('archived-special', 'Special Archive', 'Inactive example genre used to test filtering.', 99, 'N', NOW(), NOW(), 1);

-- Link sample OpenBiblio records to genres when matching titles exist
INSERT IGNORE INTO biblio_genre (bibid, genre_id, create_dt)
SELECT b.bibid, g.genre_id, NOW()
FROM biblio b
JOIN genre g ON g.code = 'programming-systems'
WHERE b.title IN ('UNIX in a Nutshell', 'Java in a Nutshell');

INSERT IGNORE INTO biblio_genre (bibid, genre_id, create_dt)
SELECT b.bibid, g.genre_id, NOW()
FROM biblio b
JOIN genre g ON g.code = 'software-engineering'
WHERE b.title IN ('Design Patterns', 'Applying UML and Patterns', 'Java in a Nutshell');

INSERT IGNORE INTO biblio_genre (bibid, genre_id, create_dt)
SELECT b.bibid, g.genre_id, NOW()
FROM biblio b
JOIN genre g ON g.code IN ('children-fiction', 'fiction')
WHERE b.title IN ('Ribsy', 'Henry Huggins');

INSERT IGNORE INTO biblio_genre (bibid, genre_id, create_dt)
SELECT b.bibid, g.genre_id, NOW()
FROM biblio b
JOIN genre g ON g.code = 'science-technology'
WHERE b.title LIKE 'PC World%';

INSERT IGNORE INTO biblio_genre (bibid, genre_id, create_dt)
SELECT b.bibid, g.genre_id, NOW()
FROM biblio b
JOIN genre g ON g.code = 'news-current-affairs'
WHERE b.title LIKE 'U.S. News%';

-- Seed curated recommendations for OPAC
INSERT IGNORE INTO biblio_recommendation
  (bibid, badge_label, staff_note, sort_order, active_flg, start_dt, end_dt, create_dt, last_change_dt, last_change_userid)
SELECT b.bibid, 'Must Read', 'Essential Gang of Four reference for reusable object-oriented software design and re-engineering.', 10, 'Y', NULL, NULL, NOW(), NOW(), 1
FROM biblio b WHERE b.title = 'Design Patterns' LIMIT 1;

INSERT IGNORE INTO biblio_recommendation
  (bibid, badge_label, staff_note, sort_order, active_flg, start_dt, end_dt, create_dt, last_change_dt, last_change_userid)
SELECT b.bibid, 'Staff Pick', 'Practical guide to object-oriented analysis, responsibility assignment (GRASP), and iterative modeling.', 20, 'Y', NULL, NULL, NOW(), NOW(), 1
FROM biblio b WHERE b.title = 'Applying UML and Patterns' LIMIT 1;

INSERT IGNORE INTO biblio_recommendation
  (bibid, badge_label, staff_note, sort_order, active_flg, start_dt, end_dt, create_dt, last_change_dt, last_change_userid)
SELECT b.bibid, 'Family Favorite', 'Heartwarming adventure of Henry Huggins and his loyal dog Ribsy — great for young readers.', 30, 'Y', NULL, NULL, NOW(), NOW(), 1
FROM biblio b WHERE b.title = 'Ribsy' LIMIT 1;
