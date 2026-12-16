const $ = (selector, root=document) => root.querySelector(selector);
const $$ = (selector, root=document) => [...root.querySelectorAll(selector)];
const API="api/index.php";
async function api(action, options={}) { const response=await fetch(`${API}?${action.includes("&")?action.replace(/^([a-z-]+)/,$1=>"action="+$1):"action="+encodeURIComponent(action)}`, {credentials:"same-origin",headers:{"Content-Type":"application/json",...(options.headers||{})},...options}); let data; try{data=await response.json()}catch{throw new Error("Respons server tidak valid. Pastikan PHP dan MySQL aktif.")} if(!response.ok||data.ok===false)throw new Error(data.message||"Permintaan gagal."); return data; }
let authMode="login";
let currentUserRole="mahasiswa";
const AUTH_KEY="smartstudy_demo_session";
document.addEventListener("DOMContentLoaded",()=>{});
function initials(name){return (name||"Mahasiswa").trim().split(/\s+/).slice(0,2).map(part=>part[0]).join("").toUpperCase()||"SS"}
function setUserIdentity(user){const name=user?.name||"Mahasiswa";const email=user?.email||"";const shortName=name.split(/\s+/).slice(0,2).join(" ");$("#sidebarUserName").textContent=shortName;$("#sidebarAvatar").textContent=initials(name);$("#topAvatar").textContent=initials(name);$("#topUserName").textContent=shortName;const subtitle=$(".welcome-row .subtitle");if(subtitle)subtitle.textContent=`Hai, ${name.split(/\s+/)[0]}! Siap membuat progres hari ini? Mari mulai dari prioritasmu.`;document.title=`SmartStudy — ${shortName}`;if(email)console.info("Sesi demo SmartStudy untuk",email)}
function finishLogin(user){setUserIdentity(user);document.body.classList.add("authenticated");localStorage.removeItem(AUTH_KEY);sessionStorage.removeItem(AUTH_KEY);$("#loginError").textContent="";toast(`Selamat datang, ${user.name.split(/\s+/)[0]}!`);const dosen=user.role==="dosen";currentUserRole=dosen?"dosen":"mahasiswa";document.body.classList.toggle("is-dosen",dosen);$("#sidebarUserRole").textContent=dosen?"Dosen":"Mahasiswa";$$(".dosen-only").forEach(b=>b.hidden=!dosen);$$(".mahasiswa-only").forEach(b=>b.hidden=dosen);if(dosen){showView("kelas");loadDosenClasses()}else{showView("dashboard");loadTasks();loadCheckins()}}
function logout(){api("logout",{method:"POST",body:"{}"}).catch(()=>{}).finally(()=>{localStorage.removeItem(AUTH_KEY);sessionStorage.removeItem(AUTH_KEY);document.body.classList.remove("authenticated");$("#loginForm").reset();$("#loginError").textContent="";$("#loginName").focus();window.scrollTo({top:0,behavior:"smooth"})})}
$("label[for=loginName]").hidden=true;$("#loginName").hidden=true;$("#loginName").required=false;
$("#loginForm").addEventListener("submit",async e=>{e.preventDefault();const name=$("#loginName").value.trim(),email=$("#loginEmail").value.trim(),password=$("#loginPassword").value;const error=$("#loginError");if(!email||!password||(authMode==="register"&&!name)){error.textContent="Lengkapi semua data yang diperlukan.";return}if(password.length<8){error.textContent="Kata sandi minimal 8 karakter.";return}const submit=$(".auth-submit");submit.disabled=true;try{const result=await api("auth",{method:"POST",body:JSON.stringify({mode:authMode,name,email,password,role:$("#loginRole").value})});finishLogin(result.user)}catch(err){error.textContent=err.message+ (err.message.includes("server")?" Jalankan melalui XAMPP dan cek pengaturan api/config.php.":"")}finally{submit.disabled=false}});
$("#authModeToggle").addEventListener("click",()=>{authMode=authMode==="login"?"register":"login";const registering=authMode==="register";$("#loginTitle").textContent=registering?"Buat akun SmartStudy":"Masuk ke SmartStudy";$(".eyebrow").textContent=registering?"MULAI PERJALANAN BELAJARMU":"SELAMAT DATANG KEMBALI";$(".auth-subtitle").textContent=registering?"Buat akun untuk menyimpan rencana dan progres belajarmu.":"Lanjutkan perjalanan belajarmu dengan rencana yang lebih terarah.";$("label[for=loginName]").hidden=!registering;$("#loginName").hidden=!registering;$("#loginName").required=registering;$("#loginPassword").autocomplete=registering?"new-password":"current-password";$(".auth-submit").innerHTML=registering?"Daftar akun <span>→</span>":"Masuk ke akun <span>→</span>";$("#authModeToggle").innerHTML=registering?'Sudah punya akun? <strong>Masuk</strong>':'Belum punya akun? <strong>Daftar sekarang</strong>';$("#loginError").textContent=""});
api("me").then(result=>{finishLogin(result.user)}).catch(()=>{});
$("#togglePassword").addEventListener("click",()=>{const field=$("#loginPassword"),show=field.type==="password";field.type=show?"text":"password";$("#togglePassword").textContent=show?"Sembunyi":"Lihat";$("#togglePassword").setAttribute("aria-label",show?"Sembunyikan kata sandi":"Tampilkan kata sandi")});
$("#logoutBtn").addEventListener("click",logout);$("#topUserButton").addEventListener("click",logout);

