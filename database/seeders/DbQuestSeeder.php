<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\Mission;
use App\Models\User;
use App\Models\World;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DbQuestSeeder extends Seeder
{
    public function run(): void
    {
        $student = User::updateOrCreate(
            ['email' => 'student@dbquest.test'],
            [
                'name' => 'Alex Rivera',
                'password' => Hash::make('password'),
                'role' => 'student',
                'xp' => 0,
                'level' => 1,
                'streak_days' => 1,
                'avatar_badge' => 'engineer-01',
                'title' => 'Apprentice Querier',
            ]
        );

        $instructor = User::updateOrCreate(
            ['email' => 'instructor@dbquest.test'],
            [
                'name' => 'Prof. Elena Vance',
                'password' => Hash::make('password'),
                'role' => 'instructor',
                'suc_name' => 'Isabela State University (ISU)',
                'xp' => 1200,
                'level' => 5,
                'streak_days' => 12,
                'avatar_badge' => 'commander-01',
                'title' => 'Senior DBA Commander',
            ]
        );

        User::updateOrCreate(
            ['email' => 'superadmin@dbquest.test'],
            [
                'name' => 'System Super Admin',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'suc_name' => 'DB Quest Central Command',
                'xp' => 5000,
                'level' => 20,
                'streak_days' => 30,
                'avatar_badge' => 'admin-01',
                'title' => 'Grand Schema Architect',
            ]
        );

        $worldsData = [
            [
                'slug' => 'database-fundamentals',
                'number' => 1,
                'title' => 'Database Fundamentals',
                'subtitle' => 'Tables, Schemas & Data Integrity',
                'description' => 'Learn how real tables, primary keys, and records are forged inside a live database engine.',
                'theme_color' => 'cyan',
                'icon' => 'layers',
            ],
            [
                'slug' => 'relational-database',
                'number' => 2,
                'title' => 'Relational Database',
                'subtitle' => 'Foreign Keys & Multi-Table Joins',
                'description' => 'Connect departments, courses, and enrollments with relational integrity.',
                'theme_color' => 'emerald',
                'icon' => 'git-branch',
            ],
            [
                'slug' => 'erd-database-design',
                'number' => 3,
                'title' => 'ERD & Database Design',
                'subtitle' => 'Normalization & Schema Architecture',
                'description' => 'Transform messy business requirements into clean, normalized Third Normal Form schemas.',
                'theme_color' => 'violet',
                'icon' => 'compass',
            ],
            [
                'slug' => 'sql-fundamentals',
                'number' => 4,
                'title' => 'SQL Fundamentals',
                'subtitle' => 'SELECT, Filtering, Sorting & Aggregation',
                'description' => 'Master precision data retrieval from university and enterprise datasets.',
                'theme_color' => 'amber',
                'icon' => 'terminal',
            ],
            [
                'slug' => 'advanced-sql',
                'number' => 5,
                'title' => 'Advanced SQL',
                'subtitle' => 'Subqueries, CTEs & Boss Battles',
                'description' => 'Tackle corrupted production datasets, duplicate anomalies, and complex analytical queries.',
                'theme_color' => 'rose',
                'icon' => 'flame',
            ],
            [
                'slug' => 'database-administration',
                'number' => 6,
                'title' => 'Database Administration',
                'subtitle' => 'Indexing, Optimization & Recovery',
                'description' => 'Step into the DBA Command Center to tune slow queries and protect mission-critical data.',
                'theme_color' => 'sky',
                'icon' => 'shield',
            ],
        ];

        $worlds = [];
        foreach ($worldsData as $w) {
            $worlds[$w['slug']] = World::updateOrCreate(['slug' => $w['slug']], $w);
        }

        $universitySeed = <<<'SQL'
CREATE TABLE departments (
    dept_id INTEGER PRIMARY KEY,
    dept_code TEXT NOT NULL UNIQUE,
    dept_name TEXT NOT NULL
);

CREATE TABLE students (
    student_id TEXT PRIMARY KEY,
    full_name TEXT NOT NULL,
    course TEXT NOT NULL,
    year_level INTEGER NOT NULL,
    gpa REAL NOT NULL,
    dept_id INTEGER NOT NULL REFERENCES departments(dept_id)
);

INSERT INTO departments (dept_id, dept_code, dept_name) VALUES
(1, 'CCS', 'College of Computer Studies'),
(2, 'COE', 'College of Engineering'),
(3, 'CBA', 'College of Business Administration');

INSERT INTO students (student_id, full_name, course, year_level, gpa, dept_id) VALUES
('2026-001', 'Maya Lin', 'BSIT', 2, 1.25, 1),
('2026-002', 'Carlos Mendoza', 'BSCS', 3, 1.50, 1),
('2026-003', 'Sophia Reyes', 'BSIT', 1, 1.15, 1),
('2026-004', 'Liam OConnor', 'BSCE', 4, 1.75, 2),
('2026-005', 'Aria Santos', 'BSIT', 3, 1.10, 1),
('2026-006', 'Noah Kim', 'BSBA', 2, 2.00, 3),
('2026-007', 'Zoe Navarro', 'BSIT', 4, 1.35, 1),
('2026-008', 'Ethan Cruz', 'BSCS', 2, 1.40, 1);
SQL;

        $missions = [
            [
                'world_id' => $worlds['database-fundamentals']->id,
                'slug' => 'build-registrar-table',
                'code' => 'MISSION 01',
                'title' => 'Forge the Courses Table',
                'difficulty' => 'beginner',
                'mode' => 'adventure',
                'scenario' => 'The university system needs a new `courses` table in your live sandbox database to store course codes and titles.',
                'objective' => 'Write a `CREATE TABLE courses` statement with columns `course_code TEXT PRIMARY KEY` and `course_title TEXT NOT NULL`.',
                'hint' => 'CREATE TABLE courses (course_code TEXT PRIMARY KEY, course_title TEXT NOT NULL);',
                'starter_sql' => "-- Create the courses table in your live sandbox\nCREATE TABLE courses (\n    \n);",
                'seed_sql' => $universitySeed,
                'evaluation_type' => 'state_assertion',
                'expected_sql' => null,
                'assertion_sql' => "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'courses'",
                'expected_assertion_value' => '1',
                'xp_reward' => 100,
                'sort_order' => 1,
                'created_by' => $instructor->id,
            ],
            [
                'world_id' => $worlds['database-fundamentals']->id,
                'slug' => 'enlist-the-freshmen',
                'code' => 'MISSION 02',
                'title' => 'Enlist the New Recruit',
                'difficulty' => 'beginner',
                'mode' => 'adventure',
                'scenario' => 'A new BSIT transfer student just arrived at the registrar desk and must be inserted into the `students` table.',
                'objective' => "Insert student `'2026-099'`, `'Kairos Vega'`, course `'BSIT'`, year_level `1`, gpa `1.30`, dept_id `1` into `students`.",
                'hint' => "INSERT INTO students (student_id, full_name, course, year_level, gpa, dept_id) VALUES ('2026-099', 'Kairos Vega', 'BSIT', 1, 1.30, 1);",
                'starter_sql' => "-- Insert the new BSIT student into the students table\nINSERT INTO students (student_id, full_name, course, year_level, gpa, dept_id)\nVALUES ();",
                'seed_sql' => $universitySeed,
                'evaluation_type' => 'state_assertion',
                'expected_sql' => null,
                'assertion_sql' => "SELECT COUNT(*) FROM students WHERE student_id = '2026-099' AND full_name = 'Kairos Vega' AND course = 'BSIT'",
                'expected_assertion_value' => '1',
                'xp_reward' => 120,
                'sort_order' => 2,
                'created_by' => $instructor->id,
            ],
            [
                'world_id' => $worlds['relational-database']->id,
                'slug' => 'join-the-departments',
                'code' => 'MISSION 03',
                'title' => 'Bridge the Colleges',
                'difficulty' => 'intermediate',
                'mode' => 'adventure',
                'scenario' => 'The Dean wants a unified roster showing each student alongside their college name from the `departments` table.',
                'objective' => 'Return `full_name`, `course`, and `dept_name` for all students by joining `students` and `departments` on `dept_id`.',
                'hint' => 'SELECT s.full_name, s.course, d.dept_name FROM students s JOIN departments d ON s.dept_id = d.dept_id;',
                'starter_sql' => "-- Join students with departments\nSELECT s.full_name, s.course, d.dept_name\nFROM students s\n",
                'seed_sql' => $universitySeed,
                'evaluation_type' => 'result_set',
                'expected_sql' => 'SELECT s.full_name, s.course, d.dept_name FROM students s JOIN departments d ON s.dept_id = d.dept_id',
                'xp_reward' => 150,
                'sort_order' => 3,
                'created_by' => $instructor->id,
            ],
            [
                'world_id' => $worlds['sql-fundamentals']->id,
                'slug' => 'the-missing-students',
                'code' => 'MISSION 04',
                'title' => 'The Missing Students',
                'difficulty' => 'intermediate',
                'mode' => 'adventure',
                'scenario' => 'The university registrar needs a list of students enrolled in the BS Information Technology (`BSIT`) program.',
                'objective' => "Write an SQL query that retrieves `student_id`, `full_name`, and `course` for all students where `course = 'BSIT'`.",
                'hint' => "SELECT student_id, full_name, course FROM students WHERE course = 'BSIT';",
                'starter_sql' => "-- Write your SQL query here\nSELECT\n    student_id, full_name, course\nFROM\n    students\nWHERE\n    ",
                'seed_sql' => $universitySeed,
                'evaluation_type' => 'result_set',
                'expected_sql' => "SELECT student_id, full_name, course FROM students WHERE course = 'BSIT'",
                'xp_reward' => 100,
                'sort_order' => 4,
                'created_by' => $instructor->id,
            ],
            [
                'world_id' => $worlds['sql-fundamentals']->id,
                'slug' => 'top-five-honor-roll',
                'code' => 'MISSION 05',
                'title' => 'Top 5 Honor Roll',
                'difficulty' => 'intermediate',
                'mode' => 'arena',
                'scenario' => 'Scholarship committee needs the top 5 highest-performing students (lowest GPA number = highest grade in this grading scale).',
                'objective' => 'Retrieve `student_id`, `full_name`, and `gpa` for the top 5 students ordered by `gpa ASC`.',
                'hint' => 'SELECT student_id, full_name, gpa FROM students ORDER BY gpa ASC LIMIT 5;',
                'starter_sql' => "-- Retrieve top 5 students (lowest GPA value is best)\nSELECT student_id, full_name, gpa\nFROM students\n",
                'seed_sql' => $universitySeed,
                'evaluation_type' => 'ordered_result_set',
                'expected_sql' => 'SELECT student_id, full_name, gpa FROM students ORDER BY gpa ASC LIMIT 5',
                'xp_reward' => 140,
                'sort_order' => 5,
                'created_by' => $instructor->id,
            ],
            [
                'world_id' => $worlds['advanced-sql']->id,
                'slug' => 'boss-duplicate-purge',
                'code' => 'BOSS BATTLE',
                'title' => 'The Phantom Duplicate Anomaly',
                'difficulty' => 'boss',
                'mode' => 'adventure',
                'scenario' => 'ALERT: A fictional fintech company suffered a payment-sync glitch! Duplicate customer emails are corrupting billing runs.',
                'objective' => 'Identify every `email` that appears more than once in `customers` along with its `duplicate_count`, ordered by `email ASC`.',
                'hint' => 'SELECT email, COUNT(*) AS duplicate_count FROM customers GROUP BY email HAVING COUNT(*) > 1 ORDER BY email ASC;',
                'starter_sql' => "-- Boss Battle: Detect duplicate customer emails\nSELECT email, COUNT(*) AS duplicate_count\nFROM customers\n",
                'seed_sql' => <<<'SQL'
CREATE TABLE customers (
    customer_id INTEGER PRIMARY KEY,
    full_name TEXT NOT NULL,
    email TEXT NOT NULL,
    tier TEXT NOT NULL
);

INSERT INTO customers (customer_id, full_name, email, tier) VALUES
(1, 'Dana Mercer', 'dana@nexus.io', 'PRO'),
(2, 'Dana Mercer (Dup)', 'dana@nexus.io', 'PRO'),
(3, 'Marcus Cole', 'marcus@nexus.io', 'FREE'),
(4, 'Elena Rostova', 'elena@nexus.io', 'ENTERPRISE'),
(5, 'Elena Rostova (2)', 'elena@nexus.io', 'ENTERPRISE'),
(6, 'Elena Rostova (3)', 'elena@nexus.io', 'ENTERPRISE'),
(7, 'Tariq Zain', 'tariq@nexus.io', 'PRO');
SQL,
                'evaluation_type' => 'ordered_result_set',
                'expected_sql' => 'SELECT email, COUNT(*) AS duplicate_count FROM customers GROUP BY email HAVING COUNT(*) > 1 ORDER BY email ASC',
                'xp_reward' => 300,
                'boss_max_hp' => 1000,
                'sort_order' => 6,
                'created_by' => $instructor->id,
            ],
            [
                'world_id' => $worlds['database-administration']->id,
                'slug' => 'dba-index-optimization',
                'code' => 'DBA LAB 01',
                'title' => 'Index the Bottleneck',
                'difficulty' => 'advanced',
                'mode' => 'dba',
                'scenario' => 'Production telemetry shows slow full-table scans on `audit_logs(event_type)` during peak hours.',
                'objective' => 'Create an index named `idx_audit_event_type` on `audit_logs(event_type)` to accelerate lookups.',
                'hint' => 'CREATE INDEX idx_audit_event_type ON audit_logs(event_type);',
                'starter_sql' => "-- Optimize audit_logs lookups\nCREATE INDEX ",
                'seed_sql' => <<<'SQL'
CREATE TABLE audit_logs (
    log_id INTEGER PRIMARY KEY,
    actor TEXT NOT NULL,
    event_type TEXT NOT NULL,
    created_at TEXT NOT NULL
);

INSERT INTO audit_logs (log_id, actor, event_type, created_at) VALUES
(1, 'sys_admin', 'LOGIN_SUCCESS', '2026-12-16 06:00:00'),
(2, 'dba_bot', 'BACKUP_COMPLETE', '2026-12-16 06:15:00'),
(3, 'unknown_ip', 'AUTH_FAILED', '2026-12-16 06:30:00');
SQL,
                'evaluation_type' => 'state_assertion',
                'assertion_sql' => "SELECT COUNT(*) FROM sqlite_master WHERE type = 'index' AND name = 'idx_audit_event_type'",
                'expected_assertion_value' => '1',
                'xp_reward' => 220,
                'sort_order' => 7,
                'created_by' => $instructor->id,
            ],
        ];

        foreach ($missions as $m) {
            Mission::updateOrCreate(['slug' => $m['slug']], $m);
        }

        $achievements = [
            [
                'slug' => 'first-query',
                'title' => 'First Blood Query',
                'description' => 'Successfully pass your very first live database mission.',
                'icon' => 'zap',
                'xp_bonus' => 50,
            ],
            [
                'slug' => 'boss-slayer',
                'title' => 'Anomaly Slayer',
                'description' => 'Defeat a Database Boss Battle mission.',
                'icon' => 'sword',
                'xp_bonus' => 150,
            ],
            [
                'slug' => 'dba-initiate',
                'title' => 'DBA Initiate',
                'description' => 'Complete a Database Administration Simulator lab.',
                'icon' => 'shield',
                'xp_bonus' => 100,
            ],
        ];

        foreach ($achievements as $a) {
            Achievement::updateOrCreate(['slug' => $a['slug']], $a);
        }
    }
}
