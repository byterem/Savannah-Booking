-- Runs only when the database volume is empty.
-- The main database (POSTGRES_DB, savannah_grill) is created by the Postgres image.
-- Tests always use their own database so they never touch development data.
CREATE DATABASE savannah_grill_test;

-- The app stores booking times with time zones and runs in Africa/Nairobi.
ALTER DATABASE savannah_grill SET timezone TO 'Africa/Nairobi';
ALTER DATABASE savannah_grill_test SET timezone TO 'Africa/Nairobi';
