drop table if exists %prfx%feedback;
create table %prfx%feedback (
  feedback_id integer auto_increment primary key
  ,feedback_type varchar(20) not null
  ,mbrid integer not null
  ,rating tinyint null
  ,message text null
  ,status varchar(10) not null default 'open'
  ,staff_reply text null
  ,create_dt datetime not null
  ,last_change_dt datetime not null
  ,last_change_userid integer null
  ,index type_status_index (feedback_type, status)
  ,index mbr_index (mbrid)
  )
  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
;