let toastTimer;
function toast(message){const el=$("#toast");el.textContent=message;el.classList.add("show");clearTimeout(toastTimer);toastTimer=setTimeout(()=>el.classList.remove("show"),3000)}
function showView(name){if(currentUserRole==="dosen"&&!(["kelas","settings"].includes(name)))return;if(currentUserRole==="mahasiswa"&&name==="kelas")return;$$(".view").forEach(v=>v.classList.toggle("active",v.id===`view-${name}`));$$(".nav-item[data-view]").forEach(b=>b.classList.toggle("active",b.dataset.view===name));const active=$(`.nav-item[data-view="${name}"]`);$("#breadcrumbCurrent").textContent=active?active.textContent.trim():"Dashboard";$("#sidebar").classList.remove("open");window.scrollTo({top:0,behavior:"smooth"})}
$$("[data-view]").forEach(b=>b.addEventListener("click",()=>showView(b.dataset.view)));
$$("[data-go]").forEach(b=>b.addEventListener("click",()=>showView(b.dataset.go)));
$("#mobileMenu").addEventListener("click",()=>$("#sidebar").classList.toggle("open"));
$("#notificationBtn").addEventListener("click",()=>toast("Kamu punya 1 tugas dengan tenggat dekat."));
const dateNow=new Date();$("#todayLabel").textContent=dateNow.toLocaleDateString("id-ID",{weekday:"short",day:"numeric",month:"short"});$("#dateFull").textContent=dateNow.toLocaleDateString("id-ID",{weekday:"long",day:"numeric",month:"long",year:"numeric"});

function openModal(id){const el=$("#"+id);el.classList.add("open");el.setAttribute("aria-hidden","false");const focusable=$("input,select,textarea,button",el);if(focusable) setTimeout(()=>focusable.focus(),80)}
function closeModal(id){const el=$("#"+id);el.classList.remove("open");el.setAttribute("aria-hidden","true")}
$$("[data-close-modal]").forEach(b=>b.addEventListener("click",()=>closeModal(b.dataset.closeModal)));
$$(".modal-backdrop").forEach(bg=>bg.addEventListener("click",e=>{if(e.target===bg)closeModal(bg.id)}));
document.addEventListener("keydown",e=>{if(e.key==="Escape")$$(".modal-backdrop.open").forEach(m=>closeModal(m.id))});

