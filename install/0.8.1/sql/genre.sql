drop table if exists %prfx%genre;
create table %prfx%genre (
  genre_id integer auto_increment primary key
  ,code varchar(40) not null
  ,name varchar(100) not null
  ,description text null
  ,sort_order integer not null default 0
  ,active_flg char(1) not null default 'Y'
  ,create_dt datetime not null
  ,last_change_dt datetime not null
  ,last_change_userid integer null
  ,unique index uq_genre_code (code)
  ,unique index uq_genre_name (name)
  ,index idx_genre_active_sort (active_flg, sort_order, name)
  )
  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
;
