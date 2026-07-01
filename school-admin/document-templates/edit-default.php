<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
require_once __DIR__ . '/../../Super admin/config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$db = new Database();
$conn = $db->getConnection();

$selected_id = $_GET['id'] ?? 'leaving_cert';

// Handle Create New Custom Document
if (isset($_GET['action']) && $_GET['action'] == 'create_new' && !empty($_GET['name'])) {
    $newName = trim($_GET['name']);
    $newId = 'custom_' . time();
    $stmt = $conn->prepare("INSERT INTO school_template_settings (school_id, template_id, template_name, html_content, css_content) VALUES (?, ?, ?, '', '')");
    $stmt->execute([$school_id, $newId, $newName]);
    header("Location: ?id=" . $newId);
    exit;
}

// Handle AJAX Save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ob_start(); // Buffer any accidental PHP warnings/notices
    
    // Support both JSON payload and form-urlencoded
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) $input = $_POST;
    
    // If it's the save request
    if (isset($_GET['id']) || (isset($input['action']) && $input['action'] === 'save_template')) {
        
        $html = $input['html'] ?? '';
        $css = $input['css'] ?? '';
        
        $response = [];
        
        if (empty($html) && empty($css)) {
            $response = ['success' => false, 'error' => 'Payload empty or too large. Please delete large images from canvas and upload via the asset manager.'];
        } else {
            try {
                $stmt = $conn->prepare("SELECT id FROM school_template_settings WHERE school_id = ? AND template_id = ? LIMIT 1");
                $stmt->execute([$school_id, $selected_id]);
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($existing) {
                    $stmt = $conn->prepare("UPDATE school_template_settings SET html_content = ?, css_content = ? WHERE id = ?");
                    $stmt->execute([$html, $css, $existing['id']]);
                } else {
                    $stmt = $conn->prepare("INSERT INTO school_template_settings (school_id, template_id, html_content, css_content) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$school_id, $selected_id, $html, $css]);
                }
                $response = ['success' => true];
            } catch (PDOException $e) {
                $response = ['success' => false, 'error' => 'Database error: ' . $e->getMessage()];
            }
        }
        
        ob_clean(); // Remove any HTML or warnings generated so far
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }
    ob_end_flush(); // Not a save request, let normal output continue
}

$page = 'document_templates';
$pageTitle = 'Drag & Drop Builder - Schoolos';
$topbarTitle = 'Template Builder';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