let currentSession="Aktivitas belajar";
function startSession(name){currentSession=name;$("#sessionModalTitle").textContent="Mulai sesi belajar";$("#sessionStartName").textContent=name;openModal("sessionModal")}
$$("[data-start-session]").forEach(b=>b.addEventListener("click",()=>startSession(b.dataset.startSession)));
$("#goToCheckin").addEventListener("click",()=>{closeModal("sessionModal");showView("checkin");const select=$("#sessionCourse");const name=currentSession.toLowerCase();if(name.includes("sql")||name.includes("basis"))select.value="Basis Data — Latihan Query SQL";else if(name.includes("jaringan"))select.value="Jaringan Komputer — Review konsep";else if(name.includes("kuis")||name.includes("ai"))select.value="Kecerdasan Buatan — Kuis formatif";toast("Sesi dipilih. Isi check-in setelah belajar.")});

$("#replanBtn").addEventListener("click",()=>openModal("replanModal"));
$("#confirmReplan").addEventListener("click",()=>{closeModal("replanModal");toast("Usulan rencana disetujui untuk demo. Dalam sistem nyata, perubahan disimpan setelah konfirmasi.");});

$("#addTaskBtn").addEventListener("click",()=>{const d=new Date();d.setDate(d.getDate()+2);$("#newTaskDue").value=d.toISOString().slice(0,10);openModal("taskModal")});
$("#taskForm").addEventListener("submit",async e=>{e.preventDefault();const name=$("#newTaskName").value.trim(),course=$("#newTaskCourse").value.trim(),due=$("#newTaskDue").value,difficulty=$("#newTaskDifficulty").value;try{await api("tasks",{method:"POST",body:JSON.stringify({title:name,course_name:course,due_date:due,difficulty})});await loadTasks();closeModal("taskModal");e.target.reset();toast("Tugas tersimpan ke database.")}catch(err){toast(err.message)}});
async function loadTasks(){try{const result=await api("tasks");const tbody=$("#taskRows");tbody.innerHTML="";result.tasks.forEach(task=>{const row=document.createElement("tr");row.dataset.status=task.status;row.dataset.id=task.id;const diffTag=task.difficulty==="Sulit"?"tag-high":task.difficulty==="Sedang"?"tag-medium":"tag-low";row.innerHTML=`<td><div class="task-name"><span class="course-dot dot-purple"></span><div><strong></strong><small></small></div></div></td><td></td><td></td><td><span class="tag ${diffTag}"></span></td><td><button class="status-toggle"></button></td>`;row.querySelector(".task-name strong").textContent=task.title;row.querySelector(".task-name small").textContent=task.course_name;const due=new Date(task.due_date+"T12:00:00");row.children[1].textContent=due.toLocaleDateString("id-ID",{day:"numeric",month:"short",year:"numeric"});row.children[2].textContent=task.difficulty;row.querySelector(".tag").textContent=task.priority;const btn=row.querySelector(".status-toggle");btn.dataset.id=task.id;tbody.append(row);setStatusButton(btn,task.status);attachStatus(btn);});updateTaskCount();applyTaskFilter()}catch(err){console.warn("Gagal memuat tugas:",err.message)}}
function setStatusButton(btn,status){btn.className=status==="done"?"status-toggle status-done":"status-toggle status-open";btn.textContent=status==="done"?"Selesai ✓":"Belum selesai"}
function attachStatus(btn){btn.addEventListener("click",async()=>{const row=btn.closest("tr"),status=row.dataset.status==="open"?"done":"open";try{await api("task-status",{method:"POST",body:JSON.stringify({id:Number(row.dataset.id),status})});row.dataset.status=status;setStatusButton(btn,status);updateTaskCount();applyTaskFilter();toast("Status tugas diperbarui dan disimpan.")}catch(err){toast(err.message)}})}
function updateTaskCount(){$("#openTaskCount").textContent=$$('#taskRows tr[data-status="open"]').length}
let taskFilter="all";
function applyTaskFilter(){$$("#taskRows tr").forEach(row=>row.style.display=taskFilter==="all"||row.dataset.status===taskFilter?"":"none")}
$$(".filter-tab").forEach(btn=>btn.addEventListener("click",()=>{$$(".filter-tab").forEach(x=>x.classList.toggle("active",x===btn));taskFilter=btn.dataset.filter;applyTaskFilter()}));

