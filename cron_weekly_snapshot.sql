-- dipanggil launchd tiap Senin 01:00 (lihat ~/Library/LaunchAgents/ai.smartstudy.weekly.plist)
-- Sumber data & kriteria at_risk disamakan dengan snapshotClass() di api/index.php.
-- Menulis minggu berjalan untuk setiap kelas (termasuk kelas tanpa mahasiswa).
-- ponytail: N+1 subquery per mahasiswa, satu minggu saja. Riwayat lama dibekukan (lihat README).
INSERT INTO weekly_reports (class_id, week_start, payload)
SELECT t.class_id, DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY),
       JSON_OBJECT('total', t.total, 'active', t.active, 'at_risk', t.at_risk,
                   'total_hours', t.total_hours, 'avg_quiz', t.avg_quiz, 'source', 'launchd')
FROM (
  SELECT c.id AS class_id,
         COUNT(a.user_id) AS total,
         COALESCE(SUM(CASE WHEN a.sessions > 0 THEN 1 ELSE 0 END), 0) AS active,
         COALESCE(SUM(CASE WHEN a.sessions = 0 OR a.overdue >= 2 OR (a.quiz_avg IS NOT NULL AND a.quiz_avg < 60) THEN 1 ELSE 0 END), 0) AS at_risk,
         COALESCE(ROUND(SUM(a.hours), 1), 0) AS total_hours,
         ROUND(AVG(a.quiz_avg), 1) AS avg_quiz
  FROM classes c
  LEFT JOIN enrollments e ON e.class_id = c.id
  LEFT JOIN (
    SELECT u.id AS user_id,
           COALESCE((SELECT SUM(ss.duration_minutes)/60 FROM study_sessions ss
                     WHERE ss.user_id=u.id
                       AND ss.studied_at>=DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
                       AND ss.studied_at<DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 7 DAY)), 0) AS hours,
           (SELECT COUNT(*) FROM study_sessions ss
                     WHERE ss.user_id=u.id
                       AND ss.studied_at>=DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
                       AND ss.studied_at<DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 7 DAY)) AS sessions,
           (SELECT ROUND(AVG(q.score/q.total_questions*100), 1) FROM quiz_results q
                     WHERE q.user_id=u.id AND q.total_questions>0) AS quiz_avg,
           (SELECT COUNT(*) FROM tasks t WHERE t.user_id=u.id AND t.status='open'
                     AND t.due_date<DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)) AS overdue
    FROM users u
  ) a ON a.user_id = e.user_id
  GROUP BY c.id
) t
ON DUPLICATE KEY UPDATE payload=VALUES(payload), generated_at=NOW();