// Templates definition
$allowed_templates = [
    'leaving_cert' => [
        'name' => 'Leaving Certificate',
        'type' => 'student',
        'shortcodes' => ['[school_name]', '[school_address]', '[student_name]', '[admission_no]', '[dob]', '[class]', '[roll_no]', '[conduct]', '[date]', '[qr_code]', '[student_photo]']
    ],
    'fee_receipt' => [
        'name' => 'Fee Receipt',
        'type' => 'receipt',
        'shortcodes' => ['[school_name]', '[school_address]', '[school_phone]', '[school_email]', '[school_code]', '[receipt_no]', '[student_name]', '[class]', '[roll_no]', '[amount]', '[total_amount]', '[amount_words]', '[exam_fee]', '[transport_fee]', '[payment_date]', '[payment_method]', '[qr_code]']
    ],
    'report_card' => [
        'name' => 'Report Card',
        'type' => 'exam',
        'shortcodes' => ['[school_name]', '[school_address]', '[school_phone]', '[school_email]', '[school_logo]', '[student_name]', '[class]', '[roll_no]', '[exam_name]', '[marks_table]', '[total_max]', '[total_obtained]', '[percentage]', '[result]', '[date]', '[qr_code]', '[student_photo]']
    ],
    'bonafide_cert' => [
        'name' => 'Bonafide Certificate',
        'type' => 'student',
        'shortcodes' => ['[school_name]', '[school_address]', '[student_name]', '[father_name]', '[admission_no]', '[dob]', '[class]', '[roll_no]', '[date]', '[qr_code]', '[student_photo]']
    ],
    'character_cert' => [
        'name' => 'Character Certificate',
        'type' => 'student',
        'shortcodes' => ['[school_name]', '[school_address]', '[student_name]', '[father_name]', '[admission_no]', '[dob]', '[class]', '[roll_no]', '[date]', '[qr_code]', '[student_photo]']
    ],
    'conduct_cert' => [
        'name' => 'Conduct Certificate',
        'type' => 'student',
        'shortcodes' => ['[school_name]', '[school_address]', '[student_name]', '[father_name]', '[admission_no]', '[dob]', '[class]', '[roll_no]', '[date]', '[qr_code]', '[student_photo]']
    ],
    'study_cert' => [
        'name' => 'Study Certificate',
        'type' => 'student',
        'shortcodes' => ['[school_name]', '[school_address]', '[student_name]', '[father_name]', '[admission_no]', '[dob]', '[class]', '[roll_no]', '[date]', '[qr_code]', '[student_photo]']
    ],
    'scholarship_cert' => [
        'name' => 'Scholarship Certificate',
        'type' => 'student',
        'shortcodes' => ['[school_name]', '[school_address]', '[student_name]', '[father_name]', '[admission_no]', '[dob]', '[class]', '[roll_no]', '[date]', '[qr_code]', '[student_photo]']
    ],
    'participation_cert' => [
        'name' => 'Participation Certificate',
        'type' => 'student',
        'shortcodes' => ['[school_name]', '[school_address]', '[student_name]', '[father_name]', '[admission_no]', '[dob]', '[class]', '[roll_no]', '[event_name]', '[date]', '[qr_code]', '[student_photo]']
    ],
    'excellence_cert' => [
        'name' => 'Excellence Certificate',
        'type' => 'student',
        'shortcodes' => ['[school_name]', '[school_address]', '[student_name]', '[father_name]', '[admission_no]', '[dob]', '[class]', '[roll_no]', '[achievement]', '[date]', '[qr_code]', '[student_photo]']
    ],
    'attendance_cert' => [
        'name' => 'Attendance Certificate',
        'type' => 'student',
        'shortcodes' => ['[school_name]', '[school_address]', '[student_name]', '[father_name]', '[admission_no]', '[dob]', '[class]', '[roll_no]', '[attendance_percentage]', '[date]', '[qr_code]', '[student_photo]']
    ],
    'id_card' => [
        'name' => 'ID Card',
        'type' => 'student',
        'shortcodes' => ['[school_name]', '[school_address]', '[school_phone]', '[student_name]', '[father_name]', '[admission_no]', '[dob]', '[class]', '[section]', '[roll_no]', '[blood_group]', '[phone]', '[address]', '[qr_code]', '[student_photo]']
    ],
    'payslip' => [
        'name' => 'Payslip',
        'type' => 'staff',
        'shortcodes' => ['[school_name]', '[school_address]', '[employee_name]', '[employee_id]', '[role]', '[month]', '[year]', '[basic_salary]', '[deductions]', '[net_salary]', '[date]', '[qr_code]']
    ]
];

// Fetch custom templates from DB and merge into $allowed_templates
try {
    $stmtCustom = $conn->prepare("SELECT template_id, template_name FROM school_template_settings WHERE school_id = ? AND template_id LIKE 'custom_%'");
    $stmtCustom->execute([$school_id]);
    $customTemplatesDB = $stmtCustom->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($customTemplatesDB as $ct) {
        $allowed_templates[$ct['template_id']] = [
            'name' => $ct['template_name'] ?: 'Custom Document',
            'type' => 'custom',
            'shortcodes' => ['[school_name]', '[school_address]', '[school_phone]', '[school_email]', '[student_name]', '[father_name]', '[class]', '[roll_no]', '[admission_no]', '[date]', '[qr_code]', '[student_photo]']
        ];
    }
} catch (PDOException $e) {}


