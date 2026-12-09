drop table if exists %prfx%search_log;
create table %prfx%search_log (
  log_id integer auto_increment primary key
  ,search_text varchar(255) not null
  ,search_type varchar(20) not null
  ,source varchar(10) not null
  ,result_count integer not null
  ,create_dt datetime not null
  ,index create_dt_index (create_dt)
  )
  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
;
