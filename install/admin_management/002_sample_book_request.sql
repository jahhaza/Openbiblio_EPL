-- Admin Management: sample book requests for local development and testing.
-- Run in phpMyAdmin (SQL tab) AFTER 001_create_book_request.sql.
-- Do not run on a production database.

INSERT INTO book_request
  (mbrid, requester_name, requester_email, title, author, isbn, note, status, staff_note, create_dt, last_change_dt, last_change_userid)
VALUES
  (NULL, 'Rina Putri', 'rina@example.com', 'Clean Code', 'Robert C. Martin', '9780132350884', 'For my software engineering class.', 'new', NULL, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY, NULL),
  (NULL, 'Budi Santoso', NULL, 'Laskar Pelangi', 'Andrea Hirata', NULL, NULL, 'new', NULL, NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY, NULL),
  (1, 'Sample Member', 'member@example.com', 'Refactoring', 'Martin Fowler', '9780134757599', 'Second edition please.', 'ordered', 'Ordered from supplier.', NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 5 DAY, 1),
  (NULL, 'Andi Wijaya', 'andi@example.com', 'Some Out-of-Print Title', NULL, NULL, NULL, 'rejected', 'Out of print, not available.', NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 18 DAY, 1),
  (1, 'Sample Member', 'member@example.com', 'Working Effectively with Legacy Code', 'Michael Feathers', '9780131177055', NULL, 'fulfilled', 'Now on the shelf.', NOW() - INTERVAL 40 DAY, NOW() - INTERVAL 30 DAY, 1);
