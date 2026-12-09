-- Admin Management: sample feedback for local development and testing.
-- Run in phpMyAdmin AFTER 005_create_feedback.sql, and only ONCE.
-- Uses the first members that exist in your database,
-- so the OpenBiblio sample data must be installed. Do not run on production.

INSERT INTO feedback (feedback_type, mbrid, rating, message, status, staff_reply, create_dt, last_change_dt, last_change_userid)
SELECT s.feedback_type, m.mbrid, s.rating, s.message, s.status, s.staff_reply,
       NOW() - INTERVAL s.age DAY, NOW() - INTERVAL s.age DAY, s.userid
FROM (
  SELECT 1 AS mbr_pos, 'question' AS feedback_type, NULL AS rating, 'Do you have books about Python programming?' AS message, 'open' AS status, NULL AS staff_reply, 1 AS age, NULL AS userid
  UNION ALL SELECT 2, 'question', NULL, 'Can I renew a book more than twice?', 'handled', 'Yes, up to the limit for your member type. Ask at the desk.', 6, 1
  UNION ALL SELECT 1, 'experience', 5, 'Staff were very helpful.', 'open', NULL, 2, NULL
  UNION ALL SELECT 2, 'experience', 3, NULL, 'open', NULL, 4, NULL
  UNION ALL SELECT 1, 'facility', 2, 'The air conditioner in the reading room is broken.', 'open', NULL, 3, NULL
  UNION ALL SELECT 2, 'facility', 4, 'Wi-Fi is fast now, thank you.', 'handled', NULL, 9, 1
) s
JOIN (SELECT mbrid, ROW_NUMBER() OVER (ORDER BY mbrid) AS pos FROM member) m ON m.pos = s.mbr_pos;