$("#checkinForm").addEventListener("submit",async e=>{e.preventDefault();const course=$("#sessionCourse").value,duration=parseInt($("#sessionDuration").value,10),focus=parseInt($("#focusLevel").value,10),outcome=$("#sessionOutcome").value.trim(),obstacle=$("#sessionObstacle").value.trim();if(!course){toast("Pilih mata kuliah atau aktivitas terlebih dahulu.");return}try{await api("checkins",{method:"POST",body:JSON.stringify({course_name:course,duration_minutes:duration,focus_level:focus,outcome,obstacle})});await loadCheckins();e.target.reset();toast("Check-in tersimpan ke database. Progres belajar diperbarui.")}catch(err){toast(err.message)}});
async function loadCheckins(){try{const result=await api("checkins");const area=$("#recentCheckins");area.innerHTML="";result.checkins.forEach(item=>{const row=document.createElement("div");row.className="recent-row";row.innerHTML='<span class="recent-check">✓</span><div><strong></strong><small></small></div>';row.querySelector("strong").textContent=item.course_name.split("—").pop().trim();const d=new Date(item.studied_at.replace(" ","T"));row.querySelector("small").textContent=`${d.toLocaleDateString("id-ID",{day:"numeric",month:"short"})} · ${item.duration_minutes} menit · Fokus ${({1:"sulit",2:"cukup",3:"baik"})[item.focus_level]||"—"}`;area.append(row)});$("#completedSessions").innerHTML=`${result.checkins.length} <span>sesi</span>`}catch(err){console.warn("Gagal memuat check-in:",err.message)}}


async function aiRequest(payload){const response=await fetch("api/ai.php",{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload)});let data;try{data=await response.json()}catch{throw new Error("Respons AI tidak valid. Pastikan Apache/PHP aktif.")}if(!response.ok||data.ok===false)throw new Error(data.message||"Permintaan AI gagal.");return data}
// ponytail: markdown minimal untuk bubble (tebal + baris tunggal). Ganti ke marked.js kalau butuh tabel/link.
function smallMd(text){
  const out=[];
  String(text).split("\n").forEach((line,idx)=>{
    if(idx)out.push(document.createElement("br"));
    line.split(/(\*\*[^*]+\*\*)/).forEach(chunk=>{
      if(!chunk)return;
      if(/^\*\*[^*]+\*\*$/.test(chunk)){const b=document.createElement("strong");b.textContent=chunk.slice(2,-2);out.push(b)}
      else out.push(document.createTextNode(chunk));
    });
  });
  return out;
}
function addMessage(text,type="assistant",meta="SmartStudy AI"){const msg=document.createElement("div");msg.className=`message ${type==="user"?"user-message":"assistant-message"}`;const av=document.createElement("div");av.className="message-avatar";av.textContent=type==="user"?"KR":"✦";const bubble=document.createElement("div");bubble.className="message-bubble";String(text).split(/\n{2,}/).forEach(part=>{const p=document.createElement("p");smallMd(part).forEach(n=>p.append(n));bubble.append(p)});if(type!=="user"){const sm=document.createElement("small");sm.textContent=meta;bubble.append(sm)}msg.append(av,bubble);const chips=$(".suggestion-chips",$("#chatMessages"));if(chips)chips.remove();$("#chatMessages").append(msg);$("#chatMessages").scrollTop=$("#chatMessages").scrollHeight;return msg}
async function sendCoachMessage(text){const input=$("#chatInput"),send=$(".send-button",$("#chatForm"));addMessage(text,"user");input.value="";input.disabled=true;send.disabled=true;const waiting=addMessage("Sedang menyusun jawaban…","assistant","SmartStudy AI · memproses");try{const result=await aiRequest({mode:"chat",message:text});waiting.remove();addMessage(result.answer,"assistant","SmartStudy AI · jawaban dari model AI")}catch(err){waiting.remove();addMessage("Maaf, jawaban AI gagal dibuat. "+err.message,"assistant","SmartStudy AI · kendala koneksi")}finally{input.disabled=false;send.disabled=false;input.focus()}}
$("#chatForm").addEventListener("submit",e=>{e.preventDefault();const text=$("#chatInput").value.trim();if(text)sendCoachMessage(text)});
$$("[data-prompt]").forEach(b=>b.addEventListener("click",()=>sendCoachMessage(b.dataset.prompt)));

