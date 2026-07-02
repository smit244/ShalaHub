<!-- Module: Question Bank - Index View -->
<main class="flex-1 overflow-y-auto p-4 md:p-8 bg-slate-50 dark:bg-slate-900 transition-colors">
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 gap-4">
            <div>
                <h2 class="text-2xl font-bold text-slate-800 dark:text-white">Question Bank</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Manage all your questions across classes and subjects.</p>
            </div>
            <div class="flex gap-3">
                <a href="create.php" class="btn btn-primary px-6 rounded-xl shadow-lg shadow-primary-500/30">
                    <i class="fa-solid fa-plus mr-2"></i> Add Question
                </a>
            </div>
        </div>

        <div class="glass-card rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-sm overflow-hidden">
            <!-- Filters -->
            <div class="p-6 border-b border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/50">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <select id="filter_class" class="form-input rounded-xl text-sm" onchange="loadTableData()">
                        <option value="">All Classes</option>
                        <?php foreach($classes as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['class_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="filter_type" class="form-input rounded-xl text-sm" onchange="loadTableData()">
                        <option value="">All Types</option>
                        <option value="MCQ">MCQ</option>
                        <option value="TrueFalse">True/False</option>
                        <option value="Short">Short Answer</option>
                        <option value="Long">Long Answer</option>
                    </select>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-xs uppercase tracking-wider border-b border-slate-200 dark:border-slate-700">
                            <th class="p-4 font-semibold">Content</th>
                            <th class="p-4 font-semibold">Class & Subject</th>
                            <th class="p-4 font-semibold">Type</th>
                            <th class="p-4 font-semibold">Difficulty</th>
                            <th class="p-4 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="questions_table_body" class="divide-y divide-slate-100 dark:divide-slate-700/50">
                        <!-- Loaded via AJAX -->
                    </tbody>
                </table>
            </div>
            
            <div class="p-4 border-t border-slate-200 dark:border-slate-700 flex justify-between items-center text-sm text-slate-500">
                <span id="pagination_info">Loading...</span>
            </div>
        </div>
    </div>
</main>

<script>
async function loadTableData() {
    const classId = document.getElementById('filter_class').value;
    const type = document.getElementById('filter_type').value;
    const tbody = document.getElementById('questions_table_body');
    
    tbody.innerHTML = '<tr><td colspan="5" class="p-8 text-center text-slate-500"><i class="fa-solid fa-circle-notch fa-spin mr-2"></i> Loading questions...</td></tr>';
    
    try {
        const res = await fetch(`/schoolos/modules/question_bank/api/ajax_questions.php?action=list&class_id=${classId}&question_type=${type}`);
        const result = await res.json();
        
        if (result.status && result.data.data.length > 0) {
            tbody.innerHTML = '';
            result.data.data.forEach(q => {
                const plainText = q.content.replace(/<[^>]*>?/gm, '').substring(0, 80) + '...';
                
                tbody.innerHTML += `
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors">
                        <td class="p-4 text-sm text-slate-800 dark:text-slate-200 font-medium w-1/3">
                            <div class="line-clamp-2">${plainText}</div>
                        </td>
                        <td class="p-4 text-sm text-slate-600 dark:text-slate-400">
                            ${q.class_name || 'N/A'}<br>
                            <span class="text-xs text-slate-400">${q.subject_name || 'N/A'}</span>
                        </td>
                        <td class="p-4">
                            <span class="badge bg-primary-100 text-primary-700 dark:bg-primary-900/30 dark:text-primary-400">${q.question_type}</span>
                        </td>
                        <td class="p-4">
                            <span class="badge ${q.difficulty_level === 'Hard' ? 'bg-rose-100 text-rose-700' : (q.difficulty_level === 'Medium' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700')}">${q.difficulty_level}</span>
                        </td>
                        <td class="p-4 text-right">
                            <button class="btn btn-light btn-sm mr-2" title="View"><i class="fa-solid fa-eye"></i></button>
                            <button class="btn btn-light btn-sm text-primary-600" title="Edit"><i class="fa-solid fa-pen"></i></button>
                        </td>
                    </tr>
                `;
            });
            document.getElementById('pagination_info').innerText = `Showing ${result.data.data.length} of ${result.data.total} questions`;
        } else {
            tbody.innerHTML = '<tr><td colspan="5" class="p-8 text-center text-slate-500">No questions found.</td></tr>';
            document.getElementById('pagination_info').innerText = '0 questions';
        }
    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="5" class="p-8 text-center text-rose-500">Failed to load data.</td></tr>';
    }
}

document.addEventListener('DOMContentLoaded', loadTableData);
</script>
