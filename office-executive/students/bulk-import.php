<?php
$page = 'students_bulk_import';
$pageTitle = 'Bulk Student Import - SchoolOS';
$topbarTitle = 'Bulk Import Students';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
require_once __DIR__ . '/../../Super admin/config/database.php';
require_once __DIR__ . '/../../school-admin/services/BulkAdmissionService.php';

$database = new Database();
$conn = $database->getConnection();
$school_id = $_SESSION['school_id'] ?? 0;

$service = new BulkAdmissionService($conn, $school_id);
$history = $service->getImportHistory();

// Calculate stats for widgets
$totalImports = count($history);
$importedToday = 0;
$failedImports = 0;
foreach($history as $h) {
    if (date('Y-m-d', strtotime($h['created_at'])) === date('Y-m-d')) {
        $importedToday += $h['success_count'];
    }
    $failedImports += $h['failed_count'];
}
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-[var(--bg-app)] p-6 lg:p-8">
    <div class="max-w-7xl mx-auto space-y-6">

        <!-- Top Widgets -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="panel p-6 flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-primary-100 dark:bg-primary-900/30 text-primary-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-file-excel"></i>
                </div>
                <div>
                    <p class="text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Total Imports</p>
                    <h3 class="text-2xl font-bold text-[var(--text-main)]"><?= $totalImports ?></h3>
                </div>
            </div>
            
            <div class="panel p-6 flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-user-check"></i>
                </div>
                <div>
                    <p class="text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Imported Today</p>
                    <h3 class="text-2xl font-bold text-[var(--text-main)]"><?= $importedToday ?></h3>
                </div>
            </div>
            
            <div class="panel p-6 flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-rose-100 dark:bg-rose-900/30 text-rose-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <p class="text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Failed Imports</p>
                    <h3 class="text-2xl font-bold text-[var(--text-main)]"><?= $failedImports ?></h3>
                </div>
            </div>
            
            <div class="panel p-6 flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-amber-100 dark:bg-amber-900/30 text-amber-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-folder-open"></i>
                </div>
                <div>
                    <p class="text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Pending Docs</p>
                    <h3 class="text-2xl font-bold text-[var(--text-main)]">Check Profiles</h3>
                </div>
            </div>
        </div>

        <!-- Main Upload Section -->
        <div class="panel p-0 overflow-hidden">
            <div class="bg-gradient-to-r from-primary-600 to-indigo-600 px-6 lg:px-8 py-6">
                <div class="flex justify-between items-center">
                    <div>
                        <h2 class="text-xl font-bold text-white flex items-center gap-2">
                            <i class="fa-solid fa-cloud-arrow-up"></i> Upload Excel File
                        </h2>
                        <p class="text-primary-100 text-sm mt-1">Import up to 5000 students at once using our Excel template.</p>
                    </div>
                    <a href="/schoolos/office-executive/controllers/BulkAdmissionController.php?action=download_template" class="bg-white/20 hover:bg-white/30 text-white border border-white/30 font-semibold py-2 px-4 rounded-xl text-sm transition-all flex items-center gap-2 backdrop-blur-sm">
                        <i class="fa-solid fa-download"></i> Download Template
                    </a>
                </div>
            </div>
            
            <div class="p-6 lg:p-8">
                <!-- Progress UI (Hidden initially) -->
                <div id="import-progress-ui" class="hidden mb-8">
                    <h3 class="text-sm font-bold text-[var(--text-main)] mb-3 flex items-center gap-2" id="progress-status-text">
                        <i class="fa-solid fa-circle-notch fa-spin text-primary-500"></i> Processing...
                    </h3>
                    <div class="w-full bg-[var(--bg-app)] rounded-full h-2.5 border border-[var(--border-color)] overflow-hidden">
                        <div id="progress-bar" class="bg-primary-600 h-2.5 rounded-full transition-all duration-300" style="width: 0%"></div>
                    </div>
                </div>

                <!-- Drag & Drop Zone -->
                <div id="upload-zone" class="border-2 border-dashed border-[var(--border-color)] hover:border-primary-500 bg-[var(--bg-app)] rounded-2xl p-10 text-center transition-all cursor-pointer relative group">
                    <input type="file" id="excel_file" accept=".xlsx" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                    <div class="w-16 h-16 rounded-full bg-primary-50 dark:bg-primary-900/20 text-primary-600 flex items-center justify-center text-3xl mx-auto mb-4 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-file-excel"></i>
                    </div>
                    <h3 class="text-lg font-bold text-[var(--text-main)] mb-1">Click or drag Excel file here</h3>
                    <p class="text-[var(--text-muted)] text-sm">Maximum file size 10MB. .xlsx only.</p>
                </div>
            </div>
        </div>
        
        <!-- Preview Section (Hidden initially) -->
        <div id="preview-section" class="panel p-6 hidden">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-lg font-bold text-[var(--text-main)]">Data Preview</h3>
                <div class="flex gap-2">
                    <button type="button" onclick="cancelImport()" class="px-4 py-2 border border-[var(--border-color)] hover:bg-[var(--bg-app)] rounded-xl text-sm font-semibold transition-all text-[var(--text-main)]">Cancel</button>
                    <button type="button" onclick="startImport()" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-semibold shadow-md shadow-emerald-500/20 transition-all flex items-center gap-2">
                        <i class="fa-solid fa-check"></i> Import Valid Records
                    </button>
                </div>
            </div>
            
            <div class="grid grid-cols-4 gap-4 mb-6">
                <div class="p-4 rounded-xl border border-[var(--border-color)] bg-[var(--bg-app)] text-center">
                    <div class="text-xl font-bold text-[var(--text-main)]" id="prev-total">0</div>
                    <div class="text-xs text-[var(--text-muted)] uppercase font-bold mt-1">Total Records</div>
                </div>
                <div class="p-4 rounded-xl border border-emerald-500/30 bg-emerald-50 dark:bg-emerald-900/10 text-center">
                    <div class="text-xl font-bold text-emerald-600" id="prev-valid">0</div>
                    <div class="text-xs text-emerald-600/80 uppercase font-bold mt-1">Valid Records</div>
                </div>
                <div class="p-4 rounded-xl border border-rose-500/30 bg-rose-50 dark:bg-rose-900/10 text-center">
                    <div class="text-xl font-bold text-rose-600" id="prev-invalid">0</div>
                    <div class="text-xs text-rose-600/80 uppercase font-bold mt-1">Invalid Records</div>
                </div>
                <div class="p-4 rounded-xl border border-[var(--border-color)] bg-[var(--bg-app)] text-center flex items-center justify-center">
                    <form action="/schoolos/office-executive/controllers/BulkAdmissionController.php?action=download_errors" method="POST" id="downloadErrorsForm">
                        <input type="hidden" name="errors_data" id="errors_data_input">
                        <button type="submit" id="btn-download-errors" class="text-sm font-bold text-rose-600 hover:text-rose-700 flex items-center gap-1 opacity-50 cursor-not-allowed" disabled>
                            <i class="fa-solid fa-download"></i> Error Report
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[var(--bg-app)] border-b border-[var(--border-color)]">
                            <th class="py-3 px-4 text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Row</th>
                            <th class="py-3 px-4 text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Admission No</th>
                            <th class="py-3 px-4 text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Student Name</th>
                            <th class="py-3 px-4 text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Class</th>
                            <th class="py-3 px-4 text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Status</th>
                        </tr>
                    </thead>
                    <tbody id="preview-tbody" class="text-sm">
                        <!-- Populated by JS -->
                    </tbody>
                </table>
            </div>
        </div>

        <!-- History Table -->
        <div class="panel p-0 overflow-hidden">
            <div class="px-6 py-5 border-b border-[var(--border-color)] flex justify-between items-center">
                <h3 class="text-lg font-bold text-[var(--text-main)]">Import History</h3>
            </div>
            <div class="p-0 overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[var(--bg-app)] border-b border-[var(--border-color)]">
                            <th class="py-3 px-6 text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Date</th>
                            <th class="py-3 px-6 text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">File Name</th>
                            <th class="py-3 px-6 text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Total</th>
                            <th class="py-3 px-6 text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Success</th>
                            <th class="py-3 px-6 text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Failed</th>
                            <th class="py-3 px-6 text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Duration</th>
                            <th class="py-3 px-6 text-xs font-bold text-[var(--text-muted)] uppercase tracking-wide">Status</th>
                        </tr>
                    </thead>
                    <tbody class="text-sm">
                        <?php foreach($history as $h): ?>
                        <tr class="border-b border-[var(--border-color)] last:border-0 hover:bg-[var(--bg-app)] transition-colors">
                            <td class="py-3 px-6 text-[var(--text-main)] font-medium"><?= date('d M Y, h:i A', strtotime($h['created_at'])) ?></td>
                            <td class="py-3 px-6 text-[var(--text-muted)]"><?= htmlspecialchars($h['file_name']) ?></td>
                            <td class="py-3 px-6 font-bold text-[var(--text-main)]"><?= $h['total_records'] ?></td>
                            <td class="py-3 px-6 font-bold text-emerald-600"><?= $h['success_count'] ?></td>
                            <td class="py-3 px-6 font-bold text-rose-600"><?= $h['failed_count'] ?></td>
                            <td class="py-3 px-6 text-[var(--text-muted)]"><?= $h['duration_seconds'] ?>s</td>
                            <td class="py-3 px-6">
                                <?php if($h['status'] === 'completed'): ?>
                                    <span class="bg-emerald-100 text-emerald-700 px-2.5 py-1 rounded-full text-xs font-bold">Completed</span>
                                <?php else: ?>
                                    <span class="bg-amber-100 text-amber-700 px-2.5 py-1 rounded-full text-xs font-bold">Partial</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($history)): ?>
                        <tr><td colspan="7" class="py-6 text-center text-[var(--text-muted)]">No import history found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</main>

