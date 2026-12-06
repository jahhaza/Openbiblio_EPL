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

## 3. `recommendation_settings` & `biblio_recommendation` (Top-Rated Recommendations)
OPAC recommendations are generated automatically from **approved** rows in `review`
(owned by Admin Management), ranked by `AVG(rating) DESC, COUNT(review_id) DESC, title ASC`.

### `recommendation_settings` (singleton row `setting_id = 1`)
| Column | Type | Notes |
| --- | --- | --- |
| `setting_id` | `tinyint PK` | Always `1` |
| `min_rating` | `decimal(3,2) NOT NULL default 3.50` | Minimum approved average rating (`1.00`–`5.00`) |
| `min_reviews` | `integer NOT NULL default 1` | Minimum approved review count (`1`–`100`) |
| `max_items` | `integer NOT NULL default 10` | Max books shown on OPAC (`1`–`50`) |
| `last_change_dt` | `datetime NOT NULL` | |
| `last_change_userid` | `integer NULL` | Staff `userid` |

### `biblio_recommendation` (staff exclusion overrides)
Rows with `active_flg = 'N'` exclude a specific `bibid` from automatic Top-Rated OPAC recommendations.

OPAC visibility rule: show books where `biblio.opac_flg = 'Y'`, `review.status = 'approved'`,
`AVG(rating) >= min_rating`, `COUNT(review_id) >= min_reviews`, and not excluded in `biblio_recommendation`.
