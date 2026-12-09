-- Bibliography Management: create genre and biblio_genre tables in an EXISTING OpenBiblio database.
-- Safe to run multiple times.

CREATE TABLE IF NOT EXISTS genre (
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
  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS biblio_genre (
  bibid integer not null
  ,genre_id integer not null
  ,create_dt datetime not null
  ,primary key (bibid, genre_id)
  ,index idx_bg_genre (genre_id)
  )
  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
