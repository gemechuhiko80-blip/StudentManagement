-- Run once against existing databases after migrations 001 and 002.
ALTER TABLE grades
    MODIFY letter ENUM('A+', 'A', 'A-', 'B+', 'B', 'C+', 'C', 'C-', 'D', 'F') NOT NULL;

UPDATE grades
SET letter = CASE
    WHEN score >= 90 THEN 'A+'
    WHEN score >= 85 THEN 'A'
    WHEN score >= 80 THEN 'A-'
    WHEN score >= 75 THEN 'B+'
    WHEN score >= 70 THEN 'B'
    WHEN score >= 65 THEN 'C+'
    WHEN score >= 60 THEN 'C-'
    WHEN score >= 55 THEN 'D'
    ELSE 'F'
END;

ALTER TABLE grades
    MODIFY letter ENUM('A+', 'A', 'A-', 'B+', 'B', 'C+', 'C-', 'D', 'F') NOT NULL;
