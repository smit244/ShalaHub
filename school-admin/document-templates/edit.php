<?php
$page = 'document-templates';
$pageTitle = 'Edit Document Template - Schoolos';
$topbarTitle = 'Edit Template';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';

$schoolId = $_SESSION['school_id'] ?? 0;
$templateId = $_GET['id'] ?? 0;

try {
    $pdo = new PDO('mysql:host=localhost;dbname=schoolos', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Fetch existing template
    $stmt = $pdo->prepare("SELECT * FROM document_templates WHERE id = ? AND school_id = ?");
    $stmt->execute([$templateId, $schoolId]);
    $template = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$template) {
        header("Location: index.php?error=Template not found");
        exit;
    }

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $templateName = trim($_POST['template_name'] ?? '');
    $templateType = trim($_POST['template_type'] ?? '');
    $content = trim($_POST['content'] ?? '[]'); // JSON
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    
    $bgImageName = $template['background_image']; // Keep old by default
    $errors = [];

    if (empty($templateName)) $errors[] = "Template Name is required.";
    if (empty($templateType)) $errors[] = "Template Type is required.";

    // Handle Image Upload (Optional on edit)
    if (isset($_FILES['bg_image']) && $_FILES['bg_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../uploads/school_' . $school_id . '/templates/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $fileTmpPath = $_FILES['bg_image']['tmp_name'];
        $fileName = $_FILES['bg_image']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png'];

        if (in_array($fileExtension, $allowedExtensions)) {
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $destPath = $uploadDir . $newFileName;

            if (move_uploaded_file($fileTmpPath, $destPath)) {
                // Delete old image if exists
                if ($bgImageName && file_exists($uploadDir . $bgImageName)) {
                    @unlink($uploadDir . $bgImageName);
                }
                $bgImageName = $newFileName;
            } else {
                $errors[] = "Error moving uploaded file.";
            }
        } else {
            $errors[] = "Invalid file format. Only JPG and PNG are allowed.";
        }
    }

    if (empty($errors)) {
        try {
            $updateStmt = $pdo->prepare("UPDATE document_templates SET template_name = ?, template_type = ?, background_image = ?, content = ?, is_active = ? WHERE id = ? AND school_id = ?");
            $updateStmt->execute([$templateName, $templateType, $bgImageName, $content, $isActive, $templateId, $schoolId]);

            header("Location: index.php?success=Template updated successfully");
            exit;
        } catch (PDOException $e) {
            $errors[] = "Database Error: " . $e->getMessage();
        }
    }
}

// Ensure content is valid JSON or empty array
$rawContent = $template['content'] ?: '[]';
$decodedContent = json_decode($rawContent, true);
if (!is_array($decodedContent)) {
    $decodedContent = [];
}
$elementsJson = json_encode($decodedContent, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$bgImageUrl = $template['background_image'] ? "/schoolos/uploads/school_' . $school_id . '/templates/" . $template['background_image'] : "";
?>

<style>
    /* Builder Canvas Styles */
    #canvas-container {
        position: relative;
        width: 100%;
        min-height: 600px;
        background-color: #f3f4f6;
        background-size: contain;
        background-repeat: no-repeat;
        background-position: center top;
        border: 2px dashed #cbd5e1;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .draggable-element {
        position: absolute;
        cursor: move;
        padding: 4px 8px;
        border: 1px dashed transparent;
        white-space: nowrap;
        user-select: none;
    }

    .draggable-element:hover {
        border-color: #94a3b8;
        background: rgba(255, 255, 255, 0.5);
    }

    .draggable-element.selected {
        border: 2px dashed #3b82f6;
        background: rgba(59, 130, 246, 0.1);
        z-index: 10;
    }
</style>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-6">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Edit Template</h1>
                <p class="text-sm text-gray-500 mt-1">Modify your background or move text elements.</p>
            </div>
            <a href="index.php" class="text-gray-500 hover:text-gray-700 bg-white px-4 py-2 rounded-lg border border-gray-300 shadow-sm font-medium transition-colors">
                <i class="fa-solid fa-arrow-left mr-2"></i> Back to List
            </a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-6" role="alert">
                <ul class="list-disc pl-5">
                    <?php foreach ($errors as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form id="template-form" action="edit.php?id=<?php echo $template['id']; ?>" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            
            <!-- Left Sidebar: Controls -->
            <div class="lg:col-span-1 space-y-6">
                
                <!-- Settings Panel -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
                    <h3 class="font-bold text-gray-900 mb-4 border-b pb-2">Document Settings</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Template Name *</label>
                            <input type="text" name="template_name" value="<?php echo htmlspecialchars($_POST['template_name'] ?? $template['template_name']); ?>" required class="w-full rounded-lg border-gray-300 focus:ring-blue-500 text-sm">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Document Type *</label>
                            <select name="template_type" required class="w-full rounded-lg border-gray-300 focus:ring-blue-500 text-sm">
                                <?php $currentType = $_POST['template_type'] ?? $template['template_type']; ?>
                                <option value="result" <?php echo ($currentType === 'result') ? 'selected' : ''; ?>>Result/Mark Sheet</option>
                                <option value="hall_ticket" <?php echo ($currentType === 'hall_ticket') ? 'selected' : ''; ?>>Hall Ticket / Admit Card</option>
                                <option value="fee_receipt" <?php echo ($currentType === 'fee_receipt') ? 'selected' : ''; ?>>Fee Receipt</option>
                                <option value="certificate" <?php echo ($currentType === 'certificate') ? 'selected' : ''; ?>>Certificate</option>
                                <option value="other" <?php echo ($currentType === 'other') ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Change Background</label>
                            <input type="file" id="bg_image" name="bg_image" accept="image/*" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                            <p class="text-[10px] text-gray-400 mt-1">Leave empty to keep current image.</p>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" id="is_active" name="is_active" value="1" <?php echo (isset($_POST['is_active']) || $template['is_active']) ? 'checked' : ''; ?> class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <label for="is_active" class="ml-2 block text-sm text-gray-900">Active Template</label>
                        </div>
                    </div>
                </div>

                <!-- Add Elements Panel -->
                <div class="bg-indigo-50 border border-indigo-100 rounded-xl p-5">
                    <h3 class="font-bold text-indigo-900 mb-4 border-b border-indigo-200 pb-2">Add Dynamic Tags</h3>
                    
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="add-element-btn text-[11px] font-mono bg-white border border-indigo-200 text-indigo-700 px-2 py-1 rounded hover:bg-indigo-100 transition-colors" data-tag="{{STUDENT_NAME}}">+ Student Name</button>
                        <button type="button" class="add-element-btn text-[11px] font-mono bg-white border border-indigo-200 text-indigo-700 px-2 py-1 rounded hover:bg-indigo-100 transition-colors" data-tag="{{ROLL_NO}}">+ Roll No</button>
                        <button type="button" class="add-element-btn text-[11px] font-mono bg-white border border-indigo-200 text-indigo-700 px-2 py-1 rounded hover:bg-indigo-100 transition-colors" data-tag="{{CLASS_NAME}}">+ Class</button>
                        <button type="button" class="add-element-btn text-[11px] font-mono bg-white border border-indigo-200 text-indigo-700 px-2 py-1 rounded hover:bg-indigo-100 transition-colors" data-tag="{{FATHER_NAME}}">+ Father Name</button>
                        <button type="button" class="add-element-btn text-[11px] font-mono bg-white border border-indigo-200 text-indigo-700 px-2 py-1 rounded hover:bg-indigo-100 transition-colors" data-tag="{{DOB}}">+ DOB</button>
                        <button type="button" class="add-element-btn text-[11px] font-mono bg-white border border-indigo-200 text-indigo-700 px-2 py-1 rounded hover:bg-indigo-100 transition-colors" data-tag="{{CURRENT_DATE}}">+ Date</button>
                        <button type="button" class="add-element-btn text-[11px] font-mono bg-white border border-indigo-200 text-indigo-700 px-2 py-1 rounded hover:bg-indigo-100 transition-colors" data-tag="{{VERIFY_QR}}">+ QR Code</button>
                        <button type="button" class="add-element-btn text-[11px] font-mono bg-white border border-indigo-200 text-indigo-700 px-2 py-1 rounded hover:bg-indigo-100 transition-colors" data-tag="{{STUDENT_PHOTO}}">+ Student Photo</button>
                        <button type="button" class="add-element-btn text-[11px] font-mono bg-white border border-indigo-200 text-indigo-700 px-2 py-1 rounded hover:bg-indigo-100 transition-colors" data-tag="Static Text">+ Custom Text</button>
                    </div>
                </div>

                <!-- Element Formatting Panel -->
                <div id="formatting-panel" class="bg-gray-800 text-white rounded-xl shadow-sm p-5 hidden">
                    <h3 class="font-bold mb-4 border-b border-gray-600 pb-2">Format Element</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-300 mb-1">Text Value</label>
                            <input type="text" id="prop-text" class="w-full rounded bg-gray-700 border-gray-600 text-sm text-white px-2 py-1 focus:ring-blue-500">
                        </div>
                        <div class="flex gap-4">
                            <div class="flex-1">
                                <label class="block text-xs font-medium text-gray-300 mb-1">Size (px)</label>
                                <input type="number" id="prop-size" class="w-full rounded bg-gray-700 border-gray-600 text-sm text-white px-2 py-1 focus:ring-blue-500">
                            </div>
                            <div class="flex-1">
                                <label class="block text-xs font-medium text-gray-300 mb-1">Color</label>
                                <input type="color" id="prop-color" class="w-full h-8 rounded bg-gray-700 border-gray-600 cursor-pointer">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-300 mb-1">Font Weight</label>
                            <select id="prop-weight" class="w-full rounded bg-gray-700 border-gray-600 text-sm text-white px-2 py-1 focus:ring-blue-500">
                                <option value="normal">Normal</option>
                                <option value="bold">Bold</option>
                            </select>
                        </div>
                        <button type="button" id="btn-delete-element" class="w-full mt-2 bg-red-600 hover:bg-red-700 text-white text-xs font-bold py-2 px-4 rounded transition-colors">
                            <i class="fa-solid fa-trash mr-1"></i> Delete Element
                        </button>
                    </div>
                </div>

                <div class="pt-4">
                    <input type="hidden" name="content" id="json_content">
                    <button type="submit" id="save-btn" class="w-full bg-green-600 text-white px-6 py-3 rounded-xl font-bold hover:bg-green-700 transition-colors shadow-sm flex items-center justify-center">
                        <i class="fa-solid fa-save mr-2"></i> Update Document Template
                    </button>
                </div>

            </div>

            <!-- Right Area: Canvas -->
            <div class="lg:col-span-3">
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-2">
                    <div id="canvas-container" style="<?php echo $bgImageUrl ? "background-image: url('$bgImageUrl');" : ''; ?>">
                        <?php if (!$bgImageUrl): ?>
                            <div class="absolute inset-0 flex items-center justify-center pointer-events-none" id="canvas-placeholder">
                                <p class="text-gray-400 font-medium"><i class="fa-solid fa-upload mb-2 text-2xl block text-center"></i>No background image set.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </form>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const canvas = document.getElementById('canvas-container');
    const bgInput = document.getElementById('bg_image');
    const placeholder = document.getElementById('canvas-placeholder');
    const formattingPanel = document.getElementById('formatting-panel');
    const form = document.getElementById('template-form');
    const jsonInput = document.getElementById('json_content');

    // Load existing elements
    const existingElements = <?php echo $elementsJson; ?>;
    
    let selectedElement = null;
    let isDragging = false;
    let startX, startY, initialLeft, initialTop;

    function renderExistingElements() {
        if(Array.isArray(existingElements)) {
            existingElements.forEach(item => {
                const el = document.createElement('div');
                el.className = 'draggable-element';
                el.innerText = item.text;
                el.style.left = item.left;
                el.style.top = item.top;
                el.style.fontSize = item.fontSize;
                el.style.color = item.color || '#000000';
                el.style.fontWeight = item.fontWeight || 'normal';
                
                canvas.appendChild(el);
                makeDraggable(el);
            });
        }
    }
    renderExistingElements();

    // Handle Background Image Preview
    bgInput.addEventListener('change', function(e) {
        if (e.target.files && e.target.files[0]) {
            const reader = new FileReader();
            reader.onload = function(event) {
                canvas.style.backgroundImage = `url(${event.target.result})`;
                if(placeholder) placeholder.style.display = 'none';
            }
            reader.readAsDataURL(e.target.files[0]);
        }
    });

    // Add new element
    document.querySelectorAll('.add-element-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const tag = this.getAttribute('data-tag');
            const el = document.createElement('div');
            el.className = 'draggable-element';
            el.innerText = tag;
            el.style.left = '50px';
            el.style.top = '50px';
            el.style.fontSize = '16px';
            el.style.color = '#000000';
            el.style.fontWeight = 'normal';
            
            canvas.appendChild(el);
            selectElement(el);
            makeDraggable(el);
        });
    });

    // Make element draggable
    function makeDraggable(el) {
        el.addEventListener('mousedown', function(e) {
            isDragging = true;
            selectedElement = el;
            startX = e.clientX;
            startY = e.clientY;
            initialLeft = parseInt(el.style.left || 0, 10);
            initialTop = parseInt(el.style.top || 0, 10);
            
            selectElement(el);
            e.stopPropagation(); // prevent canvas click
        });
    }

    document.addEventListener('mousemove', function(e) {
        if (!isDragging || !selectedElement) return;
        
        const dx = e.clientX - startX;
        const dy = e.clientY - startY;
        
        selectedElement.style.left = (initialLeft + dx) + 'px';
        selectedElement.style.top = (initialTop + dy) + 'px';
    });

    document.addEventListener('mouseup', function() {
        isDragging = false;
    });

    // Canvas click deselects
    canvas.addEventListener('click', function(e) {
        if (e.target === canvas) {
            selectElement(null);
        }
    });

    // Select and populate formatting panel
    function selectElement(el) {
        document.querySelectorAll('.draggable-element').forEach(n => n.classList.remove('selected'));
        selectedElement = el;
        
        if (el) {
            el.classList.add('selected');
            formattingPanel.classList.remove('hidden');
            
            document.getElementById('prop-text').value = el.innerText;
            document.getElementById('prop-size').value = parseInt(el.style.fontSize || 16);
            
            let color = el.style.color || '#000000';
            if (color.startsWith('rgb')) {
                const rgb = color.match(/\d+/g);
                color = "#" + ((1 << 24) + (parseInt(rgb[0]) << 16) + (parseInt(rgb[1]) << 8) + parseInt(rgb[2])).toString(16).slice(1);
            }
            document.getElementById('prop-color').value = color;
            document.getElementById('prop-weight').value = el.style.fontWeight || 'normal';
        } else {
            formattingPanel.classList.add('hidden');
        }
    }

    // Property changes
    document.getElementById('prop-text').addEventListener('input', function() {
        if(selectedElement) selectedElement.innerText = this.value;
    });
    document.getElementById('prop-size').addEventListener('input', function() {
        if(selectedElement) selectedElement.style.fontSize = this.value + 'px';
    });
    document.getElementById('prop-color').addEventListener('input', function() {
        if(selectedElement) selectedElement.style.color = this.value;
    });
    document.getElementById('prop-weight').addEventListener('change', function() {
        if(selectedElement) selectedElement.style.fontWeight = this.value;
    });

    // Delete
    document.getElementById('btn-delete-element').addEventListener('click', function() {
        if (selectedElement) {
            selectedElement.remove();
            selectElement(null);
        }
    });

    // On Submit, build JSON payload
    form.addEventListener('submit', function(e) {
        const elements = [];
        document.querySelectorAll('.draggable-element').forEach(el => {
            elements.push({
                text: el.innerText,
                left: el.style.left,
                top: el.style.top,
                fontSize: el.style.fontSize,
                color: el.style.color,
                fontWeight: el.style.fontWeight
            });
        });
        
        jsonInput.value = JSON.stringify(elements);
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