let quizQuestions=[],quizIndex=0,quizScore=0,quizSelected=null,quizAnswered=false,quizTitle="Kuis AI SmartStudy",quizSaving=false;
function renderQuiz(){const q=quizQuestions[quizIndex];$("#quizTitle").textContent=quizTitle;$("#quizCounter").textContent=`Pertanyaan ${quizIndex+1} dari ${quizQuestions.length}`;$("#quizProgressBar").style.width=`${(quizIndex+1)/quizQuestions.length*100}%`;$("#quizFeedback").textContent="";$("#quizFeedback").className="quiz-feedback";$("#quizNext").disabled=true;$("#quizNext").textContent="Jawab & lanjut →";quizSelected=null;quizAnswered=false;const area=$("#quizQuestionArea");area.innerHTML="";const question=document.createElement("div");question.className="quiz-question";question.textContent=q.q;const options=document.createElement("div");options.className="quiz-options";q.opts.forEach((opt,i)=>{const btn=document.createElement("button");btn.type="button";btn.className="quiz-option";const letter=document.createElement("span");letter.className="option-letter";letter.textContent=String.fromCharCode(65+i);const label=document.createElement("span");label.textContent=opt;btn.append(letter,label);btn.addEventListener("click",()=>{if(quizAnswered)return;quizSelected=i;$$('.quiz-option',options).forEach(o=>o.classList.remove("selected"));btn.classList.add("selected");$("#quizNext").disabled=false});options.append(btn)});area.append(question,options)}
$("#startQuizBtn").addEventListener("click",async()=>{const topic=prompt("Topik kuis apa yang ingin kamu latih?", "Agen cerdas dan Intelligent Agent");if(topic===null)return;const button=$("#startQuizBtn");button.disabled=true;button.textContent="Membuat kuis AI…";try{const result=await aiRequest({mode:"quiz",topic:topic.trim()||"strategi belajar mahasiswa"});quizQuestions=result.questions;quizTitle=result.title||"Kuis AI SmartStudy";quizIndex=0;quizScore=0;renderQuiz();openModal("quizModal")}catch(err){toast(err.message)}finally{button.disabled=false;button.innerHTML='Mulai kuis <span>→</span>'}});
$("#quizNext").addEventListener("click",async()=>{if(quizSaving)return;if(quizSelected===null&& !quizAnswered)return;if(!quizAnswered){quizAnswered=true;const q=quizQuestions[quizIndex];const opts=$$(".quiz-option",$("#quizQuestionArea"));opts[q.answer].classList.add("correct");if(quizSelected===Number(q.answer)){quizScore++;$("#quizFeedback").textContent="Benar! "+q.explain;$("#quizFeedback").classList.add("correct-text")}else{opts[quizSelected].classList.add("wrong");$("#quizFeedback").textContent="Belum tepat. "+q.explain;$("#quizFeedback").classList.add("wrong-text")}$("#quizNext").textContent=quizIndex===quizQuestions.length-1?"Lihat hasil":"Pertanyaan berikutnya →";return}if(quizIndex<quizQuestions.length-1){quizIndex++;renderQuiz();return}const area=$("#quizQuestionArea");area.innerHTML=`<div class="quiz-question">Kuis selesai! Skormu ${quizScore} dari ${quizQuestions.length}.</div><p style="font-size:11px;color:#8589a4;line-height:1.7">Hasil kuis disimpan ke akun SmartStudy kamu.</p>`;$("#quizCounter").textContent="HASIL KUIS";$("#quizProgressBar").style.width="100%";$("#quizFeedback").textContent="";$("#quizNext").textContent="Selesai";$("#quizNext").disabled=true;quizSaving=true;try{await aiRequest({mode:"save_quiz",title:quizTitle,score:quizScore,total:quizQuestions.length,details:quizQuestions.map((q,i)=>({question:q.q,selected:i===quizIndex?quizSelected:null}))});toast("Hasil kuis tersimpan ke database.")}catch(err){toast("Kuis selesai, tetapi hasil belum tersimpan: "+err.message)}finally{quizSaving=false;$("#quizNext").disabled=false;$("#quizNext").onclick=()=>closeModal("quizModal")}});

