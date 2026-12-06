-- Admin Management: create the book_request table in an EXISTING OpenBiblio database.
-- Run once in phpMyAdmin (SQL tab) on your OpenBiblio database.
-- Safe to run again: it does nothing if the table already exists.
-- (Fresh installs get the table from install/0.8.1/sql/book_request.sql instead.)

CREATE TABLE IF NOT EXISTS book_request (
  request_id integer auto_increment primary key
  ,mbrid integer null
  ,requester_name varchar(100) not null
  ,requester_email varchar(128) null
  ,title varchar(255) not null
  ,author varchar(255) null
  ,isbn varchar(20) null
  ,note text null
  ,status varchar(10) not null default 'new'
  ,staff_note text null
  ,create_dt datetime not null
  ,last_change_dt datetime not null
  ,last_change_userid integer null
  ,index status_index (status)
  ,index mbr_index (mbrid)
  )
  ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
