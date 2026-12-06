-- Admin Management: create the search_log table in an EXISTING OpenBiblio database.
-- Run once in phpMyAdmin (Import or SQL tab) on your OpenBiblio database.
-- Safe to run again: it does nothing if the table already exists.
-- (Fresh installs get the table from install/0.8.1/sql/search_log.sql instead.)

CREATE TABLE IF NOT EXISTS search_log (
  log_id integer auto_increment primary key
  ,search_text varchar(255) not null
  ,search_type varchar(20) not null
  ,source varchar(10) not null
  ,result_count integer not null
  ,create_dt datetime not null
  ,index create_dt_index (create_dt)
  )
  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
