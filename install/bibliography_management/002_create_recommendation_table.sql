-- Bibliography Management: create biblio_recommendation table in an EXISTING OpenBiblio database.
-- Safe to run multiple times.

CREATE TABLE IF NOT EXISTS biblio_recommendation (
  recommendation_id integer auto_increment primary key
  ,bibid integer not null
  ,badge_label varchar(60) null
  ,staff_note text null
  ,sort_order integer not null default 0
  ,active_flg char(1) not null default 'Y'
  ,start_dt date null
  ,end_dt date null
  ,create_dt datetime not null
  ,last_change_dt datetime not null
  ,last_change_userid integer null
  ,unique index uq_rec_bibid (bibid)
  ,index idx_rec_active_sort (active_flg, sort_order)
  )
  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
