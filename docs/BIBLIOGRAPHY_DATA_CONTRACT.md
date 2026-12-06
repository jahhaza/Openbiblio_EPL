# Bibliography Management – Data Contract

Owner: Bibliography Management (A).
All new tables use `InnoDB` and `utf8mb4`. Because legacy `biblio` uses `MyISAM`,
foreign key constraints are omitted in favor of explicit indexes and application-level
cleanup in `BiblioQuery::delete()`.

## 1. `genre`
Master table of library genres managed by cataloging staff.

| Column | Type | Notes |
| --- | --- | --- |
| `genre_id` | `integer auto_increment PK` | |
| `code` | `varchar(40) NOT NULL UNIQUE` | URL/slug-safe identifier (`[a-z0-9-]+`) |
| `name` | `varchar(100) NOT NULL UNIQUE` | Display label |
| `description` | `text NULL` | Optional description |
| `sort_order` | `integer NOT NULL default 0` | Lower numbers appear first |
| `active_flg` | `char(1) NOT NULL default 'Y'` | `'Y'` or `'N'` |
| `create_dt` | `datetime NOT NULL` | |
| `last_change_dt` | `datetime NOT NULL` | |
| `last_change_userid` | `integer NULL` | Staff `userid` |

## 2. `biblio_genre`
Many-to-many link between `biblio.bibid` and `genre.genre_id`.

| Column | Type | Notes |
| --- | --- | --- |
| `bibid` | `integer NOT NULL` | Composite PK `(bibid, genre_id)` |
| `genre_id` | `integer NOT NULL` | Indexed (`idx_bg_genre`) |
| `create_dt` | `datetime NOT NULL` | |

## 3. `biblio_recommendation`
Curated bibliography recommendations ("Staff Picks") managed by cataloging staff and
displayed on OPAC (alongside automatic genre-based related books).

| Column | Type | Notes |
| --- | --- | --- |
| `recommendation_id` | `integer auto_increment PK` | |
| `bibid` | `integer NOT NULL UNIQUE` | One curated entry per bibliography |
| `badge_label` | `varchar(60) NULL` | e.g. `Staff Pick`, `Must Read`, `Book of the Month` |
| `staff_note` | `text NULL` | Librarian's note displayed in OPAC |
| `sort_order` | `integer NOT NULL default 0` | Lower numbers appear first |
| `active_flg` | `char(1) NOT NULL default 'Y'` | `'Y'` visible in OPAC, `'N'` hidden |
| `start_dt` | `date NULL` | Optional start date (inclusive) |
| `end_dt` | `date NULL` | Optional end date (inclusive) |
| `create_dt` | `datetime NOT NULL` | |
| `last_change_dt` | `datetime NOT NULL` | |
| `last_change_userid` | `integer NULL` | Staff `userid` |

OPAC visibility rule: show rows where `active_flg = 'Y'`, `biblio.opac_flg = 'Y'`,
`(start_dt IS NULL OR start_dt <= CURDATE())`, and `(end_dt IS NULL OR end_dt >= CURDATE())`.
