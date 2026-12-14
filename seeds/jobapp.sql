-- The JobApp database used in Unit 10 of Module 5 (PHP).
-- Written for this course. There is no CREATE DATABASE or USE, so ./sql can load it into any database.
-- The three listings are made up, and so are their companies.
-- Load it with: ./sql reset jobapp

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

CREATE TABLE Listing (
    id             INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    jobTitle       VARCHAR(255) NOT NULL,
    company        VARCHAR(255) NOT NULL,
    location       VARCHAR(255) NOT NULL,
    description    TEXT NOT NULL,
    requirements   TEXT NOT NULL,
    companyImage   VARCHAR(255) NOT NULL DEFAULT '',
    postDate       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    wageIndication VARCHAR(100) NOT NULL DEFAULT ''
);

CREATE TABLE Application (
    id        INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    userId    INT NOT NULL,
    listingId INT NOT NULL,
    appDate   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT u_application_user_listing UNIQUE (userId, listingId),
    CONSTRAINT c_application_user
        FOREIGN KEY (userId) REFERENCES User (id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    CONSTRAINT c_application_listing
        FOREIGN KEY (listingId) REFERENCES Listing (id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

INSERT INTO Listing (jobTitle, company, location, description, requirements, companyImage, postDate, wageIndication) VALUES
('Mid-Level PHP Developer', 'Harbour Digital', 'Valletta, Malta',
 '<p>Harbour Digital builds websites and web applications for hotels and tour operators across the Mediterranean. We are looking for a mid-level PHP developer to join our small team of six.</p><p>You will work on our booking platform: a PHP back-end with a REST API, and server-rendered pages. You will own features from the first conversation to the release.</p>',
 '<ul><li>Two or more years of professional PHP</li><li>Good knowledge of MySQL or MariaDB</li><li>Experience with Composer and a templating engine such as Twig</li><li>A habit of testing your own work</li></ul>',
 '/img/harbour-digital.svg', '2025-01-06 09:30:00', 'EUR 30,000 to 40,000 a year'),
('Senior PHP Developer', 'Gozo Cloudworks', 'Victoria, Gozo, Malta',
 '<p>Gozo Cloudworks runs cloud software for the shipping industry. We need a senior PHP developer to lead the work on our customer API and to mentor two junior colleagues.</p><p>The role is hybrid: two days a week in our Victoria office, the rest from home.</p>',
 '<ul><li>Five or more years of PHP, with real experience of designing REST APIs</li><li>Strong SQL, including query tuning</li><li>Comfortable with code review, and with giving feedback kindly</li></ul>',
 '/img/gozo-cloudworks.svg', '2025-01-08 11:15:00', 'EUR 45,000 to 60,000 a year'),
('Technology Manager', 'Marsa Systems', 'Marsa, Malta',
 '<p>Marsa Systems is a logistics company with a growing in-house technology team. As Technology Manager you will be responsible for our software projects and for the people who build them.</p><p>This is a permanent, full-time role.</p>',
 '<ul><li>Experience leading a development team of five or more</li><li>A background in PHP or a similar language</li><li>Clear written and spoken English</li></ul>',
 '/img/marsa-systems.svg', '2025-01-10 15:45:00', 'EUR 50,000 to 70,000 a year');
