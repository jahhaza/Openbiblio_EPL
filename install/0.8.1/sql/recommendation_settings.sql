drop table if exists %prfx%recommendation_settings;
create table %prfx%recommendation_settings (
  setting_id tinyint primary key
  ,min_rating decimal(3,2) not null default 3.50
  ,min_reviews integer not null default 1
  ,max_items integer not null default 10
  ,last_change_dt datetime not null
  ,last_change_userid integer null
  )
  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
;
insert into %prfx%recommendation_settings
  (setting_id, min_rating, min_reviews, max_items, last_change_dt, last_change_userid)
values
  (1, 3.50, 1, 10, NOW(), 1)
;
