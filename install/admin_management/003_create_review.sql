-- Admin Management: create the review table in an EXISTING OpenBiblio database.
-- Run once in phpMyAdmin (Import or SQL tab) on your OpenBiblio database.
-- Safe to run again: it does nothing if the table already exists.
-- (Fresh installs get the table from install/0.8.1/sql/review.sql instead.)

CREATE TABLE IF NOT EXISTS review (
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
  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
