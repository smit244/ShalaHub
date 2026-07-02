<!-- Module: Question Bank - Create Question View -->
<main class="flex-1 overflow-y-auto p-4 md:p-8 bg-slate-50 dark:bg-slate-900 transition-colors">
    <div class="max-w-7xl mx-auto">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h2 class="text-2xl font-bold text-slate-800 dark:text-white">Add New Question</h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Create a professional question with math, images, and MCQ support.</p>
            </div>
            <a href="index.php" class="btn btn-light">
                <i class="fa-solid fa-arrow-left mr-2"></i> Back to Bank
            </a>
        </div>

        <div class="glass-card rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-sm overflow-hidden">
            <div class="p-6 md:p-8">
                <form id="questionForm" onsubmit="submitQuestion(event)">
                    
                    <!-- Meta Data Section -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Class</label>
                            <select name="class_id" id="class_id" class="form-input w-full rounded-xl" required onchange="loadSubjects(this.value)">
                                <option value="">Select Class</option>
                                <?php foreach($classes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['class_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Subject</label>
                            <select name="subject_id" id="subject_id" class="form-input w-full rounded-xl" required disabled>
                                <option value="">Select Subject</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Question Type</label>
                            <select name="question_type" id="question_type" class="form-input w-full rounded-xl" required onchange="toggleQuestionType(this.value)">
                                <option value="MCQ">Multiple Choice (MCQ)</option>
                                <option value="TrueFalse">True / False</option>
                                <option value="Short">Short Answer</option>
                                <option value="Long">Long Answer / Essay</option>
                                <option value="CaseStudy">Case Study</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Difficulty</label>
                            <select name="difficulty_level" id="difficulty_level" class="form-input w-full rounded-xl" required>
                                <option value="Easy">Easy</option>
                                <option value="Medium" selected>Medium</option>
                                <option value="Hard">Hard</option>
                            </select>
                        </div>
                    </div>

                    <!-- Additional Metadata -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Bloom's Level</label>
                            <select name="bloom_level" id="bloom_level" class="form-input w-full rounded-xl" required>
                                <option value="Remember">Remember</option>
                                <option value="Understand">Understand</option>
                                <option value="Apply">Apply</option>
                                <option value="Analyze">Analyze</option>
                                <option value="Evaluate">Evaluate</option>
                                <option value="Create">Create</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Marks</label>
                            <input type="number" step="0.5" min="0.5" name="marks" id="marks" class="form-input w-full rounded-xl" value="1.0" required>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Time (Mins)</label>
                            <input type="number" min="1" name="expected_time_mins" id="expected_time_mins" class="form-input w-full rounded-xl" value="1" required>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Visibility</label>
                            <select name="visibility" id="visibility" class="form-input w-full rounded-xl" required>
                                <option value="Private">Private (Only Me)</option>
                                <option value="SchoolPublic">School Public (All Teachers)</option>
                            </select>
                        </div>
                    </div>

                    <hr class="border-slate-200 dark:border-slate-700 my-8">

                    <!-- Question Content Editor -->
                    <div class="mb-8">
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Question Content</label>
                        <textarea id="question_content" name="content"></textarea>
                    </div>

                    <!-- Dynamic Options Section for MCQ -->
                    <div id="mcq_options_section" class="mb-8 p-6 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-200 dark:border-slate-700">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-bold text-slate-800 dark:text-white">MCQ Options</h3>
                            <button type="button" class="btn btn-light btn-sm" onclick="addOption()">
                                <i class="fa-solid fa-plus mr-2"></i> Add Option
                            </button>
                        </div>
                        <div id="options_container" class="space-y-4">
                            <!-- Options injected via JS -->
                        </div>
                    </div>

                    <!-- Explanation -->
                    <div class="mb-8">
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Answer Explanation / Rubrics</label>
                        <textarea id="question_explanation" name="explanation"></textarea>
                    </div>

                    <div class="flex justify-end gap-4 mt-8">
                        <button type="button" class="btn btn-light px-6 py-2.5 rounded-xl" onclick="window.history.back()">Cancel</button>
                        <button type="submit" class="btn btn-primary px-8 py-2.5 rounded-xl shadow-lg shadow-primary-500/30">
                            <i class="fa-solid fa-save mr-2"></i> Save Question
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<!-- TinyMCE Integration -->
<script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
    let optionCount = 0;

    function initEditors() {
        tinymce.init({
            selector: 'textarea#question_content, textarea#question_explanation',
            height: 300,
            plugins: 'advlist autolink lists link image charmap preview anchor pagebreak searchreplace wordcount visualblocks visualchars code fullscreen insertdatetime media nonbreaking save table directionality emoticons template',
            toolbar: 'undo redo | blocks | bold italic strikethrough | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media | table | removeformat',
            skin: document.documentElement.classList.contains('dark') ? 'oxide-dark' : 'oxide',
            content_css: document.documentElement.classList.contains('dark') ? 'dark' : 'default',
            branding: false,
            promotion: false
        });
    }

    function initOptionEditor(id) {
        tinymce.init({
            selector: '#' + id,
            height: 150,
            menubar: false,
            plugins: 'lists link image charmap code',
            toolbar: 'bold italic | bullist numlist | link image | removeformat',
            skin: document.documentElement.classList.contains('dark') ? 'oxide-dark' : 'oxide',
            content_css: document.documentElement.classList.contains('dark') ? 'dark' : 'default',
            branding: false,
            promotion: false
        });
    }

    function addOption(isCorrect = false) {
        optionCount++;
        const id = 'option_' + optionCount;
        const html = `
            <div class="flex gap-4 items-start option-row bg-white dark:bg-slate-800 p-4 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700" id="row_${id}">
                <div class="pt-2">
                    <input type="radio" name="correct_option" value="${id}" class="w-5 h-5 text-primary-600 focus:ring-primary-500 border-gray-300 cursor-pointer" ${isCorrect ? 'checked' : ''}>
                </div>
                <div class="flex-1">
                    <textarea id="${id}" class="mcq-option-textarea"></textarea>
                </div>
                <button type="button" class="text-rose-500 hover:bg-rose-50 p-2 rounded-lg transition-colors" onclick="removeOption('${id}')">
                    <i class="fa-solid fa-trash"></i>
                </button>
            </div>
        `;
        document.getElementById('options_container').insertAdjacentHTML('beforeend', html);
        initOptionEditor(id);
    }

    function removeOption(id) {
        tinymce.get(id).remove();
        document.getElementById('row_' + id).remove();
    }

    function toggleQuestionType(type) {
        const mcqSection = document.getElementById('mcq_options_section');
        if (type === 'MCQ') {
            mcqSection.style.display = 'block';
            if (optionCount === 0) {
                addOption(true);
                addOption(false);
                addOption(false);
                addOption(false);
            }
        } else if (type === 'TrueFalse') {
            mcqSection.style.display = 'block';
            document.getElementById('options_container').innerHTML = '';
            optionCount = 0;
            addOption(true); // True
            addOption(false); // False
            // We should ideally set text for True/False, but for now we let the teacher type it or we pre-fill.
            setTimeout(() => {
                tinymce.get('option_1').setContent('True');
                tinymce.get('option_2').setContent('False');
            }, 500);
        } else {
            mcqSection.style.display = 'none';
        }
    }

    async function loadSubjects(class_id) {
        const subjectSelect = document.getElementById('subject_id');
        subjectSelect.innerHTML = '<option value="">Loading...</option>';
        subjectSelect.disabled = true;

        if (!class_id) {
            subjectSelect.innerHTML = '<option value="">Select Subject</option>';
            return;
        }

        try {
            // Using existing subjects table endpoint if available, or create one in the QB API
            const res = await fetch(`/schoolos/modules/question_bank/api/ajax_questions.php?action=get_subjects&class_id=${class_id}`);
            const data = await res.json();
            
            subjectSelect.innerHTML = '<option value="">Select Subject</option>';
            data.forEach(sub => {
                subjectSelect.innerHTML += `<option value="${sub.id}">${sub.subject_name}</option>`;
            });
            subjectSelect.disabled = false;
        } catch(e) {
            subjectSelect.innerHTML = '<option value="">Error Loading Subjects</option>';
        }
    }

    async function submitQuestion(e) {
        e.preventDefault();
        
        const type = document.getElementById('question_type').value;
        const content = tinymce.get('question_content').getContent();
        const explanation = tinymce.get('question_explanation').getContent();
        
        if (!content.trim()) {
            Swal.fire('Error', 'Question content cannot be empty.', 'error');
            return;
        }

        let options = [];
        if (type === 'MCQ' || type === 'TrueFalse') {
            const correctOpt = document.querySelector('input[name="correct_option"]:checked');
            if (!correctOpt) {
                Swal.fire('Error', 'Please select a correct option.', 'error');
                return;
            }
            
            const rows = document.querySelectorAll('.option-row');
            rows.forEach(row => {
                const textareaId = row.querySelector('textarea').id;
                const optText = tinymce.get(textareaId).getContent();
                const isCorrect = correctOpt.value === textareaId;
                options.push({ option_text: optText, is_correct: isCorrect ? 1 : 0 });
            });
        }

        const formData = {
            action: 'create_question',
            class_id: document.getElementById('class_id').value,
            subject_id: document.getElementById('subject_id').value,
            question_type: type,
            difficulty_level: document.getElementById('difficulty_level').value,
            bloom_level: document.getElementById('bloom_level').value,
            marks: document.getElementById('marks').value,
            expected_time_mins: document.getElementById('expected_time_mins').value,
            visibility: document.getElementById('visibility').value,
            content: content,
            explanation: explanation,
            options: options
        };

        try {
            const res = await fetch(`/schoolos/modules/question_bank/api/ajax_questions.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(formData)
            });
            
            const result = await res.json();
            if (result.status) {
                Swal.fire('Success', 'Question saved successfully!', 'success').then(() => {
                    window.location.href = 'index.php';
                });
            } else {
                Swal.fire('Error', result.message || 'Failed to save question.', 'error');
            }
        } catch (error) {
            Swal.fire('Error', 'An unexpected error occurred.', 'error');
        }
    }

    // Initialize
    document.addEventListener('DOMContentLoaded', () => {
        initEditors();
        toggleQuestionType('MCQ');
    });
</script>
