<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

// =====================================================================
// CORS: izinkan frontend (Vercel / aplikasi Capacitor / localhost)
// =====================================================================
$allowedOrigins = [
  'https://smartstudyy.vercel.app',
  'https://localhost',        // Capacitor / Cordova Android
  'capacitor://localhost',    // Capacitor iOS
  'ionic://localhost',
  'http://localhost',
  'http://127.0.0.1',
];
$origin     = $_SERVER['HTTP_ORIGIN'] ?? '';
$originBase = preg_replace('#:\d+$#', '', $origin); // buang port (localhost:5500, dst.)
$isAllowed  = $origin !== '' && (
  in_array($origin, $allowedOrigins, true) ||
  in_array($originBase, $allowedOrigins, true) ||
  preg_match('#^https://smartstudyy[a-z0-9-]*\.vercel\.app$#', $origin) // preview Vercel
);
if ($isAllowed) {
  header('Access-Control-Allow-Origin: ' . $origin);
  header('Access-Control-Allow-Credentials: true');
  header('Vary: Origin');
}
header('Access-Control-Allow-Headers: Content-Type, X-Session-Token');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Max-Age: 86400');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; } // preflight

// =====================================================================
// Header respons umum
// =====================================================================
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

// =====================================================================
// Session: cookie + token header (X-Session-Token) untuk aplikasi/WebView
// =====================================================================
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
ini_set('session.use_strict_mode', '1'); // tolak session ID yang tidak dikenal
$tok = $_SERVER['HTTP_X_SESSION_TOKEN'] ?? '';
if (preg_match('/^[A-Za-z0-9,-]{22,128}$/', $tok)) session_id($tok);
session_set_cookie_params([
  'lifetime' => 0,
  'path'     => '/',
  'httponly' => true,
  'secure'   => $isHttps,
  'samesite' => $isHttps ? 'None' : 'Lax',
]);
session_start();

