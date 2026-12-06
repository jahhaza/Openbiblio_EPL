# Admin Management – Data Contract

Owner: Admin Management (B). The OPAC/search side may INSERT rows and READ rows;
only Admin Management pages UPDATE status or DELETE.
All tables: InnoDB, utf8mb4. No foreign keys (existing tables are MyISAM);
ID columns are indexed instead.

## 1. book_request
| Column | Type | Notes |
|---|---|---|
| request_id | integer auto_increment PK | |
| mbrid | integer NULL | NULL = guest |
| requester_name | varchar(100) NOT NULL | |
| requester_email | varchar(128) NULL | |
| title | varchar(255) NOT NULL | |
| author | varchar(255) NULL | |
| isbn | varchar(20) NULL | |
| note | text NULL | from requester |
| status | varchar(10) NOT NULL default 'new' | new / ordered / rejected / fulfilled |
| staff_note | text NULL | from staff |
| create_dt | datetime NOT NULL | |
| last_change_dt | datetime NOT NULL | |
| last_change_userid | integer NULL | staff userid, NULL until handled |

## 2. review
| Column | Type | Notes |
|---|---|---|
| review_id | integer auto_increment PK | |
| bibid | integer NOT NULL | indexed |
| mbrid | integer NULL | NULL = guest |
| reviewer_name | varchar(100) NOT NULL | |
| rating | tinyint NOT NULL | 1–5 |
| review_text | text NULL | NULL = rating only |
| status | varchar(10) NOT NULL default 'pending' | pending / approved / rejected |
| create_dt | datetime NOT NULL | |
| last_change_dt | datetime NOT NULL | |
| last_change_userid | integer NULL | |

OPAC rule: show only rows with status = 'approved'.

## 3. feedback
One table for Ask a Librarian, Library Experience Rating and Facility Feedback.
| Column | Type | Notes |
|---|---|---|
| feedback_id | integer auto_increment PK | |
| feedback_type | varchar(20) NOT NULL | question / experience / facility |
| mbrid | integer NULL | NULL = guest |
| sender_name | varchar(100) NULL | |
| sender_email | varchar(128) NULL | needed for questions |
| rating | tinyint NULL | 1–5, for experience / facility |
| message | text NULL | |
| status | varchar(10) NOT NULL default 'open' | open / handled |
| staff_reply | text NULL | |
| create_dt | datetime NOT NULL | |
| last_change_dt | datetime NOT NULL | |
| last_change_userid | integer NULL | |

## 4. search_log
| Column | Type | Notes |
|---|---|---|
| log_id | integer auto_increment PK | |
| search_text | varchar(255) NOT NULL | lowercased, trimmed |
| search_type | varchar(20) NOT NULL | title / author / subject / keyword / barcode / callno / ... |
| source | varchar(10) NOT NULL | opac / staff |
| result_count | integer NOT NULL | |
| create_dt | datetime NOT NULL | indexed |

No member or staff IDs are stored.

## Interface for the search owner
```php
// file: provided by Admin Management
logSearch(string $searchText, string $searchType, string $source, int $resultCount): void
```
Called once per search, after results are counted. Must never break the search if logging fails.

## Open questions for the team
- Feedback: one table (above) or three separate tables?
- Can guests submit reviews and requests, or members only?