-- A tiny database for the first API demo of Unit 9 of Module 5 (PHP).
-- Load it with: ./sql reset apidemo

CREATE TABLE Note (
    id    INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    text  VARCHAR(200) NOT NULL
);

INSERT INTO Note (text) VALUES
    ('Buy milk'),
    ('Call the plumber'),
    ('Finish the API demo');
