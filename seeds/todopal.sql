-- The TodoPal database used in Unit 9 of Module 5 (PHP).
-- Written for this course, from the starter's schema. There is no CREATE DATABASE or USE, so ./sql can load it into any database.
-- It differs from the starter in one way: User.email is UNIQUE, so two accounts cannot share an address.
-- Load it with: ./sql reset todopal

CREATE TABLE User (
    id          INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(255) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    accessLevel VARCHAR(10) NOT NULL DEFAULT 'user'
);

CREATE TABLE AccessToken (
    id      INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    userId  INT NOT NULL,
    token   VARCHAR(255) NOT NULL,
    birth   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT c_accesstoken_user
        FOREIGN KEY (userId) REFERENCES User (id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

CREATE TABLE Todo (
    id       INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    userId   INT NOT NULL,
    title    VARCHAR(255) NOT NULL,
    birth    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    complete BOOLEAN NOT NULL DEFAULT FALSE,
    notes    TEXT NULL,
    CONSTRAINT c_todo_user
        FOREIGN KEY (userId) REFERENCES User (id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);
