drop table if exists %prfx%review;
create table %prfx%review (
  review_id integer auto_increment primary key
  ,bibid integer not null
  ,mbrid integer not null
  ,rating tinyint not null
  ,review_text text null
  ,status varchar(10) not null default 'pending'
  ,create_dt datetime not null
  ,last_change_dt datetime not null
  ,last_change_userid integer null
  ,index status_index (status)
  ,index bib_index (bibid)
  ,index mbr_index (mbrid)
  )
  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
;