<script>
let globalValidRecords = [];
let globalInvalidRecords = [];
let globalFileName = '';

document.getElementById('excel_file').addEventListener('change', function(e) {
    if(this.files.length === 0) return;
    
    let file = this.files[0];
    globalFileName = file.name;
    let formData = new FormData();
    formData.append('import_file', file);
    formData.append('action', 'upload_preview');

    // UI Updates
    document.getElementById('upload-zone').classList.add('hidden');
    document.getElementById('import-progress-ui').classList.remove('hidden');
    document.getElementById('progress-status-text').innerHTML = '<i class="fa-solid fa-circle-notch fa-spin text-primary-500"></i> Reading Excel File...';
    document.getElementById('progress-bar').style.width = '30%';

    fetch('/schoolos/office-executive/controllers/BulkAdmissionController.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        document.getElementById('progress-bar').style.width = '100%';
        setTimeout(() => { document.getElementById('import-progress-ui').classList.add('hidden'); }, 500);

        if(data.status === 'success') {
            globalValidRecords = data.valid_records;
            globalInvalidRecords = data.invalid_records;
            showPreview(data.summary, data.valid_records, data.invalid_records);
        } else {
            alert(data.message);
            cancelImport();
        }
    })
    .catch(err => {
        alert('Error uploading file');
        cancelImport();
    });
});

