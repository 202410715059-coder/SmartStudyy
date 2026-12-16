<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);
session_start();
function respond(array $data,int $status=200): never { http_response_code($status); echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function inputData(): array { $d=json_decode(file_get_contents('php://input') ?: '{}',true); return is_array($d)?$d:[]; }
function aiConfig(): array {
  // ponytail: base is the tunnel; AI_BASE_URL overrides. Key: NINE_ROUTER_KEY.
  $cfg=['base'=>'https://rz3qanw.abc-tunnel.us/v1','key'=>getenv('NINE_ROUTER_KEY')?:'', 'model'=>getenv('AI_MODEL')?:'Free-LLM-AI'];
  if($v=getenv('AI_BASE_URL')) $cfg['base']=$v;
  return $cfg;
}
function plainMath(string $s): string {
  // ponytail: bubble chat itu teks polos, bukan renderer LaTeX. Tanpa regex rumit:
  // buang perintah, ubah pola sisa "\frac{a}{b}" jadi "a / b", lalu buang brace/dolar.
  $s=strtr($s,[
    '\\dfrac'=>'','\\frac'=>'','\\text'=>'','\\mathrm'=>'','\\mathbf'=>'','\\operatorname'=>'','\\mbox'=>'','\\textrm'=>'',
    '\\times'=>'×','\\cdot'=>'·','\\div'=>'/','\\approx'=>'≈','\\leq'=>'≤','\\geq'=>'≥','\\neq'=>'≠','\\pm'=>'±',
    '\\left'=>'','\\right'=>'','\\,'=>', ','\\;'=>' ','\\!'=>'','\\ '=>' ',
    '\\alpha'=>'α','\\beta'=>'β','\\gamma'=>'γ','\\delta'=>'δ','\\pi'=>'π','\\mu'=>'μ','\\sigma'=>'σ','\\theta'=>'θ','\\lambda'=>'λ','\\Delta'=>'Δ','\\infty'=>'∞','\\sqrt'=>'√','\\%'=>'%',
  ]);
  while(str_contains($s,'}{')) $s=str_replace('}{',' / ',$s);   // \frac{a}{b} -> a / b
  $s=str_replace(['{','}'],'',$s);
  $s=str_replace(['\\[','\\]','\\(','\\)','$$','$'],'',$s);
  $s=str_replace(['^','_','\\'],'',$s);
  return trim(preg_replace('/[ \t]{2,}/u',' ',$s));
}
function okAnswer(string $t): bool {
  // ponytail: router kadang mengembalikan loop penolakan berbahasa Inggris; buang 1x dan ganti model.
  foreach(['I will not','I cannot','I am an AI'] as $sig) if(substr_count($t,$sig)>=2) return false;
  return true;
}
function callModel(string $key,string $model,string $instructions,string $prompt,bool $jsonMode=false): string {
  $base=rtrim(aiConfig()['base'],'/');
  $payload=[
    'model'=>$model,
    'messages'=>[['role'=>'system','content'=>$instructions],['role'=>'user','content'=>$prompt]],
    'max_tokens'=>1800,
    'temperature'=>0.4,
    // ponytail: router mengirim SSE kalau stream tidak dimatikan eksplisit; JSON ketat dibutuhkan json_decode.
    'stream'=>false,
  ];
  if($jsonMode) $payload['response_format']=['type'=>'json_object'];
  $ch=curl_init($base.'/chat/completions');
  curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','Authorization: Bearer '.$key],CURLOPT_POSTFIELDS=>json_encode($payload,JSON_UNESCAPED_UNICODE),CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>(int)(getenv('AI_TIMEOUT')?:120)]);
  $raw=curl_exec($ch); $status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $err=curl_error($ch);
  if($raw===false) throw new RuntimeException('Tidak dapat terhubung ke layanan AI di '.$base.'. Pastikan server menyala dan ekstensi cURL aktif. '.$err);
  $data=json_decode($raw,true);
  if($status<200||$status>=300){
    $msg=$data['error']['message']??(is_string($data['error']??null)?$data['error']:('HTTP '.$status)); error_log('SmartStudy AI error HTTP '.$status.': '.$msg);
    if($status===400||$status===401||$status===403) throw new RuntimeException('Layanan AI menolak permintaan. Periksa API key dan model yang tersedia. (HTTP '.$status.') '.$msg);
    if($status===429) throw new RuntimeException('Batas permintaan tercapai. Coba lagi nanti.');
    throw new RuntimeException('Layanan AI mengalami kendala (HTTP '.$status.'). Coba lagi beberapa saat.');
  }
  $text=(string)($data['choices'][0]['message']['content']??'');
  if(trim($text)==='') throw new RuntimeException('Layanan AI tidak mengembalikan teks. Coba lagi.');
  return trim($text);
}
if(empty($_SESSION['user_id'])) respond(['ok'=>false,'message'=>'Silakan masuk ke SmartStudy terlebih dahulu.'],401);
$body=inputData(); $mode=(string)($body['mode']??'chat'); $cfg=aiConfig(); $key=$cfg['key'];
if($key==='') respond(['ok'=>false,'message'=>'API key 9Router belum diatur. Set variabel lingkungan NINE_ROUTER_KEY (lihat README_9ROUTER.md).'],503);
$model=$cfg['model'];
try {
  if($mode==='chat') {
    $message=trim((string)($body['message']??''));
    if($message===''||mb_strlen($message)>4000) respond(['ok'=>false,'message'=>'Pertanyaan wajib diisi dan maksimal 4.000 karakter.'],422);
    $instructions='Kamu adalah SmartStudy AI Learning Coach, asisten belajar mahasiswa berbahasa Indonesia. Jawab jelas, ramah, terstruktur, dan mendidik. Bantu memahami konsep, berikan contoh dan langkah belajar. Jangan mengaku membaca materi kuliah atau memiliki sitasi bila tidak diberikan. Jika konteks kurang, tanyakan klarifikasi. Jangan mengarang sumber. Untuk permintaan berbahaya, tolak dengan aman. Batasi jawaban biasanya 2-6 paragraf. Format jawaban untuk bubble chat sempit: teks polos + markdown ringan (**tebal**, daftar bernomor, baris baru). JANGAN pakai LaTeX/$$...$$ atau \\frac; tulis rumus satu baris, misal: 2.400.000 / 1.000 = 2.400.';
    $answer='';
    // ponytail: 2 kandidat saja; urutan = model utama lalu AI_FALLBACK_MODEL (default top-tier).
    foreach(array_values(array_unique([$model,getenv('AI_FALLBACK_MODEL')?:'top-tier'])) as $m){
      try { $t=plainMath(callModel($key,$m,$instructions,$message)); } catch(Throwable $e){ continue; }
      if(okAnswer($t)) { $answer=$t; $model=$m; break; }
    }
    if($answer==='') throw new RuntimeException('Model AI mengembalikan jawaban tidak berguna. Coba lagi atau ganti AI_MODEL.');
    respond(['ok'=>true,'answer'=>$answer,'model'=>$model]);
  }
  if($mode==='quiz') {
    $topic=trim((string)($body['topic']??'Kecerdasan Buatan dan strategi belajar'));
    if($topic===''||mb_strlen($topic)>300) respond(['ok'=>false,'message'=>'Topik kuis maksimal 300 karakter.'],422);
    $instructions='Buat kuis edukasi dalam bahasa Indonesia. Kembalikan HANYA JSON valid dengan bentuk: {"title":"...","questions":[{"q":"...","opts":["...","...","...","..."],"answer":0,"explain":"..."}]}. Buat tepat 5 pertanyaan pilihan ganda, tiap pertanyaan 4 opsi dan answer berupa indeks 0 sampai 3. Satu jawaban benar. Penjelasan singkat. Pastikan jawaban benar dan opsi tidak ambigu.';
    $raw=callModel($key,$model,$instructions,'Buat kuis 5 soal tentang: '.$topic,true);
    $json=json_decode($raw,true);
    if(!is_array($json)||!isset($json['questions'])||!is_array($json['questions'])||count($json['questions'])!==5) throw new RuntimeException('Format kuis AI tidak sesuai. Tekan Mulai kuis lagi.');
    foreach($json['questions'] as $q){if(!isset($q['q'],$q['opts'],$q['answer'],$q['explain'])||!is_array($q['opts'])||count($q['opts'])!==4||!is_numeric($q['answer'])||(int)$q['answer']<0||(int)$q['answer']>3)throw new RuntimeException('AI menghasilkan soal yang tidak lengkap. Coba lagi.');}
    respond(['ok'=>true,'title'=>mb_substr((string)($json['title']??('Kuis: '.$topic)),0,180),'questions'=>$json['questions']]);
  }
  if($mode==='save_quiz') {
    $title=mb_substr(trim((string)($body['title']??'Kuis AI SmartStudy')),0,180); $score=(int)($body['score']??-1); $total=(int)($body['total']??0); $details=$body['details']??[];
    if($total<1||$total>20||$score<0||$score>$total) respond(['ok'=>false,'message'=>'Hasil kuis tidak valid.'],422);
    $pdo=db(); $stmt=$pdo->prepare('INSERT INTO quiz_results(user_id,quiz_title,score,total_questions,details) VALUES(?,?,?,?,?)'); $stmt->execute([(int)$_SESSION['user_id'],$title,$score,$total,json_encode($details,JSON_UNESCAPED_UNICODE)]);
    respond(['ok'=>true,'message'=>'Hasil kuis tersimpan.']);
  }
  respond(['ok'=>false,'message'=>'Mode AI tidak dikenal.'],404);
} catch(Throwable $e) { error_log('SmartStudy AI error: '.$e->getMessage()); respond(['ok'=>false,'message'=>$e instanceof RuntimeException?$e->getMessage():'Terjadi kesalahan saat memproses AI. Periksa log PHP.'],500); }