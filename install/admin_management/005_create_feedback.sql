-- Admin Management: create the feedback table in an EXISTING OpenBiblio database.
-- Run once in phpMyAdmin (Import or SQL tab) on your OpenBiblio database.
-- Safe to run again: it does nothing if the table already exists.
-- (Fresh installs get the table from install/0.8.1/sql/feedback.sql instead.)

CREATE TABLE IF NOT EXISTS feedback (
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
  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