$("#saveSettings").addEventListener("click",()=>toast("Preferensi disimpan untuk sesi demo ini."));
$("#settingsForm").addEventListener("submit",e=>{e.preventDefault();toast("Preferensi disimpan untuk sesi demo ini.")});
$("#exportProgress").addEventListener("click",()=>downloadText("smartstudy-ringkasan-progres.txt","SmartStudy — Ringkasan Progres (Data Demo)\nWaktu belajar: 8,5 jam\nKepatuhan rencana: 78%\nSesi selesai: 12\nCatatan: seluruh angka adalah contoh UI prototipe."));
$("#exportData").addEventListener("click",()=>downloadText("smartstudy-data-demo.txt","SmartStudy — Ekspor Data Demo\nProfil belajar: malam 19.00–22.00\nDurasi sesi: 50 menit\nTarget mingguan: 10 jam\nData ini hanya contoh UI dan bukan data backend."));
$("#deleteData").addEventListener("click",()=>{if(confirm("Hapus data demo yang ditambahkan di halaman ini?")){$$("#taskRows tr[data-status='open']").forEach((row,i)=>{if(i>2)row.remove()});$("#checkinForm").reset();toast("Aksi penghapusan disimulasikan. Tidak ada data server yang dihapus.")}});
function downloadText(filename,text){const blob=new Blob([text],{type:"text/plain;charset=utf-8"});const url=URL.createObjectURL(blob);const a=document.createElement("a");a.href=url;a.download=filename;a.click();URL.revokeObjectURL(url);toast("File ringkasan demo disiapkan.")}

let weekOffset=0;function updateWeekLabel(){const start=new Date(2026,9,12+weekOffset*7),end=new Date(start);end.setDate(start.getDate()+6);$("#weekLabel").textContent=`${start.getDate()}–${end.getDate()} ${end.toLocaleDateString("id-ID",{month:"short",year:"numeric"})}`;if(weekOffset!==0)toast("Navigasi kalender demo: jadwal contoh tidak berubah otomatis.")}$("#prevWeek").addEventListener("click",()=>{weekOffset--;updateWeekLabel()});$("#nextWeek").addEventListener("click",()=>{weekOffset++;updateWeekLabel()});


