-- University database exercise | MySQL 8.0.16+ / MariaDB 10.4+
-- Run once in a fresh database. No existing database is dropped.
-- Spring = Jan-May, Summer = Jun-Aug, Fall = Sep-Dec.
-- One instructor per course per term. Capacity applies separately to each term.

-- STEP 1: Database design
CREATE DATABASE university_exercise CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE university_exercise;

CREATE TABLE students (
    student_id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(254) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender VARCHAR(20) NOT NULL,
    major VARCHAR(100) NOT NULL,
    enrollment_year YEAR NOT NULL
) ENGINE=InnoDB;

CREATE TABLE courses (
    course_id INT PRIMARY KEY AUTO_INCREMENT,
    course_name VARCHAR(120) NOT NULL,
    course_code VARCHAR(20) NOT NULL,
    credits TINYINT UNSIGNED NOT NULL CHECK (credits > 0),
    department VARCHAR(100) NOT NULL,
    capacity SMALLINT UNSIGNED NOT NULL DEFAULT 30 CHECK (capacity > 0)
) ENGINE=InnoDB;

CREATE TABLE instructors (
    instructor_id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    hire_date DATE NOT NULL,
    department VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE course_assignments (
    assignment_id INT PRIMARY KEY AUTO_INCREMENT,
    instructor_id INT NOT NULL,
    course_id INT NOT NULL,
    semester VARCHAR(10) NOT NULL CHECK (semester IN ('Spring','Summer','Fall')),
    `year` YEAR NOT NULL,
    UNIQUE (course_id, semester, `year`),
    FOREIGN KEY (instructor_id) REFERENCES instructors(instructor_id),
    FOREIGN KEY (course_id) REFERENCES courses(course_id)
) ENGINE=InnoDB;

CREATE TABLE enrollments (
    enrollment_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    semester VARCHAR(10) NOT NULL,
    `year` YEAR NOT NULL,
    grade CHAR(1) CHECK (grade IN ('A','B','C','D','F','I')),
    UNIQUE (student_id, course_id, semester, `year`),
    FOREIGN KEY (student_id) REFERENCES students(student_id),
    FOREIGN KEY (course_id, semester, `year`)
        REFERENCES course_assignments(course_id, semester, `year`)
) ENGINE=InnoDB;

-- STEP 2: Sample data
SET @yr = YEAR(CURDATE());
SET @term = CASE WHEN MONTH(CURDATE()) <= 5 THEN 'Spring'
                 WHEN MONTH(CURDATE()) <= 8 THEN 'Summer'
                 ELSE 'Fall' END;

INSERT INTO students
(student_id, first_name, last_name, email, date_of_birth, gender, major, enrollment_year)
VALUES
(1,'Omar','Ali','omar@example.com','2003-03-12','Male','Computer Science',2022),
(2,'Sara','Khalil','sara@example.com','2004-06-20','Female','Mathematics',2023),
(3,'Adam','Hasan','adam@example.com','2003-09-14','Male','Physics',2022),
(4,'Noor','Saleh','noor@example.com','2005-01-10','Female','English',2024),
(5,'Zaid','Musa','zaid@example.com','2004-11-21','Male','Computer Science',2023),
(6,'Lina','Odeh','lina@example.com','2003-04-08','Female','Mathematics',2022),
(7,'Kareem','Naser','kareem@example.com','2005-08-24','Male','Physics',2024),
(8,'Hala','Hamad','hala@example.com','2004-02-17','Female','English',2023),
(9,'Yazan','Adel','yazan@example.com','2003-12-03','Male','Computer Science',2022),
(10,'Dana','Sami','dana@example.com','2005-07-15','Female','Mathematics',2024);

INSERT INTO instructors
(instructor_id, first_name, last_name, email, hire_date, department) VALUES
(1,'Ahmad','Mansour','ahmad@example.com','2016-09-01','Computer Science'),
(2,'Rana','Fares','rana@example.com','2018-02-10','Computer Science'),
(3,'Samer','Issa','samer@example.com','2012-09-15','Mathematics'),
(4,'Reem','Kamal','reem@example.com','2019-06-01','Physics'),
(5,'Tariq','Mahmoud','tariq@example.com','2015-08-10','English');

INSERT INTO courses (course_id, course_name, course_code, credits, department, capacity) VALUES
(1,'Programming Fundamentals','CS101',3,'Computer Science',10),
(2,'Database Systems','CS201',3,'Computer Science',8),
(3,'Calculus','MATH101',4,'Mathematics',12),
(4,'General Physics','PHYS101',4,'Physics',10),
(5,'Academic Writing','ENG101',2,'English',15),
(6,'Data Structures','CS202',3,'Computer Science',10);

INSERT INTO course_assignments (instructor_id, course_id, semester, `year`) VALUES
(1,1,@term,@yr),(2,2,@term,@yr),(3,3,@term,@yr),
(4,4,@term,@yr),(5,5,@term,@yr),(1,6,@term,@yr);

INSERT INTO enrollments (student_id, course_id, semester, `year`, grade) VALUES
(1,1,@term,@yr,'A'),(1,2,@term,@yr,'B'),(1,3,@term,@yr,'A'),(1,4,@term,@yr,'B'),
(2,1,@term,@yr,'A'),(2,3,@term,@yr,'A'),
(3,3,@term,@yr,'B'),(3,4,@term,@yr,'I'),
(4,1,@term,@yr,'C'),(4,5,@term,@yr,'A'),
(5,1,@term,@yr,'B'),(5,2,@term,@yr,'A'),(5,3,@term,@yr,'C'),(5,5,@term,@yr,'B'),
(6,2,@term,@yr,'B'),(6,3,@term,@yr,'A'),
(7,3,@term,@yr,'D'),(7,4,@term,@yr,'B'),
(8,1,@term,@yr,NULL),(8,5,@term,@yr,'B'),
(9,1,@term,@yr,'A'),(9,2,@term,@yr,'C'),
(10,3,@term,@yr,'B'),(10,5,@term,@yr,'F');

-- STEP 3: Queries
-- I = incomplete, NULL = pending. Both are excluded from GPA calculations.
CREATE VIEW graded_enrollments AS
SELECT e.*, CASE grade WHEN 'A' THEN 4 WHEN 'B' THEN 3 WHEN 'C' THEN 2
                       WHEN 'D' THEN 1 WHEN 'F' THEN 0 END AS points
FROM enrollments e;

-- 1. All students
SELECT * FROM students ORDER BY student_id;

-- 2. Total courses
SELECT COUNT(*) AS total_courses FROM courses;

-- 3. Students in CS101
SELECT DISTINCT s.student_id, s.first_name, s.last_name
FROM students s
JOIN enrollments e ON e.student_id = s.student_id
JOIN courses c ON c.course_id = e.course_id
WHERE c.course_code = 'CS101';

-- 4. Instructor emails by department
SELECT email FROM instructors WHERE department = 'Computer Science';

-- 5. Student count including empty courses
SELECT c.course_code, c.course_name, COUNT(DISTINCT e.student_id) AS student_count
FROM courses c LEFT JOIN enrollments e ON e.course_id = c.course_id
GROUP BY c.course_id, c.course_code, c.course_name;

-- 6. Students with at least one A
SELECT DISTINCT s.student_id, s.first_name, s.last_name
FROM students s JOIN enrollments e ON e.student_id = s.student_id
WHERE e.grade = 'A';

-- 7. Instructor assignments for the chosen semester
SELECT c.course_name, CONCAT(i.first_name,' ',i.last_name) AS instructor, a.semester, a.`year`
FROM course_assignments a
JOIN courses c ON c.course_id = a.course_id
JOIN instructors i ON i.instructor_id = a.instructor_id
WHERE a.semester = @term AND a.`year` = @yr;

-- 8. Course average on a 4-point scale
SELECT c.course_code, ROUND(AVG(e.points),2) AS average_grade
FROM courses c JOIN graded_enrollments e ON e.course_id = c.course_id
WHERE c.course_code = 'CS101'
GROUP BY c.course_code;

-- 9. More than three courses this semester
SELECT s.student_id, s.first_name, s.last_name, COUNT(*) AS course_count
FROM students s JOIN enrollments e ON e.student_id = s.student_id
WHERE e.semester = @term AND e.`year` = @yr
GROUP BY s.student_id, s.first_name, s.last_name
HAVING COUNT(*) > 3;

-- 10. Incomplete or pending grades
SELECT s.first_name, s.last_name, c.course_name, e.semester, e.`year`,
       CASE WHEN e.grade = 'I' THEN 'Incomplete' ELSE 'Pending' END AS grade_status
FROM students s JOIN enrollments e ON e.student_id = s.student_id
JOIN courses c ON c.course_id = e.course_id
WHERE e.grade = 'I' OR e.grade IS NULL;

-- 11. Highest unweighted average, including ties
WITH averages AS (
    SELECT student_id, AVG(points) AS gpa FROM graded_enrollments GROUP BY student_id
)
SELECT s.student_id, s.first_name, s.last_name, ROUND(a.gpa,2) AS average_grade
FROM students s JOIN averages a ON a.student_id = s.student_id
WHERE a.gpa = (SELECT MAX(gpa) FROM averages);

-- 12. Most distinct courses taught this year, including ties
WITH totals AS (
    SELECT c.department, COUNT(DISTINCT c.course_id) AS course_count
    FROM courses c JOIN course_assignments a ON a.course_id = c.course_id
    WHERE a.`year` = @yr GROUP BY c.department
)
SELECT * FROM totals WHERE course_count = (SELECT MAX(course_count) FROM totals);

-- 13. Courses without enrollments
SELECT c.course_code, c.course_name FROM courses c
WHERE NOT EXISTS (SELECT 1 FROM enrollments e WHERE e.course_id = c.course_id);

-- STEP 4.1: Age in completed years
DELIMITER //
CREATE FUNCTION student_age(p_birth DATE)
RETURNS INT
NOT DETERMINISTIC
NO SQL
BEGIN
    RETURN TIMESTAMPDIFF(YEAR, p_birth, CURDATE());
END//
DELIMITER ;

SELECT student_id, first_name, last_name, student_age(date_of_birth) AS age
FROM students;

-- STEP 4.2 and STEP 5.2: Enroll a student in a transaction.
-- Lock the course first so concurrent calls check capacity one at a time.
-- The foreign keys validate the student and offering, and UNIQUE prevents duplicates.
DELIMITER //
CREATE PROCEDURE enroll_student(
    IN p_student_id INT, IN p_course_id INT,
    IN p_semester VARCHAR(10), IN p_year INT
)
BEGIN
    DECLARE v_capacity INT DEFAULT NULL;
    DECLARE v_taken INT DEFAULT 0;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT capacity INTO v_capacity
    FROM courses WHERE course_id = p_course_id FOR UPDATE;

    IF v_capacity IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Course does not exist';
    END IF;

    SELECT COUNT(*) INTO v_taken
    FROM enrollments
    WHERE course_id = p_course_id AND semester = p_semester AND `year` = p_year
    FOR UPDATE;

    IF v_taken >= v_capacity THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Course is full';
    END IF;

    INSERT INTO enrollments (student_id, course_id, semester, `year`, grade)
    VALUES (p_student_id, p_course_id, p_semester, p_year, NULL);

    COMMIT;
END//
DELIMITER ;

-- STEP 4.3: Department averages for all graded enrollments
SELECT c.department, COUNT(e.points) AS graded_count, ROUND(AVG(e.points),2) AS average_grade
FROM courses c LEFT JOIN graded_enrollments e ON e.course_id = c.course_id
GROUP BY c.department;

-- STEP 5.1: Unique student emails
ALTER TABLE students ADD CONSTRAINT uq_student_email UNIQUE (email);

-- STEP 5.2: Example transaction using the procedure above
CALL enroll_student(10, 2, @term, @yr);

-- STEP 6.1: Unique index for course code searches
CREATE UNIQUE INDEX idx_course_code ON courses(course_code);

-- STEP 6.2: Inspect the plan. The enrollment foreign key already indexes
-- (course_id, semester, year), and students has a primary key on student_id.
EXPLAIN
SELECT s.student_id, s.first_name, s.last_name
FROM courses c
JOIN enrollments e ON e.course_id = c.course_id
JOIN students s ON s.student_id = e.student_id
WHERE c.course_code = 'CS101' AND e.semester = @term AND e.`year` = @yr;

-- STEP 7.1: Students and their courses
SELECT s.student_id, s.first_name, s.last_name, c.course_name, e.semester, e.`year`
FROM students s
INNER JOIN enrollments e ON e.student_id = s.student_id
INNER JOIN courses c ON c.course_id = e.course_id;

-- STEP 7.2: Include instructors without assigned courses
SELECT i.instructor_id, i.first_name, i.last_name, c.course_name, a.semester, a.`year`
FROM instructors i
LEFT JOIN course_assignments a ON a.instructor_id = i.instructor_id
LEFT JOIN courses c ON c.course_id = a.course_id;

-- STEP 7.3: University directory
SELECT student_id AS person_id, first_name, last_name, email, 'Student' AS person_type
FROM students
UNION
SELECT instructor_id, first_name, last_name, email, 'Instructor'
FROM instructors
ORDER BY last_name, first_name;

-- STEP 8: One row per enrollment. Total registered credits appear on each student row.
SELECT s.student_id, CONCAT(s.first_name,' ',s.last_name) AS student_name,
       s.email, s.major, e.semester, e.`year`, c.course_code, c.course_name,
       CONCAT(i.first_name,' ',i.last_name) AS instructor,
       CASE WHEN e.enrollment_id IS NULL THEN NULL
            WHEN e.grade IS NULL THEN 'Pending'
            WHEN e.grade = 'I' THEN 'Incomplete'
            ELSE e.grade END AS grade,
       c.credits AS course_credits,
       COALESCE(SUM(c.credits) OVER (PARTITION BY s.student_id),0) AS total_credits
FROM students s
LEFT JOIN enrollments e ON e.student_id = s.student_id
LEFT JOIN courses c ON c.course_id = e.course_id
LEFT JOIN course_assignments a ON a.course_id = e.course_id
    AND a.semester = e.semester AND a.`year` = e.`year`
LEFT JOIN instructors i ON i.instructor_id = a.instructor_id
ORDER BY s.student_id, e.`year`, e.semester, c.course_code;