if (!array_key_exists($selected_id, $allowed_templates)) {
    $selected_id = 'leaving_cert';
}
$template_info = $allowed_templates[$selected_id];

// Fetch existing content
$existing_html = '';
$existing_css = '';
try {
    $stmt = $conn->prepare("SELECT html_content, css_content FROM school_template_settings WHERE school_id = ? AND template_id = ?");
    $stmt->execute([$school_id, $selected_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $existing_html = $row['html_content'] ?? '';
        $existing_css = $row['css_content'] ?? '';
    }
} catch (PDOException $e) {}

// If no existing HTML, provide a basic starter template
if (empty($existing_html)) {
    $existing_html = '<div style="padding: 40px; border: 4px solid #b91c1c; max-width: 800px; margin: 0 auto; background: white;">
        <h1 style="text-align: center; color: #b91c1c;">[school_name]</h1>
        <h2 style="text-align: center; color: #374151; text-transform: uppercase;">' . htmlspecialchars($template_info['name']) . '</h2>
        <hr style="border: 1px solid #b91c1c; margin-bottom: 20px;">
        <div style="font-size: 16px; line-height: 1.6; color: #1f2937;">
            <p>Start designing your layout here. Drag and drop blocks from the right panel.</p>
            <p><strong>Student Name:</strong> [student_name]</p>
        </div>
    </div>';
}
?>

<!-- Include GrapesJS -->
<link rel="stylesheet" href="https://unpkg.com/grapesjs/dist/css/grapes.min.css">
<script src="https://unpkg.com/grapesjs"></script>
<script src="https://unpkg.com/grapesjs-preset-webpage"></script>
<script src="https://unpkg.com/grapesjs-blocks-basic"></script>

<!-- Include CodeMirror for colorful editable code -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/codemirror.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/theme/dracula.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/codemirror.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/xml/xml.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.13/mode/css/css.min.js"></script>

<style>
    /* Full height editor */
    #gjs { height: calc(100vh - 150px) !important; border: 1px solid #ddd; }
    .gjs-cv-canvas { background-color: #f3f4f6; }
    .shortcode-badge { display: inline-block; background: #eef2ff; color: #4f46e5; padding: 4px 8px; border-radius: 4px; font-family: monospace; font-size: 12px; margin-bottom: 6px; cursor: pointer; user-select: all; border: 1px solid #c7d2fe; width: 100%; transition: background 0.2s; }
    .shortcode-badge:hover { background: #e0e7ff; }
    
    /* CodeMirror adjustments */
    .CodeMirror { height: 100% !important; border-radius: 4px; font-size: 14px; }
</style>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-4">
    <div class="mx-auto" style="max-width: 1800px;">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Template Builder: <?php echo htmlspecialchars($template_info['name']); ?></h1>
                <p class="text-sm text-gray-500">Build layout using drag & drop. Use shortcodes to inject dynamic data.</p>
            </div>
            <div class="flex space-x-3 items-center">
                <label class="text-sm font-semibold text-gray-700">Select Template:</label>
                <select id="templateSelector" onchange="handleTemplateSelect(this.value)" class="text-sm border-gray-300 rounded shadow-sm focus:ring-indigo-500 w-48">
                    <option value="new" class="font-bold text-indigo-600">-- Create New --</option>
                    <optgroup label="Your Templates">
                    <?php foreach ($allowed_templates as $id => $info): ?>
                        <option value="<?php echo $id; ?>" <?php echo $id === $selected_id ? 'selected' : ''; ?>><?php echo htmlspecialchars($info['name']); ?></option>
                    <?php endforeach; ?>
                    </optgroup>
                </select>
                <button id="save-template-btn" class="bg-indigo-600 text-white px-5 py-2.5 rounded-lg text-sm font-bold hover:bg-indigo-700 shadow-md flex items-center transition-colors">
                    <i class="fa-solid fa-save mr-2"></i> Save Layout
                </button>
            </div>
        </div>
        
        <div class="flex gap-4">
            <!-- Left Side: Available Shortcodes -->
            <div class="w-64 flex-shrink-0 bg-white rounded-lg shadow-sm border border-gray-200 p-5" style="height: calc(100vh - 150px); overflow-y: auto;">
                <h3 class="text-sm font-bold text-gray-800 border-b pb-2 mb-4"><i class="fa-solid fa-code text-indigo-500 mr-2"></i> Variables</h3>
                <p class="text-[11px] text-gray-500 mb-4 leading-relaxed">Click a shortcode to copy it, then double-click a text block in the editor to paste.</p>
                
                <div class="space-y-1 mb-6">
                    <?php foreach ($template_info['shortcodes'] as $sc): ?>
                        <div class="shortcode-badge" onclick="navigator.clipboard.writeText('<?php echo $sc; ?>'); alert('Copied: <?php echo $sc; ?>');"><?php echo htmlspecialchars($sc); ?></div>
                    <?php endforeach; ?>
                </div>
                
                <div class="bg-yellow-50 border border-yellow-200 rounded p-3 text-xs text-yellow-800">
                    <i class="fa-solid fa-lightbulb text-yellow-500 mb-1"></i>
                    <p>When you print the document, shortcodes are replaced with real student data.</p>
                </div>
            </div>
            
            <!-- Right Side: GrapesJS Editor -->
            <div class="flex-1 bg-white border border-gray-200 rounded-lg overflow-hidden shadow-sm">
                <div id="gjs"></div>
            </div>
        </div>
    </div>
</main>

<script>
    const editor = grapesjs.init({
        container: '#gjs',
        height: '100%',
        width: 'auto',
        storageManager: false, 
        assetManager: {
            upload: 'upload_image.php',
            uploadName: 'files',
            autoAdd: true
        },
        plugins: [
            window['grapesjs-preset-webpage'] || 'gjs-preset-webpage',
            window['gjs-blocks-basic'] || 'gjs-blocks-basic'
        ],
        pluginsOpts: {
            [window['grapesjs-preset-webpage'] ? 'grapesjs-preset-webpage' : 'gjs-preset-webpage']: {},
            [window['gjs-blocks-basic'] ? 'gjs-blocks-basic' : 'gjs-blocks-basic']: { flexGrid: true }
        },
        canvas: {
            styles: ['https://cdn.tailwindcss.com']
        }
    });

    const htmlData = <?php echo json_encode($existing_html); ?>;
    const cssData = <?php echo json_encode($existing_css); ?>;
    
    if (htmlData) {
        editor.setComponents(htmlData);
    }
    if (cssData) {
        editor.setStyle(cssData);
    }

    // Override the default export-template command to make the code editable
    const modal = editor.Modal;
    const cmdm = editor.Commands;
    
    cmdm.add('export-template', {
        run: function(editor, sender) {
            if (sender && typeof sender.set === 'function') {
                sender.set('active', 0);
            }
            const html = editor.getHtml();
            const css = editor.getCss();
            
            const container = document.createElement('div');
            container.innerHTML = `
                <div style="display:flex; flex-direction:column; gap:15px; padding: 10px 0;">
                    <div style="display:flex; gap:15px; height: 50vh;">
                        <div style="flex:1; display:flex; flex-direction:column;">
                            <label style="font-weight:bold; margin-bottom:5px;">HTML</label>
                            <div style="flex:1; border:1px solid #444; border-radius:4px; overflow:hidden;">
                                <textarea id="gjs-edit-html">${html}</textarea>
                            </div>
                        </div>
                        <div style="flex:1; display:flex; flex-direction:column;">
                            <label style="font-weight:bold; margin-bottom:5px;">CSS</label>
                            <div style="flex:1; border:1px solid #444; border-radius:4px; overflow:hidden;">
                                <textarea id="gjs-edit-css">${css}</textarea>
                            </div>
                        </div>
                    </div>
                    <button id="gjs-apply-code" style="background:#4f46e5; color:white; border:none; padding:10px 20px; font-weight:bold; border-radius:5px; cursor:pointer; align-self:flex-end;">Apply Changes</button>
                </div>
            `;
            
            modal.setTitle('Edit Code');
            modal.setContent(container);
            modal.open();
            
            // Initialize CodeMirror on the textareas after they are added to the DOM
            setTimeout(() => {
                const htmlCm = CodeMirror.fromTextArea(container.querySelector('#gjs-edit-html'), {
                    mode: 'xml',
                    theme: 'dracula',
                    lineNumbers: true,
                    lineWrapping: true
                });
                
                const cssCm = CodeMirror.fromTextArea(container.querySelector('#gjs-edit-css'), {
                    mode: 'css',
                    theme: 'dracula',
                    lineNumbers: true,
                    lineWrapping: true
                });
                
                // Force refresh to ensure CodeMirror renders correctly in the modal
                setTimeout(() => {
                    htmlCm.refresh();
                    cssCm.refresh();
                }, 50);

                container.querySelector('#gjs-apply-code').addEventListener('click', function() {
                    const newHtml = htmlCm.getValue();
                    const newCss = cssCm.getValue();
                    
                    editor.setComponents(newHtml);
                    editor.setStyle(newCss);
                    modal.close();
                });
            }, 10);
        }
    });

    // Handle Save Button
    document.getElementById('save-template-btn').addEventListener('click', function() {
        const btn = this;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i> Saving...';
        btn.disabled = true;
        
        const html = editor.getHtml();
        const css = editor.getCss();
        
        fetch('?id=<?php echo $selected_id; ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'save_template',
                csrf_token: '<?php echo generate_csrf_token(); ?>',
                html: html,
                css: css
            })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network error: ' + response.status);
            }
            return response.text();
        })
        .then(text => {
            try {
                const data = JSON.parse(text);
                if (data.success) {
                    btn.innerHTML = '<i class="fa-solid fa-check mr-2"></i> Saved!';
                    btn.classList.replace('bg-indigo-600', 'bg-green-600');
                    btn.classList.replace('hover:bg-indigo-700', 'hover:bg-green-700');
                    
                    setTimeout(() => {
                        btn.innerHTML = '<i class="fa-solid fa-save mr-2"></i> Save Layout';
                        btn.classList.replace('bg-green-600', 'bg-indigo-600');
                        btn.classList.replace('hover:bg-green-700', 'hover:bg-indigo-700');
                        btn.disabled = false;
                    }, 2000);
                } else {
                    alert('Error saving template: ' + data.error);
                    btn.innerHTML = '<i class="fa-solid fa-save mr-2"></i> Save Layout';
                    btn.disabled = false;
                }
            } catch (e) {
                console.error("Invalid JSON response:", text);
                alert("Server returned invalid data. Check console for details.");
                btn.innerHTML = '<i class="fa-solid fa-save mr-2"></i> Save Layout';
                btn.disabled = false;
            }
        })
        .catch(error => {
            alert('Request failed: ' + error.message);
            console.error(error);
            btn.innerHTML = '<i class="fa-solid fa-save mr-2"></i> Save Layout';
            btn.disabled = false;
        });
    });

    // Handle Dropdown Change
    function handleTemplateSelect(val) {
        if (val === 'new') {
            const name = prompt("Enter a name for your new Custom Document:");
            if (name && name.trim() !== "") {
                window.location.href = '?action=create_new&name=' + encodeURIComponent(name.trim());
            } else {
                // Revert selection
                document.getElementById('templateSelector').value = '<?php echo $selected_id; ?>';
            }
        } else {
            window.location.href = '?id=' + val;
        }
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
