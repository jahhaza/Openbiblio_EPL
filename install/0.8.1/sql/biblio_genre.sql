drop table if exists %prfx%biblio_genre;
create table %prfx%biblio_genre (
  bibid integer not null
  ,genre_id integer not null
  ,create_dt datetime not null
  ,primary key (bibid, genre_id)
  ,index idx_bg_genre (genre_id)
  )
  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
;
