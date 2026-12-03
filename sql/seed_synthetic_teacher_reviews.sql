-- Synthetic teacher-review test data for MySQL/MariaDB.
-- Run ONLY against a disposable development/test database after backing it up.
-- This inserts 500 clearly labeled, pending reviews. It does not create accounts.
-- The named teachers and at least one active student must already exist.
-- Set the confirmation variable explicitly before executing this script.

SET @allow_synthetic_seed = 'I CONFIRM THIS IS A TEST DATABASE';

DROP PROCEDURE IF EXISTS seed_synthetic_teacher_reviews;

DELIMITER //
CREATE PROCEDURE seed_synthetic_teacher_reviews()
BEGIN
    DECLARE v_i INT DEFAULT 0;
    DECLARE v_student_id INT;
    DECLARE v_teacher_id INT;
    DECLARE v_rating TINYINT;
    DECLARE v_comment VARCHAR(500);
    DECLARE v_confirmation VARCHAR(100);

    SET v_confirmation = @allow_synthetic_seed;
    IF v_confirmation IS NULL OR v_confirmation <> 'I CONFIRM THIS IS A TEST DATABASE' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Refusing to seed: explicitly confirm this is a test database.';
    END IF;

    DROP TEMPORARY TABLE IF EXISTS seed_review_teachers;
    DROP TEMPORARY TABLE IF EXISTS seed_review_students;
    DROP TEMPORARY TABLE IF EXISTS seed_review_text;

    CREATE TEMPORARY TABLE seed_review_teachers (
        user_id INT PRIMARY KEY
    );
    INSERT INTO seed_review_teachers (user_id)
    SELECT id
    FROM users
    WHERE role = 'Teacher'
      AND account_status = 'Active'
      AND (
          (first_name = 'Charles' AND last_name = 'Baker') OR
          (first_name = 'Elisabet' AND last_name = 'Basford') OR
          (first_name = 'Martin' AND last_name = 'Lightwood') OR
          (first_name = 'Britte' AND last_name = 'Campe') OR
          (first_name = 'Theo' AND last_name = 'Barge') OR
          (first_name = 'Joseph' AND TRIM(last_name) = 'Whitlock') OR
          (first_name = 'Tagan' AND last_name = 'Raleigh') OR
          (first_name = 'Regan' AND last_name = 'Smith') OR
          (first_name = 'Aleeza' AND last_name = 'Khalid')
      );

    CREATE TEMPORARY TABLE seed_review_students (
        user_id INT PRIMARY KEY
    );
    INSERT INTO seed_review_students (user_id)
    SELECT id
    FROM users
    WHERE role = 'Student'
      AND account_status = 'Active';

    IF (SELECT COUNT(*) FROM seed_review_teachers) = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No active teacher accounts matched the supplied names; no reviews were inserted.';
    END IF;
    IF (SELECT COUNT(*) FROM seed_review_students) = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No active student accounts found; no reviews were inserted.';
    END IF;

    CREATE TEMPORARY TABLE seed_review_text (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        rating TINYINT NOT NULL,
        comment VARCHAR(500) NOT NULL
    );
    INSERT INTO seed_review_text (rating, comment) VALUES
      (5, 'SYNTHETIC TEST DATA: Lessons were clear, well organized, and engaging. The examples made difficult ideas easier to understand.'),
      (5, 'SYNTHETIC TEST DATA: The teacher was encouraging and prepared. Questions were welcomed, and feedback helped me improve.'),
      (5, 'SYNTHETIC TEST DATA: A supportive class with thoughtful explanations and useful activities. I felt motivated to participate.'),
      (4, 'SYNTHETIC TEST DATA: The material was explained clearly and the class was well structured. A few more practice examples would help.'),
      (4, 'SYNTHETIC TEST DATA: Helpful feedback and a respectful atmosphere. Some topics moved quickly, but questions were answered patiently.'),
      (4, 'SYNTHETIC TEST DATA: The lessons were interesting and relevant. The online resources were useful for reviewing after class.'),
      (3, 'SYNTHETIC TEST DATA: An average experience overall. The main ideas were covered, though I would have liked more time for discussion.'),
      (3, 'SYNTHETIC TEST DATA: The class had useful information, but instructions could be more detailed and assignment expectations clearer.'),
      (3, 'SYNTHETIC TEST DATA: Some lessons were engaging while others felt rushed. More examples and regular feedback would improve the course.'),
      (2, 'SYNTHETIC TEST DATA: I found it difficult to keep up when several concepts were introduced at once. Slower explanations would help.'),
      (2, 'SYNTHETIC TEST DATA: Expectations were not always clear, and feedback sometimes arrived late. More consistent guidance would be useful.'),
      (2, 'SYNTHETIC TEST DATA: The course content was worthwhile, but lessons could be better organized and include more opportunities for questions.'),
      (1, 'SYNTHETIC TEST DATA: I struggled to follow the lessons and did not receive enough clarification when I asked for help. Clearer explanations are needed.'),
      (1, 'SYNTHETIC TEST DATA: The pace and organization made learning difficult. A clearer schedule and more timely feedback would improve the experience.'),
      (1, 'SYNTHETIC TEST DATA: I had trouble understanding assignment requirements and would have benefited from more examples and constructive guidance.');

    WHILE v_i < 500 DO
        SELECT user_id INTO v_student_id
        FROM seed_review_students
        ORDER BY RAND()
        LIMIT 1;

        SELECT user_id INTO v_teacher_id
        FROM seed_review_teachers
        ORDER BY RAND()
        LIMIT 1;

        SELECT rating, comment INTO v_rating, v_comment
        FROM seed_review_text
        ORDER BY RAND()
        LIMIT 1;

        INSERT INTO teacher_reviews
            (student_user_id, teacher_user_id, rating, comment, status)
        VALUES
            (v_student_id, v_teacher_id, v_rating, v_comment, 'pending');

        SET v_i = v_i + 1;
    END WHILE;

    DROP TEMPORARY TABLE seed_review_text;
    DROP TEMPORARY TABLE seed_review_students;
    DROP TEMPORARY TABLE seed_review_teachers;
END//
DELIMITER ;

CALL seed_synthetic_teacher_reviews();
DROP PROCEDURE seed_synthetic_teacher_reviews;

-- Confirm the number of inserted synthetic reviews by their marker.
SELECT COUNT(*) AS synthetic_pending_reviews
FROM teacher_reviews
WHERE status = 'pending'
  AND comment LIKE 'SYNTHETIC TEST DATA:%';