// =====================================================================
// Fungsi pembantu
// =====================================================================
function out(array $data, int $status = 200) { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function body(): array { $raw = file_get_contents('php://input'); $data = json_decode($raw ?: '{}', true); return is_array($data) ? $data : []; }
function needUser(): int { if (empty($_SESSION['user_id'])) out(['ok'=>false,'message'=>'Silakan masuk terlebih dahulu.'], 401); return (int)$_SESSION['user_id']; }
function logAction(PDO $pdo, int $userId, string $action, ?string $entity = null, ?int $entityId = null): void { $s=$pdo->prepare('INSERT INTO audit_logs(user_id,action,entity_type,entity_id) VALUES(?,?,?,?)'); $s->execute([$userId,$action,$entity,$entityId]); }
function weekStart(string $date): string { return date('Y-m-d', strtotime('monday this week', strtotime($date))); }

// ponytail: N minggu ke belakang, tidak ada dukungan timezone selain server. Ganti kalau dosen lintas zona waktu.
function snapshotClass(PDO $pdo, int $classId, string $week): array {
  $sql="SELECT u.id,u.name,
          COALESCE((SELECT SUM(ss.duration_minutes)/60 FROM study_sessions ss WHERE ss.user_id=u.id AND ss.studied_at>=? AND ss.studied_at<DATE_ADD(?,INTERVAL 7 DAY)),0) AS hours,
          (SELECT COUNT(*) FROM study_sessions ss WHERE ss.user_id=u.id AND ss.studied_at>=? AND ss.studied_at<DATE_ADD(?,INTERVAL 7 DAY)) AS sessions,
          (SELECT ROUND(AVG(q.score/q.total_questions*100),1) FROM quiz_results q WHERE q.user_id=u.id AND q.total_questions>0) AS quiz_avg,
          (SELECT COUNT(*) FROM tasks t WHERE t.user_id=u.id AND t.status='open' AND t.due_date<?) AS overdue
        FROM users u JOIN enrollments e ON e.user_id=u.id WHERE e.class_id=? ORDER BY hours DESC,u.name";
  $st=$pdo->prepare($sql); $st->execute([$week,$week,$week,$week,$week,$classId]);
  $students=[]; $totalHours=0.0; $active=0; $risk=0; $overdue=0; $quizScores=[];
  foreach($st->fetchAll(PDO::FETCH_ASSOC) as $r){
    $h=round((float)$r['hours'],1); $s=(int)$r['sessions']; $o=(int)$r['overdue'];
    $q=$r['quiz_avg']===null?null:(float)$r['quiz_avg'];
    $bad=$s===0||$o>=2||($q!==null&&$q<60);
    $totalHours+=$h; if($s>0)$active++; if($bad)$risk++; $overdue+=$o; if($q!==null)$quizScores[]=$q;
    $students[]=['id'=>(int)$r['id'],'name'=>$r['name'],'hours'=>$h,'sessions'=>$s,'quiz_avg'=>$q,'overdue'=>$o,'risk'=>$bad];
  }
  $payload=['total'=>count($students),'active'=>$active,'at_risk'=>$risk,'total_hours'=>round($totalHours,1),
    'avg_quiz'=>$quizScores?round(array_sum($quizScores)/count($quizScores),1):null,'overdue'=>$overdue,'students'=>$students];
  $pdo->prepare('INSERT INTO weekly_reports(class_id,week_start,payload) VALUES(?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload),generated_at=NOW()')
      ->execute([$classId,$week,json_encode($payload,JSON_UNESCAPED_UNICODE)]);
  return ['week_start'=>$week,'report'=>$payload];
}

function needDosen(): void {
  if (($_SESSION['user_role'] ?? 'mahasiswa') !== 'dosen') out(['ok'=>false,'message'=>'Halaman ini hanya untuk dosen.'],403);
}

// =====================================================================
// Routing
// =====================================================================
try {
  $pdo = db();
  $action = $_GET['action'] ?? '';
  $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

  // ---------- Auth ----------
  if ($action === 'auth') {
    $data=body(); $mode=$data['mode'] ?? 'login'; $email=strtolower(trim((string)($data['email'] ?? ''))); $password=(string)($data['password'] ?? ''); $name=trim((string)($data['name'] ?? ''));
    $role=($data['role'] ?? 'mahasiswa')==='dosen' ? 'dosen' : 'mahasiswa';
    if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<8) out(['ok'=>false,'message'=>'Email tidak valid atau kata sandi kurang dari 8 karakter.'],422);
    if ($mode === 'register') {
      if (mb_strlen($name)<2 || mb_strlen($name)>120) out(['ok'=>false,'message'=>'Nama harus terdiri dari 2–120 karakter.'],422);
      $s=$pdo->prepare('SELECT id FROM users WHERE email=?'); $s->execute([$email]); if($s->fetch()) out(['ok'=>false,'message'=>'Email sudah terdaftar. Silakan masuk.'],409);
      $s=$pdo->prepare('INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,?)'); $s->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$role]); $uid=(int)$pdo->lastInsertId();
      $courses=[['Basis Data','purple'],['Jaringan Komputer','blue'],['Kecerdasan Buatan','lilac'],['Pemrograman Web','green'],['Analisis dan Desain Sistem','orange'],['Statistika','blue']];
      $ins=$pdo->prepare('INSERT INTO courses(user_id,name,color) VALUES(?,?,?)'); foreach($courses as $c)$ins->execute([$uid,$c[0],$c[1]]);
      $pdo->prepare('INSERT INTO user_preferences(user_id) VALUES(?)')->execute([$uid]);
      logAction($pdo,$uid,'account.register');
    } else {
      $s=$pdo->prepare('SELECT id,name,email,password_hash,role FROM users WHERE email=?'); $s->execute([$email]); $u=$s->fetch();
      if(!$u || !password_verify($password,$u['password_hash'])) out(['ok'=>false,'message'=>'Email atau kata sandi salah.'],401);
      $uid=(int)$u['id']; $name=$u['name']; $role=$u['role'];
      logAction($pdo,$uid,'account.login');
    }
    session_regenerate_id(true); $_SESSION['user_id']=$uid; $_SESSION['user_name']=$name; $_SESSION['user_email']=$email; $_SESSION['user_role']=$role;
    out(['ok'=>true,'token'=>session_id(),'user'=>['id'=>$uid,'name'=>$name,'email'=>$email,'role'=>$role]]);
  }
  if ($action === 'me') { $uid=needUser(); out(['ok'=>true,'user'=>['id'=>$uid,'name'=>$_SESSION['user_name'],'email'=>$_SESSION['user_email'],'role'=>$_SESSION['user_role']??'mahasiswa']]); }
  if ($action === 'logout') {
    $uid=(int)($_SESSION['user_id']??0); if($uid)logAction($pdo,$uid,'account.logout');
    $_SESSION=[];
    if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',(time()-42000),$p['path'],$p['domain'],$p['secure'],$p['httponly']);}
    session_destroy(); out(['ok'=>true]);
  }

  // ---------- Semua endpoint di bawah wajib login ----------
  $uid=needUser();

  // ---------- Dataset ----------
  if ($action === 'dataset-summary' && $method==='GET') {
    $total=(int)$pdo->query('SELECT COUNT(*) FROM student_performance_dataset')->fetchColumn();
    $avg=$pdo->query('SELECT AVG(final_exam_score) FROM student_performance_dataset')->fetchColumn();
    $study=$pdo->query('SELECT AVG(study_time_hours) FROM student_performance_dataset')->fetchColumn();
    $attendance=$pdo->query('SELECT AVG(attendance_percent) FROM student_performance_dataset')->fetchColumn();
    $grades=$pdo->query('SELECT final_grade, COUNT(*) AS total FROM student_performance_dataset GROUP BY final_grade ORDER BY total DESC')->fetchAll();
    out(['ok'=>true,'summary'=>['total'=>$total,'average_score'=>$avg===null?null:round((float)$avg,2),'average_study_hours'=>$study===null?null:round((float)$study,2),'average_attendance'=>$attendance===null?null:round((float)$attendance,2),'grades'=>$grades]]);
  }
  if ($action === 'dataset-search' && $method==='GET') {
    $studentId=filter_var($_GET['student_id']??null,FILTER_VALIDATE_INT);
    if (!$studentId || $studentId<1) out(['ok'=>false,'message'=>'Masukkan ID mahasiswa yang valid.'],422);
    $stmt=$pdo->prepare('SELECT student_id,gender,study_time_hours,attendance_percent,sleep_hours,previous_grade,final_exam_score,final_grade FROM student_performance_dataset WHERE student_id=? LIMIT 1');
    $stmt->execute([$studentId]);
    $student=$stmt->fetch(PDO::FETCH_ASSOC);
    if (!$student) out(['ok'=>false,'message'=>'Data mahasiswa tidak ditemukan.'],404);
    out(['ok'=>true,'student'=>$student]);
  }
  if ($action === 'dataset-import' && $method==='POST') {
    if (empty($_FILES['dataset']) || !is_uploaded_file($_FILES['dataset']['tmp_name'])) out(['ok'=>false,'message'=>'Pilih file CSV hasil pengolahan Python.'],422);
    if ($_FILES['dataset']['size'] > 15*1024*1024) out(['ok'=>false,'message'=>'Ukuran CSV maksimal 15 MB.'],413);
    $fh=fopen($_FILES['dataset']['tmp_name'],'r');
    if (!$fh) out(['ok'=>false,'message'=>'File CSV tidak dapat dibaca.'],422);
    $headers=fgetcsv($fh,0,',','"','\\');
    if (!$headers) { fclose($fh); out(['ok'=>false,'message'=>'CSV kosong.'],422); }
    $headers=array_map(static fn($v)=>strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string)$v))), $headers);
    $required=['student_id','gender','study_time_hours','attendance_percent','sleep_hours','parental_education','internet_access','extracurricular_activities','part_time_job','previous_grade','final_exam_score','final_grade'];
    $missing=array_diff($required,$headers);
    if ($missing) { fclose($fh); out(['ok'=>false,'message'=>'Kolom CSV tidak lengkap: '.implode(', ',$missing)],422); }
    $idx=array_flip($headers);
    $stmt=$pdo->prepare('INSERT INTO student_performance_dataset (student_id,gender,study_time_hours,attendance_percent,sleep_hours,parental_education,internet_access,extracurricular_activities,part_time_job,previous_grade,final_exam_score,final_grade) VALUES (?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE gender=VALUES(gender),study_time_hours=VALUES(study_time_hours),attendance_percent=VALUES(attendance_percent),sleep_hours=VALUES(sleep_hours),parental_education=VALUES(parental_education),internet_access=VALUES(internet_access),extracurricular_activities=VALUES(extracurricular_activities),part_time_job=VALUES(part_time_job),previous_grade=VALUES(previous_grade),final_exam_score=VALUES(final_exam_score),final_grade=VALUES(final_grade)');
    $count=0; $pdo->beginTransaction();
    try {
      while (($row=fgetcsv($fh,0,',','"','\\'))!==false) {
        if (count($row)!==count($headers)) continue;
        $vals=[]; foreach($required as $col) { $v=trim((string)($row[$idx[$col]]??'')); $vals[]=$v===''?null:$v; }
        if (!$vals[0]) continue;
        $stmt->execute($vals); $count++;
      }
      $pdo->commit();
    } catch(Throwable $e) { $pdo->rollBack(); fclose($fh); throw $e; }
    fclose($fh); logAction($pdo,$uid,'dataset.import','student_performance_dataset',$count);
    out(['ok'=>true,'imported'=>$count,'message'=>"Berhasil memproses {$count} baris dataset."]);
  }

  // ---------- Tugas ----------
  if ($action === 'tasks' && $method==='GET') {
    $s=$pdo->prepare('SELECT id,title,course_name,due_date,difficulty,priority,status,created_at FROM tasks WHERE user_id=? ORDER BY (status="open") DESC,due_date ASC,id DESC');
    $s->execute([$uid]); out(['ok'=>true,'tasks'=>$s->fetchAll()]);
  }
  if ($action === 'tasks' && $method==='POST') {
    $d=body(); $title=trim((string)($d['title']??'')); $course=trim((string)($d['course_name']??'')); $due=(string)($d['due_date']??''); $difficulty=(string)($d['difficulty']??'Sedang');
    if($title===''||$course===''||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$due)||!in_array($difficulty,['Mudah','Sedang','Sulit'],true)) out(['ok'=>false,'message'=>'Data tugas belum valid.'],422);
    $priority=$difficulty==='Sulit'?'Tinggi':($difficulty==='Sedang'?'Sedang':'Rendah');
    $s=$pdo->prepare('INSERT INTO tasks(user_id,title,course_name,due_date,difficulty,priority) VALUES(?,?,?,?,?,?)');
    $s->execute([$uid,$title,$course,$due,$difficulty,$priority]); $id=(int)$pdo->lastInsertId();
    logAction($pdo,$uid,'task.create','task',$id); out(['ok'=>true,'id'=>$id]);
  }
  if ($action === 'task-status' && $method==='POST') {
    $d=body(); $id=(int)($d['id']??0); $status=(string)($d['status']??'');
    if($id<1||!in_array($status,['open','done'],true)) out(['ok'=>false,'message'=>'Status tugas tidak valid.'],422);
    $s=$pdo->prepare('UPDATE tasks SET status=? WHERE id=? AND user_id=?'); $s->execute([$status,$id,$uid]);
    if(!$s->rowCount()) out(['ok'=>false,'message'=>'Tugas tidak ditemukan atau tidak berubah.'],404);
    logAction($pdo,$uid,'task.status','task',$id); out(['ok'=>true]);
  }

  // ---------- Check-in belajar ----------
  if ($action === 'checkins' && $method==='GET') {
    $s=$pdo->prepare('SELECT id,course_name,duration_minutes,focus_level,outcome,obstacle,studied_at FROM study_sessions WHERE user_id=? ORDER BY studied_at DESC LIMIT 20');
    $s->execute([$uid]); out(['ok'=>true,'checkins'=>$s->fetchAll()]);
  }
  if ($action === 'checkins' && $method==='POST') {
    $d=body(); $course=trim((string)($d['course_name']??'')); $duration=(int)($d['duration_minutes']??0); $focus=(int)($d['focus_level']??0); $outcome=trim((string)($d['outcome']??'')); $obstacle=trim((string)($d['obstacle']??''));
    if($course===''||$duration<1||$duration>600||$focus<1||$focus>3||$outcome==='') out(['ok'=>false,'message'=>'Data check-in belum valid.'],422);
    $s=$pdo->prepare('INSERT INTO study_sessions(user_id,course_name,duration_minutes,focus_level,outcome,obstacle) VALUES(?,?,?,?,?,?)');
    $s->execute([$uid,$course,$duration,$focus,$outcome,$obstacle?:null]); $id=(int)$pdo->lastInsertId();
    logAction($pdo,$uid,'checkin.create','study_session',$id); out(['ok'=>true,'id'=>$id]);
  }

  // ---------- Hapus data ----------
  if ($action === 'delete-my-data' && $method==='POST') {
    $pdo->beginTransaction();
    foreach(['tasks','study_sessions','study_plans','quiz_results','courses','user_preferences'] as $table){ $s=$pdo->prepare("DELETE FROM {$table} WHERE user_id=?"); $s->execute([$uid]); }
    logAction($pdo,$uid,'user.data_deleted'); $pdo->commit(); out(['ok'=>true]);
  }

  // ---------- Dosen ----------
  if ($action === 'dosen-classes' && $method==='GET') {
    needDosen();
    $s=$pdo->prepare('SELECT c.id,c.name,c.term,(SELECT COUNT(*) FROM enrollments e WHERE e.class_id=c.id) AS students FROM classes c WHERE c.dosen_id=? ORDER BY c.name'); $s->execute([$uid]);
    out(['ok'=>true,'classes'=>$s->fetchAll()]);
  }
  if ($action === 'dosen-class-create' && $method==='POST') {
    needDosen();
    $d=body(); $name=trim((string)($d['name']??'')); $term=trim((string)($d['term']??''));
    if (mb_strlen($name)<3||mb_strlen($name)>120) out(['ok'=>false,'message'=>'Nama kelas 3–120 karakter.'],422);
    $s=$pdo->prepare('INSERT INTO classes(dosen_id,name,term) VALUES(?,?,?)'); $s->execute([$uid,$name,$term?:null]); $newId=(int)$pdo->lastInsertId();
    logAction($pdo,$uid,'class.create','class',$newId); out(['ok'=>true,'id'=>$newId]);
  }
  if ($action === 'dosen-enroll' && $method==='POST') {
    needDosen();
    $d=body(); $classId=(int)($d['class_id']??0); $email=strtolower(trim((string)($d['email']??'')));
    $own=$pdo->prepare('SELECT id FROM classes WHERE id=? AND dosen_id=?'); $own->execute([$classId,$uid]);
    if (!$own->fetch()) out(['ok'=>false,'message'=>'Kelas tidak ditemukan.'],404);
    $s=$pdo->prepare('SELECT id,role FROM users WHERE email=?'); $s->execute([$email]); $u=$s->fetch();
    if (!$u) out(['ok'=>false,'message'=>'Mahasiswa dengan email itu belum terdaftar.'],404);
    if ($u['role']!=='mahasiswa') out(['ok'=>false,'message'=>'Akun itu bukan mahasiswa.'],422);
    $pdo->prepare('INSERT IGNORE INTO enrollments(class_id,user_id) VALUES(?,?)')->execute([$classId,(int)$u['id']]);
    logAction($pdo,$uid,'class.enroll','class',$classId);
    out(['ok'=>true,'message'=>'Mahasiswa ditambahkan ke kelas.']);
  }
  if ($action === 'dosen-dashboard' && $method==='GET') {
    needDosen();
    $classId=(int)($_GET['class_id']??0);
    $own=$pdo->prepare('SELECT id,name,term FROM classes WHERE id=? AND dosen_id=?'); $own->execute([$classId,$uid]); $class=$own->fetch();
    if (!$class) out(['ok'=>false,'message'=>'Kelas tidak ditemukan.'],404);
    // Satu query agregat: jam belajar 14 hari, rata-rata kuis, tugas terlambat.
    $sql="SELECT u.id,u.name,u.email,
            COALESCE((SELECT SUM(ss.duration_minutes)/60 FROM study_sessions ss WHERE ss.user_id=u.id AND ss.studied_at>=DATE_SUB(NOW(),INTERVAL 14 DAY)),0) AS hours_14d,
            (SELECT COUNT(*) FROM study_sessions ss WHERE ss.user_id=u.id AND ss.studied_at>=DATE_SUB(NOW(),INTERVAL 14 DAY)) AS sessions_14d,
            (SELECT ROUND(AVG(q.score/q.total_questions*100),1) FROM quiz_results q WHERE q.user_id=u.id AND q.total_questions>0) AS quiz_avg,
            (SELECT COUNT(*) FROM quiz_results q WHERE q.user_id=u.id) AS quiz_count,
            (SELECT COUNT(*) FROM tasks t WHERE t.user_id=u.id AND t.status='open' AND t.due_date<CURDATE()) AS overdue
          FROM users u JOIN enrollments e ON e.user_id=u.id
          WHERE e.class_id=? ORDER BY hours_14d DESC,u.name";
    $st=$pdo->prepare($sql); $st->execute([$classId]); $rows=$st->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows as &$r){ $r['hours_14d']=round((float)$r['hours_14d'],1); $r['quiz_avg']=$r['quiz_avg']===null?null:(float)$r['quiz_avg']; $r['sessions_14d']=(int)$r['sessions_14d']; $r['quiz_count']=(int)$r['quiz_count']; $r['overdue']=(int)$r['overdue']; }
    unset($r);
    $active=0; $risk=[];
    foreach($rows as $r){
      if($r['sessions_14d']>0) $active++;
      // ponytail: ambang statis; ganti jadi konfigurasi kalau dosen minta.
      if($r['sessions_14d']===0 || $r['overdue']>=2 || ($r['quiz_avg']!==null && $r['quiz_avg']<60)) $risk[]=$r['name'];
    }
    out(['ok'=>true,'class'=>$class,'students'=>$rows,'summary'=>['total'=>count($rows),'active'=>$active,'at_risk'=>count($risk),'risk_names'=>$risk]]);
  }
  if ($action === 'dosen-weekly-snapshot' && $method==='POST') {
    needDosen();
    $d=body(); $classId=(int)($d['class_id']??0);
    $own=$pdo->prepare('SELECT id FROM classes WHERE id=? AND dosen_id=?'); $own->execute([$classId,$uid]);
    if(!$own->fetch()) out(['ok'=>false,'message'=>'Kelas tidak ditemukan.'],404);
    $req=(string)($d['week']??'');
    if($req!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$req)||!strtotime($req))) out(['ok'=>false,'message'=>'Format minggu harus YYYY-MM-DD.'],422);
    $week=weekStart($req!==''?$req:date('Y-m-d'));
    if($week>weekStart(date('Y-m-d'))) out(['ok'=>false,'message'=>'Minggu tidak boleh melewati minggu berjalan.'],422);
    out(['ok'=>true]+snapshotClass($pdo,$classId,$week));
  }
  if ($action === 'dosen-weekly-snapshot-view' && $method==='GET') {
    needDosen();
    $classId=(int)($_GET['class_id']??0);
    $own=$pdo->prepare('SELECT id FROM classes WHERE id=? AND dosen_id=?'); $own->execute([$classId,$uid]);
    if(!$own->fetch()) out(['ok'=>false,'message'=>'Kelas tidak ditemukan.'],404);
    out(['ok'=>true]+snapshotClass($pdo,$classId,weekStart(date('Y-m-d'))));
  }
  if ($action === 'dosen-weekly-history' && $method==='GET') {
    needDosen();
    $classId=(int)($_GET['class_id']??0);
    $own=$pdo->prepare('SELECT id FROM classes WHERE id=? AND dosen_id=?'); $own->execute([$classId,$uid]);
    if(!$own->fetch()) out(['ok'=>false,'message'=>'Kelas tidak ditemukan.'],404);
    $st=$pdo->prepare('SELECT week_start,payload,generated_at FROM weekly_reports WHERE class_id=? ORDER BY week_start DESC LIMIT 8');
    $st->execute([$classId]);
    $rows=array_reverse($st->fetchAll(PDO::FETCH_ASSOC));
    foreach($rows as &$r){ $r['payload']=json_decode($r['payload'],true); } unset($r);
    out(['ok'=>true,'weeks'=>$rows]);
  }

  out(['ok'=>false,'message'=>'Endpoint tidak dikenal.'],404);
} catch (Throwable $e) {
  if(isset($pdo)&&$pdo instanceof PDO&&$pdo->inTransaction())$pdo->rollBack();
  error_log('SmartStudy API error: '.$e->getMessage());
  out(['ok'=>false,'message'=>'Terjadi kesalahan server. Periksa konfigurasi database.'],500);
}