// Dataset Student Performance: CSV dibersihkan oleh Python, kemudian disimpan ke MySQL.
async function loadDatasetSummary(){
  try{
    const r=await api("dataset-summary");
    const s=r.summary;
    $("#datasetTotal").textContent=Number(s.total||0).toLocaleString("id-ID");
    $("#datasetAverage").textContent=s.average_score===null?"—":s.average_score;
    $("#datasetStudy").textContent=s.average_study_hours===null?"—":`${s.average_study_hours} jam`;
    $("#datasetAttendance").textContent=s.average_attendance===null?"—":`${s.average_attendance}%`;
    const grades=$("#datasetGrades"); grades.innerHTML="";
    if(!s.grades.length){grades.textContent="Belum ada data";return}
    s.grades.forEach(g=>{const tag=document.createElement("span");tag.textContent=`${g.final_grade}: ${g.total}`;grades.append(tag)});
  }catch(err){console.warn("Ringkasan dataset:",err.message)}
}
$("#datasetImportForm").addEventListener("submit",async e=>{
  e.preventDefault();
  const file=$("#datasetCsv").files[0]; if(!file){toast("Pilih file CSV terlebih dahulu.");return}
  const button=$("#datasetImportBtn"),message=$("#datasetMessage");
  const form=new FormData(); form.append("dataset",file);
  button.disabled=true;button.textContent="Mengimpor…";message.textContent="Sedang mengimpor data ke MySQL.";
  try{
    const response=await fetch(`${API}?action=dataset-import`,{method:"POST",credentials:"same-origin",body:form});
    const result=await response.json();
    if(!response.ok||result.ok===false)throw new Error(result.message||"Import gagal.");
    message.textContent=result.message+" Data dengan student_id sama akan diperbarui.";
    await loadDatasetSummary();e.target.reset();toast("Dataset berhasil diimpor.");
  }catch(err){message.textContent=err.message;toast(err.message)}
  finally{button.disabled=false;button.textContent="Import ke Database"}
});
// Pencarian dataset ditangani oleh dataset-search.js agar tetap aktif
// meskipun ada error JavaScript pada fitur lain.

const originalShowView=showView;
showView=function(name){originalShowView(name);if(name==="dataset")loadDatasetSummary();if(name==="kelas")loadDosenClasses()};

