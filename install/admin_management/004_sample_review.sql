-- Admin Management: sample reviews for local development and testing.
-- Run in phpMyAdmin AFTER 003_create_review.sql, and only ONCE.
-- Uses the first books and members that exist in your database,
-- so the OpenBiblio sample data must be installed. Do not run on production.

INSERT INTO review (bibid, mbrid, rating, review_text, status, create_dt, last_change_dt, last_change_userid)
SELECT b.bibid, m.mbrid, s.rating, s.review_text, s.status,
       NOW() - INTERVAL s.age DAY, NOW() - INTERVAL s.age DAY, s.userid
FROM (
  SELECT 1 AS bib_pos, 1 AS mbr_pos, 5 AS rating, 'Great book, easy to follow.' AS review_text, 'pending' AS status, 1 AS age, NULL AS userid
  UNION ALL SELECT 1, 2, 2, 'Too long and boring for me.', 'pending', 2, NULL
  UNION ALL SELECT 2, 1, 4, NULL, 'pending', 3, NULL
  UNION ALL SELECT 2, 1, 5, 'Read it again, even better the second time.', 'approved', 8, 1
  UNION ALL SELECT 3, 2, 1, 'Spam spam spam buy cheap stuff here', 'rejected', 12, 1
) s
JOIN (SELECT bibid, ROW_NUMBER() OVER (ORDER BY bibid) AS pos FROM biblio) b ON b.pos = s.bib_pos
JOIN (SELECT mbrid, ROW_NUMBER() OVER (ORDER BY mbrid) AS pos FROM member) m ON m.pos = s.mbr_pos;
