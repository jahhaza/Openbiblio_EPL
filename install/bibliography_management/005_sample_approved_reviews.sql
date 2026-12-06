-- Bibliography Management: additional approved sample reviews for testing Top-Rated Recommendations.
-- Requires the `review` table from install/admin_management/003_create_review.sql.

INSERT INTO review (bibid, mbrid, rating, review_text, status, create_dt, last_change_dt, last_change_userid)
SELECT b.bibid, 1, 5, 'Classic reference for software design patterns and object-oriented architecture.', 'approved', NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 3 DAY, 1
FROM biblio b
WHERE b.title = 'Design Patterns'
  AND NOT EXISTS (SELECT 1 FROM review r WHERE r.bibid = b.bibid AND r.status = 'approved')
LIMIT 1;

INSERT INTO review (bibid, mbrid, rating, review_text, status, create_dt, last_change_dt, last_change_userid)
SELECT b.bibid, 2, 4, 'Very practical UML and GRASP examples for real projects.', 'approved', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 2 DAY, 1
FROM biblio b
WHERE b.title = 'Applying UML and Patterns'
  AND NOT EXISTS (SELECT 1 FROM review r WHERE r.bibid = b.bibid AND r.status = 'approved')
LIMIT 1;

INSERT INTO review (bibid, mbrid, rating, review_text, status, create_dt, last_change_dt, last_change_userid)
SELECT b.bibid, 3, 5, 'Fun and heartwarming story, great for younger readers.', 'approved', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 1 DAY, 1
FROM biblio b
WHERE b.title = 'Ribsy'
  AND NOT EXISTS (SELECT 1 FROM review r WHERE r.bibid = b.bibid AND r.status = 'approved')
LIMIT 1;