function showPreview(summary, valid, invalid) {
    document.getElementById('preview-section').classList.remove('hidden');
    document.getElementById('prev-total').textContent = summary.total;
    document.getElementById('prev-valid').textContent = summary.valid;
    document.getElementById('prev-invalid').textContent = summary.invalid;

    if(summary.invalid > 0) {
        let btn = document.getElementById('btn-download-errors');
        btn.disabled = false;
        btn.classList.remove('opacity-50', 'cursor-not-allowed');
        document.getElementById('errors_data_input').value = JSON.stringify(invalid);
    }

    let tbody = document.getElementById('preview-tbody');
    tbody.innerHTML = '';
    
    // Show up to 10 valid and 10 invalid
    let displayRecords = [...invalid.slice(0,10), ...valid.slice(0,10)];
    
    displayRecords.forEach(r => {
        let isError = !!r.data.Error;
        let tr = document.createElement('tr');
        tr.className = 'border-b border-[var(--border-color)] last:border-0';
        tr.innerHTML = `
            <td class="py-3 px-4 font-medium text-[var(--text-main)]">${r.row}</td>
            <td class="py-3 px-4 text-[var(--text-muted)]">${r.data['Admission Number'] || '-'}</td>
            <td class="py-3 px-4 font-bold text-[var(--text-main)]">${r.data['First Name'] || ''} ${r.data['Last Name'] || ''}</td>
            <td class="py-3 px-4 text-[var(--text-muted)]">${r.data['Class'] || '-'} ${r.data['Section'] || ''}</td>
            <td class="py-3 px-4">
                ${isError 
                    ? `<span class="bg-rose-100 text-rose-700 px-2 py-1 rounded text-xs font-bold" title="${r.data.Error}">Error</span> <span class="text-xs text-rose-600 ml-1 truncate max-w-xs inline-block align-bottom">${r.data.Error}</span>` 
                    : `<span class="bg-emerald-100 text-emerald-700 px-2 py-1 rounded text-xs font-bold">Valid</span>`
                }
            </td>
        `;
        tbody.appendChild(tr);
    });
}

function cancelImport() {
    document.getElementById('excel_file').value = '';
    document.getElementById('upload-zone').classList.remove('hidden');
    document.getElementById('preview-section').classList.add('hidden');
    document.getElementById('import-progress-ui').classList.add('hidden');
}

function startImport() {
    if(globalValidRecords.length === 0) {
        alert("No valid records to import.");
        return;
    }

    document.getElementById('preview-section').classList.add('hidden');
    document.getElementById('import-progress-ui').classList.remove('hidden');
    document.getElementById('progress-status-text').innerHTML = '<i class="fa-solid fa-circle-notch fa-spin text-primary-500"></i> Saving Students to Database...';
    document.getElementById('progress-bar').style.width = '50%';

    fetch('/schoolos/office-executive/controllers/BulkAdmissionController.php?action=execute_import', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            records: globalValidRecords,
            file_name: globalFileName
        })
    })
    .then(res => res.json())
    .then(data => {
        document.getElementById('progress-bar').style.width = '100%';
        if(data.status === 'success') {
            document.getElementById('progress-status-text').innerHTML = '<i class="fa-solid fa-check text-emerald-500"></i> Import Completed!';
            setTimeout(() => location.reload(), 1500);
        } else {
            alert(data.message);
            cancelImport();
        }
    })
    .catch(err => {
        alert("Failed to import");
        cancelImport();
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