// ---- Dashboard dosen: agregat per kelas. Transkrip chat AI tidak diambil. ----
async function loadDosenClasses(){
  try{
    const r=await api("dosen-classes");
    const sel=$("#dosenClassSelect"); sel.innerHTML="";
    if(!r.classes.length){sel.innerHTML='<option value="">Belum ada kelas</option>';return}
    r.classes.forEach(c=>{const o=document.createElement("option");o.value=c.id;o.textContent=`${c.name} · ${c.students} mahasiswa`;sel.append(o)});
    await loadDosenDashboard(sel.value);
  }catch(err){toast(err.message)}
}
async function loadDosenDashboard(classId){
  const tbody=$("#dosenRows");
  if(!classId){tbody.innerHTML='<tr><td colspan="6" class="empty-state">Belum ada kelas. Buat kelas di panel bawah.</td></tr>';return}
  try{
    const r=await api(`dosen-dashboard&class_id=${encodeURIComponent(classId)}`);
    $("#dosenTotal").textContent=r.summary.total;
    $("#dosenActive").textContent=r.summary.active;
    $("#dosenRisk").textContent=r.summary.at_risk;
    tbody.innerHTML="";
    if(!r.students.length){tbody.innerHTML='<tr><td colspan="6" class="empty-state">Belum ada mahasiswa di kelas ini.</td></tr>';return}
    r.students.forEach(st=>{
      const risk = st.sessions_14d===0 || st.overdue>=2 || (st.quiz_avg!==null && st.quiz_avg<60);
      const row=document.createElement("tr");
      row.innerHTML='<td><div class="task-name"><span class="course-dot dot-purple"></span><div><strong></strong><small></small></div></div></td><td>__h</td><td>__s</td><td>__q</td><td>__o</td><td><span class="tag __tag">__st</span></td>';
      row.querySelector("strong").textContent=st.name;
      row.querySelector("small").textContent=st.email;
      row.children[1].textContent=`${st.hours_14d} jam`;
      row.children[2].textContent=st.sessions_14d;
      row.children[3].textContent=st.quiz_avg===null?"—":`${st.quiz_avg}%`;
      row.children[4].textContent=st.overdue;
      const tag=row.querySelector(".tag");
      tag.classList.add(risk?"tag-high":"tag-low");
      tag.textContent=risk?"Perlu perhatian":"Aman";
      if(st.sessions_14d===0&&st.quiz_count===0) row.children[1].title="Belum ada sesi belajar / kuis tercatat";
      tbody.append(row);
    });
    await api(`dosen-weekly-snapshot-view&class_id=${encodeURIComponent(classId)}`).catch(()=>{});
    await renderWeeklyTrend(classId);
  }catch(err){tbody.innerHTML=`<tr><td colspan="6" class="empty-state"></td></tr>`;tbody.querySelector("td").textContent=err.message}
}
async function renderWeeklyTrend(classId){
  const box=$("#weeklyChart"), note=$("#weeklyNote");
  try{
    const r=await api(`dosen-weekly-history&class_id=${encodeURIComponent(classId)}`);
    if(!r.weeks.length){box.innerHTML='<p class="empty-state">Belum ada snapshot. Tekan “Simpan minggu ini”.</p>';note.textContent="";return}
    const max=Math.max(...r.weeks.map(w=>w.payload.total_hours||0),1);
    box.innerHTML="";
    r.weeks.forEach(w=>{
      const col=document.createElement("div"); col.className="weekly-bar";
      const bar=document.createElement("i"); bar.style.height=`${Math.round((w.payload.total_hours||0)/max*110)}px`;
      const val=document.createElement("b"); val.textContent=`${w.payload.total_hours||0}j`;
      const lab=document.createElement("small"); lab.textContent=w.week_start.slice(5);
      col.append(val,bar,lab); box.append(col);
    });
    const last=r.weeks[r.weeks.length-1];
    note.textContent=`Snapshot terakhir: ${last.generated_at} · minggu ${last.week_start} · ${last.payload.active}/${last.payload.total} mahasiswa aktif, ${last.payload.at_risk} perlu perhatian.`;
  }catch(err){box.innerHTML='<p class="empty-state"></p>';box.querySelector("p").textContent=err.message}
}
$("#weeklySnapshotBtn").addEventListener("click",async e=>{
  e.preventDefault();
  const classId=$("#dosenClassSelect").value; if(!classId){toast("Pilih kelas dulu.");return}
  e.target.disabled=true;
  try{const r=await api("dosen-weekly-snapshot",{method:"POST",body:JSON.stringify({class_id:Number(classId)})});toast(`Snapshot minggu ${r.week_start} disimpan.`);await renderWeeklyTrend(classId)}
  catch(err){toast(err.message)}finally{e.target.disabled=false}
});
$("#dosenClassForm").addEventListener("submit",async e=>{
  e.preventDefault();
  const name=$("#newClassName").value.trim(),term=$("#newClassTerm").value.trim();
  if(name.length<3){toast("Nama kelas minimal 3 karakter.");return}
  try{await api("dosen-class-create",{method:"POST",body:JSON.stringify({name,term})});e.target.reset();toast("Kelas dibuat.");await loadDosenClasses()}catch(err){toast(err.message)}
});
$("#dosenEnrollForm").addEventListener("submit",async e=>{
  e.preventDefault();
  const classId=$("#dosenClassSelect").value,email=$("#enrollEmail").value.trim();
  if(!classId){toast("Buat kelas terlebih dahulu.");return}
  try{await api("dosen-enroll",{method:"POST",body:JSON.stringify({class_id:Number(classId),email})});e.target.reset();toast("Mahasiswa ditambahkan.");await loadDosenClasses()}catch(err){toast(err.message)}
});
$("#dosenClassSelect").addEventListener("change",e=>loadDosenDashboard(e.target.value));
