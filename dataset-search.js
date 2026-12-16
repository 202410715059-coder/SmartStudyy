(() => {
  "use strict";
  const form = document.getElementById("datasetSearchForm");
  const input = document.getElementById("datasetStudentId");
  const resultBox = document.getElementById("datasetSearchResult");
  const button = document.getElementById("datasetSearchBtn");
  const reset = document.getElementById("datasetSearchReset");
  if (!form || !input || !resultBox || !button) return;

  function openDatasetView() {
    document.querySelectorAll(".view").forEach(v => v.classList.toggle("active", v.id === "view-dataset"));
    document.querySelectorAll('.nav-item[data-view]').forEach(b => b.classList.toggle("active", b.dataset.view === "dataset"));
    const crumb = document.getElementById("breadcrumbCurrent");
    if (crumb) crumb.textContent = "Dataset Mahasiswa";
    const sidebar = document.getElementById("sidebar");
    if (sidebar) sidebar.classList.remove("open");
  }

  function safeText(value) {
    return value === null || value === undefined || value === "" ? "—" : String(value);
  }
  function number(value) {
    const n = Number(value);
    return Number.isFinite(n) ? n.toFixed(1) : "—";
  }
  function showError(message) {
    resultBox.replaceChildren();
    const p = document.createElement("p");
    p.className = "dataset-search-empty";
    p.textContent = message;
    resultBox.append(p);
  }
  function showStudent(student) {
    resultBox.innerHTML = `
      <div class="dataset-result-top"><div><small>HASIL PENCARIAN</small><h4></h4></div><span class="dataset-grade-badge"></span></div>
      <div class="dataset-result-grid">
        <div class="dataset-score-main"><span>Nilai akhir</span><strong></strong><small>dari 100</small></div>
        <div><span>Nilai sebelumnya</span><strong data-field="previous"></strong></div>
        <div><span>Kehadiran</span><strong data-field="attendance"></strong></div>
        <div><span>Waktu belajar</span><strong data-field="study"></strong></div>
        <div><span>Waktu tidur</span><strong data-field="sleep"></strong></div>
        <div><span>Jenis kelamin</span><strong data-field="gender"></strong></div>
      </div>`;
    resultBox.querySelector("h4").textContent = `Mahasiswa #${safeText(student.student_id)}`;
    resultBox.querySelector(".dataset-grade-badge").textContent = safeText(student.final_grade);
    resultBox.querySelector(".dataset-score-main strong").textContent = number(student.final_exam_score);
    resultBox.querySelector('[data-field="previous"]').textContent = number(student.previous_grade);
    resultBox.querySelector('[data-field="attendance"]').textContent = `${number(student.attendance_percent)}%`;
    resultBox.querySelector('[data-field="study"]').textContent = `${number(student.study_time_hours)} jam`;
    resultBox.querySelector('[data-field="sleep"]').textContent = `${number(student.sleep_hours)} jam`;
    resultBox.querySelector('[data-field="gender"]').textContent = safeText(student.gender);
  }

  async function searchStudent() {
    openDatasetView();
    const studentId = input.value.trim();
    if (!studentId || !/^\d+$/.test(studentId) || Number(studentId) < 1) {
      showError("Masukkan ID mahasiswa berupa angka yang valid.");
      input.focus();
      return;
    }
    button.disabled = true;
    button.textContent = "Mencari…";
    resultBox.textContent = "Sedang mencari data mahasiswa…";
    try {
      const url = `api/index.php?action=dataset-search&student_id=${encodeURIComponent(studentId)}`;
      const response = await fetch(url, { method: "GET", credentials: "same-origin", headers: { "Accept": "application/json" } });
      let data;
      try { data = await response.json(); }
      catch { throw new Error("Server tidak mengirim JSON. Periksa PHP/API di XAMPP."); }
      if (!response.ok || data.ok === false) throw new Error(data.message || `Pencarian gagal (${response.status}).`);
      if (!data.student) throw new Error("Data mahasiswa tidak ditemukan.");
      showStudent(data.student);
    } catch (err) {
      showError(err.message || "Pencarian gagal. Periksa koneksi server.");
    } finally {
      button.disabled = false;
      button.innerHTML = 'Cari Nilai <span>→</span>';
    }
  }

  // Tangkap submit dalam fase capture supaya browser tidak mengirim GET ke halaman utama.
  form.addEventListener("submit", event => {
    event.preventDefault();
    event.stopImmediatePropagation();
    searchStudent();
  }, true);
  button.addEventListener("click", event => {
    event.preventDefault();
    searchStudent();
  });
  if (reset) reset.addEventListener("click", event => {
    event.preventDefault();
    form.reset();
    resultBox.innerHTML = '<span class="dataset-search-hint">Hasil pencarian nilai akan tampil di sini.</span>';
    input.focus();
  });
})();
