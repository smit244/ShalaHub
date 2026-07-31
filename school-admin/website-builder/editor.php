<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/schoolos/includes/security.php';
if (!isset($_SESSION['school_id'])) {
    header("Location: ../login.php");
    exit;
}

$school_id = $_SESSION['school_id'];
$page_id = $_GET['id'] ?? 0;
// $conn is already initialized via security.php / saas_middleware.php

// Validate page belongs to school
$stmt = $conn->prepare("SELECT p.* FROM website_pages p JOIN school_websites w ON p.website_id = w.id WHERE p.id = :id AND w.school_id = :school_id");
$stmt->execute([':id' => $page_id, ':school_id' => $school_id]);
$pageDetails = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pageDetails) {
    die("Page not found or unauthorized access.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Builder - <?php echo htmlspecialchars($pageDetails['title']); ?></title>
    
    <!-- GrapesJS Core -->
    <link href="https://unpkg.com/grapesjs/dist/css/grapes.min.css" rel="stylesheet"/>
    <script src="https://unpkg.com/grapesjs"></script>
    
    <!-- Basic Blocks Plugin -->
    <script src="https://unpkg.com/grapesjs-blocks-basic"></script>
    
    <!-- Custom Code Plugin -->
    <script src="https://unpkg.com/grapesjs-custom-code"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body, html {
            height: 100%;
            margin: 0;
            background-color: #0f172a; /* Slate 900 */
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }
        
        /* GrapesJS UI Overrides */
        #gjs {
            border: none;
        }
        .gjs-cv-canvas {
            top: 0; width: 100%; height: 100%;
            background-color: #1e293b; /* Slate 800 */
        }
        .gjs-editor-cont {
            background-color: #0f172a;
        }
        .gjs-pn-panel {
            background-color: #0f172a;
            border-color: #1e293b;
        }
        .gjs-block {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border-radius: 8px;
            border: 1px solid #1e293b;
            background-color: #1e293b;
            color: #94a3b8;
            transition: all 0.2s ease;
        }
        .gjs-block:hover {
            color: #fff;
            border-color: #4f46e5;
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        
        /* Custom Top Bar */
        .panel__top {
            padding: 0 20px;
            width: 100%;
            height: 60px;
            display: flex;
            position: initial;
            justify-content: space-between;
            align-items: center;
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            color: #fff;
            box-sizing: border-box;
            border-bottom: 1px solid #1e293b;
            z-index: 10;
        }
        .panel__top .logo {
            font-size: 15px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 15px;
            color: #f8fafc;
        }
        .panel__top .logo a {
            color: #94a3b8;
            text-decoration: none;
            background: #1e293b;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 13px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .panel__top .logo a:hover {
            background: #334155;
            color: #fff;
        }
        
        .panel__devices, .panel__options, .panel__actions {
            position: initial;
        }
        
        .editor-row {
            display: flex;
            justify-content: flex-start;
            align-items: stretch;
            flex-wrap: nowrap;
            height: calc(100vh - 60px);
        }
        .editor-canvas {
            flex-grow: 1;
        }
        .panel__right {
            flex-basis: 320px;
            position: relative;
            overflow-y: auto;
            background: #0f172a;
            border-left: 1px solid #1e293b;
        }
        
        /* Scrollbar Styling */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #475569; }

        /* Modern Save Buttons */
        .btn-action {
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            margin-left: 10px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .btn-code {
            background-color: #1e293b;
            color: #e2e8f0;
            border: 1px solid #334155;
        }
        .btn-code:hover {
            background-color: #334155;
            color: #fff;
        }
        .btn-save {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            color: white;
        }
        .btn-save:hover {
            background: linear-gradient(135deg, #4338ca 0%, #4f46e5 100%);
            box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3);
            transform: translateY(-1px);
        }
        
        /* AI Chatbot Premium Styles */
        .ai-chat-btn { 
            position: fixed; bottom: 30px; right: 30px; 
            width: 65px; height: 65px; 
            border-radius: 50%; 
            background: linear-gradient(135deg, #4f46e5 0%, #ec4899 100%);
            color: white; 
            display: flex; align-items: center; justify-content: center; 
            font-size: 26px; cursor: pointer; 
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.5); 
            z-index: 1000; 
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
        }
        .ai-chat-btn:hover { 
            transform: scale(1.1) rotate(-5deg); 
            box-shadow: 0 15px 35px rgba(236, 72, 153, 0.6);
        }
        .ai-chat-btn::before {
            content: ''; position: absolute; top: -2px; left: -2px; right: -2px; bottom: -2px;
            background: linear-gradient(135deg, #4f46e5, #ec4899, #4f46e5); z-index: -1;
            border-radius: 50%; background-size: 200% 200%;
            animation: gradient-glow 3s ease infinite; opacity: 0.7;
        }
        
        .ai-chat-window { 
            position: fixed; bottom: 110px; right: 30px; 
            width: 380px; height: 500px; 
            background: rgba(255, 255, 255, 0.95); 
            backdrop-filter: blur(20px);
            border-radius: 20px; 
            box-shadow: 0 20px 40px rgba(0,0,0,0.2), 0 0 0 1px rgba(255,255,255,0.2) inset; 
            display: none; flex-direction: column; 
            z-index: 1000; overflow: hidden; 
            border: 1px solid rgba(0,0,0,0.05);
            transform-origin: bottom right;
            animation: chat-pop-up 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }
        @keyframes chat-pop-up {
            from { opacity: 0; transform: scale(0.5); }
            to { opacity: 1; transform: scale(1); }
        }
        
        .ai-chat-header { 
            background: linear-gradient(135deg, #4f46e5 0%, #ec4899 100%); 
            color: white; padding: 20px; font-weight: bold; 
            display: flex; justify-content: space-between; align-items: center; 
            font-size: 16px;
        }
        .ai-chat-close { 
            cursor: pointer; color: rgba(255,255,255,0.8); font-size: 18px; transition: color 0.2s;
            width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;
            background: rgba(0,0,0,0.1); border-radius: 50%;
        }
        .ai-chat-close:hover { color: white; background: rgba(0,0,0,0.2); }
        
        .ai-chat-messages { 
            flex: 1; padding: 20px; overflow-y: auto; 
            display: flex; flex-direction: column; gap: 15px; 
            background: transparent; font-family: 'Inter', sans-serif; font-size: 14px; 
        }
        .ai-chat-msg { 
            max-width: 85%; padding: 12px 16px; 
            line-height: 1.5; box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .ai-chat-msg.bot { 
            background: #f1f5f9; color: #334155; 
            align-self: flex-start; 
            border-radius: 18px 18px 18px 4px;
        }
        .ai-chat-msg.user { 
            background: #4f46e5; color: white; 
            align-self: flex-end; 
            border-radius: 18px 18px 4px 18px;
        }
        .ai-chat-input-area { 
            padding: 15px; border-top: 1px solid rgba(0,0,0,0.05); 
            display: flex; gap: 10px; background: rgba(255,255,255,0.8); 
        }
        .ai-chat-input { 
            flex: 1; padding: 12px 20px; 
            border: 1px solid #e2e8f0; border-radius: 30px; 
            outline: none; font-size: 14px; background: #f8fafc;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .ai-chat-input:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        .ai-chat-send { 
            background: #4f46e5; color: white; border: none; 
            width: 45px; height: 45px; border-radius: 50%; cursor: pointer; 
            display: flex; align-items: center; justify-content: center;
            transition: all 0.2s; font-size: 16px;
        }
        .ai-chat-send:hover {
            background: #4338ca;
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    
    <div class="panel__top">
        <div class="logo">
            <a href="pages.php"><i class="fa-solid fa-arrow-left"></i> Pages</a>
            SchoolOS Builder <span style="opacity:0.5; margin:0 10px;">|</span> <?php echo htmlspecialchars($pageDetails['title']); ?>
        </div>
        <div class="panel__devices"></div>
        <div class="panel__options"></div>
        <div class="panel__actions">
            <button class="btn-action btn-code" id="edit-code-btn"><i class="fa-solid fa-code"></i> Edit Code</button>
            <button class="btn-action btn-save" id="save-btn"><i class="fa-solid fa-cloud-arrow-up"></i> Save & Publish</button>
        </div>
    </div>
    
    <div class="editor-row">
        <div class="editor-canvas">
            <div id="gjs">
                <!-- Initial content will be loaded here -->
            </div>
        </div>
        <div class="panel__right" id="blocks-panel">
            <div class="layers-container"></div>
            <div class="styles-container"></div>
            <div class="traits-container"></div>
            <div class="blocks-container"></div>
        </div>
    </div>

    <script>
        const editor = grapesjs.init({
            container: '#gjs',
            height: '100%',
            width: 'auto',
            storageManager: {
                type: 'remote',
                stepsBeforeSave: 3,
                options: {
                    remote: {
                        urlLoad: 'api/load_page.php?id=<?php echo $page_id; ?>',
                        urlStore: 'api/save_page.php?id=<?php echo $page_id; ?>',
                        fetchOptions: opts => (opts.method === 'POST' ? { method: 'POST' } : {}),
                        onStore: data => ({ id: <?php echo $page_id; ?>, data }),
                        onLoad: result => result.data,
                    }
                }
            },
            panels: { defaults: [] },
            plugins: ['gjs-blocks-basic', 'grapesjs-custom-code'],
            pluginsOpts: {
                'gjs-blocks-basic': { flexGrid: true },
                'grapesjs-custom-code': {
                    blockCustomCode: {
                        label: 'Custom Code',
                        category: 'Basic'
                    }
                }
            },
            blockManager: {
                appendTo: '.blocks-container',
            },
            layerManager: {
                appendTo: '.layers-container'
            },
            styleManager: {
                appendTo: '.styles-container'
            },
            traitManager: {
                appendTo: '.traits-container'
            },
            selectorManager: {
                appendTo: '.styles-container'
            },
            deviceManager: {
                devices: [{
                    name: 'Desktop',
                    width: '', 
                }, {
                    name: 'Tablet',
                    width: '768px',
                    widthMedia: '992px',
                }, {
                    name: 'Mobile',
                    width: '320px',
                    widthMedia: '480px',
                }]
            }
        });
        
        // Full Page Edit Code button
        document.getElementById('edit-code-btn').addEventListener('click', () => {
            const htmlCode = editor.getHtml();
            const cssCode = editor.getCss();
            
            const modalContent = document.createElement('div');
            modalContent.innerHTML = `
                <div style="display: flex; gap: 20px; height: 50vh; padding: 10px;">
                    <div style="flex: 1; display: flex; flex-direction: column;">
                        <h4 style="margin: 0 0 10px 0;">HTML</h4>
                        <textarea id="code-html" style="flex: 1; width: 100%; padding: 10px; font-family: monospace; border: 1px solid #ccc; border-radius: 4px; resize: none;">${htmlCode}</textarea>
                    </div>
                    <div style="flex: 1; display: flex; flex-direction: column;">
                        <h4 style="margin: 0 0 10px 0;">CSS</h4>
                        <textarea id="code-css" style="flex: 1; width: 100%; padding: 10px; font-family: monospace; border: 1px solid #ccc; border-radius: 4px; resize: none;">${cssCode}</textarea>
                    </div>
                </div>
                <div style="text-align: right; padding: 15px 10px 0;">
                    <button id="apply-code-btn" style="background: #4f46e5; color: #fff; padding: 10px 20px; border: none; cursor: pointer; font-weight: bold; border-radius: 4px;"><i class="fa-solid fa-check"></i> Apply Changes</button>
                </div>
            `;
            
            editor.Modal.open({
                title: 'Edit Full Page Code (HTML / CSS)',
                content: modalContent,
                attributes: { class: 'custom-code-modal' }
            });
            
            modalContent.querySelector('#apply-code-btn').addEventListener('click', () => {
                const newHtml = modalContent.querySelector('#code-html').value;
                const newCss = modalContent.querySelector('#code-css').value;
                
                // Set HTML and CSS
                editor.setComponents(newHtml);
                editor.setStyle(newCss);
                editor.Modal.close();
            });
        });
        
        // Save button manual trigger
        document.getElementById('save-btn').addEventListener('click', () => {
            document.getElementById('save-btn').innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
            
            // Get both HTML and CSS and save them as part of the data model or intercept before store
            // GrapesJS remote storage natively sends JSON state. The HTML and CSS are accessible via editor.getHtml() and editor.getCss().
            // We will modify the save logic to send html and css as well.
            const html = editor.getHtml();
            const css = editor.getCss();
            
            fetch('api/save_page.php?id=<?php echo $page_id; ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    gjs_data: editor.getProjectData(),
                    html: html,
                    css: css
                })
            }).then(r => r.json()).then(res => {
                document.getElementById('save-btn').innerHTML = '<i class="fa-solid fa-check"></i> Saved!';
                setTimeout(() => {
                    document.getElementById('save-btn').innerHTML = '<i class="fa-solid fa-save"></i> Save Page';
                }, 2000);
            });
        });

        // Add custom blocks for schools
        editor.BlockManager.add('hero-section', {
            label: 'Hero Section',
            content: `
            <section class="hero" style="padding: 120px 20px; text-align: center; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); border-radius: 24px; margin: 20px; box-shadow: 0 20px 40px -15px rgba(0,0,0,0.05); position: relative; overflow: hidden;">
                <div style="position: absolute; top: -50px; left: -50px; width: 200px; height: 200px; background: rgba(79, 70, 229, 0.1); border-radius: 50%; filter: blur(40px);"></div>
                <div style="position: absolute; bottom: -50px; right: -50px; width: 200px; height: 200px; background: rgba(236, 72, 153, 0.1); border-radius: 50%; filter: blur(40px);"></div>
                <div style="position: relative; z-index: 1;">
                    <h1 style="font-size: 4rem; margin-bottom: 20px; color: #0f172a; font-weight: 900; letter-spacing: -1px; line-height: 1.1;">Empowering the <br><span style="background: linear-gradient(135deg, #4f46e5 0%, #ec4899 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Next Generation</span></h1>
                    <p style="font-size: 1.25rem; color: #64748b; margin-bottom: 40px; max-width: 600px; margin-left: auto; margin-right: auto; line-height: 1.6;">Join our vibrant community where academic excellence meets extraordinary character development.</p>
                    <a href="#" style="display: inline-block; padding: 18px 40px; background: #4f46e5; color: white; text-decoration: none; border-radius: 12px; font-weight: bold; font-size: 1.1rem; box-shadow: 0 10px 25px -5px rgba(79, 70, 229, 0.4); transition: transform 0.2s;">Apply Now</a>
                </div>
            </section>`,
            category: 'Basic'
        });

        // Dynamic ERP Blocks
        editor.BlockManager.add('erp-teachers', {
            label: 'Our Teachers (Dynamic)',
            content: `
            <div data-dynamic-erp="teachers" style="padding: 60px 20px; text-align: center; border: 2px dashed #4f46e5; background: #eef2ff; border-radius: 16px; margin: 40px 20px;">
                <h2 style="color: #4338ca; font-size: 2rem; margin-bottom: 10px;"><i class="fa-solid fa-chalkboard-user"></i> Our Educators</h2>
                <p style="color: #6366f1; font-size: 1.1rem;">This dynamic block will automatically render beautiful teacher profile cards from your ERP when published.</p>
            </div>`,
            category: 'ERP Modules'
        });

        editor.BlockManager.add('erp-notices', {
            label: 'Notice Board (Dynamic)',
            content: `
            <div data-dynamic-erp="notices" style="padding: 60px 20px; text-align: center; border: 2px dashed #f59e0b; background: #fffbeb; border-radius: 16px; margin: 40px 20px;">
                <h2 style="color: #d97706; font-size: 2rem; margin-bottom: 10px;"><i class="fa-solid fa-bullhorn"></i> Latest Notices</h2>
                <p style="color: #f59e0b; font-size: 1.1rem;">This dynamic block will automatically render a scrolling notice board from your ERP when published.</p>
            </div>`,
            category: 'ERP Modules'
        });

        // Phase 3 Additional Blocks
        editor.BlockManager.add('contact-form', {
            label: 'Contact Form',
            content: `
            <section style="padding: 80px 20px; max-width: 700px; margin: 0 auto;">
                <div style="background: white; padding: 50px; border-radius: 24px; box-shadow: 0 20px 40px -15px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
                    <h2 style="text-align: center; margin-bottom: 10px; font-size: 2.5rem; color: #0f172a; font-weight: 800;">Get in Touch</h2>
                    <p style="text-align: center; margin-bottom: 40px; color: #64748b; font-size: 1.1rem;">We'd love to hear from you. Drop us a message.</p>
                    <form action="/schoolos/website_api/submit_form.php" method="POST" style="display: flex; flex-direction: column; gap: 20px;" onsubmit="event.preventDefault(); fetch(this.action, {method: 'POST', body: new FormData(this)}).then(r=>r.json()).then(res => { alert(res.message); if(res.status==='success') this.reset(); });">
                        <input type="hidden" name="school_id" value="<?php echo $_SESSION['school_id']; ?>">
                        <div style="display: flex; gap: 20px;">
                            <input type="text" name="name" placeholder="Your Name" required style="flex: 1; padding: 16px 20px; border: 1px solid #e2e8f0; border-radius: 12px; font-size: 1rem; background: #f8fafc; outline: none; transition: border-color 0.2s;">
                            <input type="email" name="email" placeholder="Your Email" required style="flex: 1; padding: 16px 20px; border: 1px solid #e2e8f0; border-radius: 12px; font-size: 1rem; background: #f8fafc; outline: none; transition: border-color 0.2s;">
                        </div>
                        <input type="text" name="phone" placeholder="Phone Number" style="padding: 16px 20px; border: 1px solid #e2e8f0; border-radius: 12px; font-size: 1rem; background: #f8fafc; outline: none;">
                        <textarea name="message" rows="5" placeholder="Your Message" required style="padding: 16px 20px; border: 1px solid #e2e8f0; border-radius: 12px; font-size: 1rem; background: #f8fafc; outline: none; resize: none;"></textarea>
                        <button type="submit" style="padding: 18px; background: #4f46e5; color: white; border: none; border-radius: 12px; cursor: pointer; font-weight: bold; font-size: 1.1rem; box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3);">Send Message</button>
                    </form>
                </div>
            </section>`,
            category: 'Interactive'
        });

        editor.BlockManager.add('image-gallery', {
            label: 'Image Gallery',
            content: `
            <section style="padding: 80px 20px;">
                <h2 style="text-align: center; margin-bottom: 10px; font-size: 2.5rem; color: #0f172a; font-weight: 800;">Campus Life</h2>
                <p style="text-align: center; margin-bottom: 50px; color: #64748b; font-size: 1.1rem;">A glimpse into our world-class facilities and vibrant student life.</p>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px; padding: 0 20px;">
                    <div style="border-radius: 20px; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); height: 300px;"><img src="https://images.unsplash.com/photo-1523050854058-8df90110c9f1?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'"></div>
                    <div style="border-radius: 20px; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); height: 300px;"><img src="https://images.unsplash.com/photo-1503676260728-1c00da094a0b?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'"></div>
                    <div style="border-radius: 20px; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); height: 300px;"><img src="https://images.unsplash.com/photo-1427504494785-3a9ca7044f45?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'"></div>
                </div>
            </section>`,
            category: 'Media'
        });

        editor.BlockManager.add('testimonials', {
            label: 'Testimonials',
            content: `
            <section style="padding: 100px 20px; background: #f8fafc; position: relative; overflow: hidden;">
                <h2 style="text-align: center; margin-bottom: 60px; font-size: 2.5rem; color: #0f172a; font-weight: 800;">Hear From Our Parents</h2>
                <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 40px; z-index: 2; position: relative;">
                    <div style="background: white; padding: 40px; border-radius: 24px; box-shadow: 0 20px 40px -15px rgba(0,0,0,0.05); max-width: 400px; position: relative;">
                        <div style="position: absolute; top: -20px; left: 40px; font-size: 60px; color: #4f46e5; opacity: 0.2; font-family: serif; line-height: 1;">"</div>
                        <p style="font-size: 1.1rem; color: #475569; margin-bottom: 25px; line-height: 1.7; position: relative; z-index: 1;">The teachers here are phenomenal. My child has grown so much academically and socially. We couldn't be happier with our choice.</p>
                        <div style="display: flex; items-center; gap: 15px;">
                            <div style="width: 50px; height: 50px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-weight: bold; color: #64748b;">SJ</div>
                            <div>
                                <h4 style="margin: 0 0 4px 0; color: #0f172a; font-size: 1.1rem;">Sarah Jenkins</h4>
                                <span style="font-size: 0.85rem; color: #64748b; font-weight: 500;">Parent of Grade 5 student</span>
                            </div>
                        </div>
                    </div>
                    <div style="background: white; padding: 40px; border-radius: 24px; box-shadow: 0 20px 40px -15px rgba(0,0,0,0.05); max-width: 400px; position: relative;">
                        <div style="position: absolute; top: -20px; left: 40px; font-size: 60px; color: #ec4899; opacity: 0.2; font-family: serif; line-height: 1;">"</div>
                        <p style="font-size: 1.1rem; color: #475569; margin-bottom: 25px; line-height: 1.7; position: relative; z-index: 1;">Excellent facilities and a truly caring environment. The holistic approach to education here is truly unparalleled in the region.</p>
                        <div style="display: flex; items-center; gap: 15px;">
                            <div style="width: 50px; height: 50px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-weight: bold; color: #64748b;">MC</div>
                            <div>
                                <h4 style="margin: 0 0 4px 0; color: #0f172a; font-size: 1.1rem;">Michael Chang</h4>
                                <span style="font-size: 0.85rem; color: #64748b; font-weight: 500;">Parent of Grade 8 student</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>`,
            category: 'Basic'
        });

        editor.BlockManager.add('stats-counter', {
            label: 'Statistics',
            content: `
            <section style="padding: 100px 20px; background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%); color: white; text-align: center; border-radius: 24px; margin: 20px;">
                <div style="display: flex; flex-wrap: wrap; justify-content: space-around; gap: 40px;">
                    <div>
                        <h2 style="font-size: 4rem; margin: 0; font-weight: 900; letter-spacing: -2px;">1500<span style="color: #ec4899;">+</span></h2>
                        <p style="margin: 10px 0 0 0; font-size: 1.2rem; font-weight: 500; color: #e0e7ff;">Happy Students</p>
                    </div>
                    <div>
                        <h2 style="font-size: 4rem; margin: 0; font-weight: 900; letter-spacing: -2px;">120<span style="color: #ec4899;">+</span></h2>
                        <p style="margin: 10px 0 0 0; font-size: 1.2rem; font-weight: 500; color: #e0e7ff;">Expert Teachers</p>
                    </div>
                    <div>
                        <h2 style="font-size: 4rem; margin: 0; font-weight: 900; letter-spacing: -2px;">25<span style="color: #ec4899;">+</span></h2>
                        <p style="margin: 10px 0 0 0; font-size: 1.2rem; font-weight: 500; color: #e0e7ff;">National Awards</p>
                    </div>
                    <div>
                        <h2 style="font-size: 4rem; margin: 0; font-weight: 900; letter-spacing: -2px;">100<span style="color: #ec4899;">%</span></h2>
                        <p style="margin: 10px 0 0 0; font-size: 1.2rem; font-weight: 500; color: #e0e7ff;">Passing Rate</p>
                    </div>
                </div>
            </section>`,
            category: 'Basic'
        });
        
        editor.BlockManager.add('faq-accordion', {
            label: 'FAQ / Accordion',
            content: `
            <section style="padding: 80px 20px; max-width: 800px; margin: 0 auto;">
                <h2 style="text-align: center; margin-bottom: 50px; font-size: 2.5rem; color: #0f172a; font-weight: 800;">Frequently Asked Questions</h2>
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <div style="border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; background: white; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                        <h4 style="margin: 0; padding: 20px 24px; background: white; cursor: pointer; color: #0f172a; font-size: 1.1rem; font-weight: 700; border-bottom: 1px solid #f1f5f9;">What is the admission process?</h4>
                        <div style="padding: 24px; color: #475569; background: #f8fafc; font-size: 1.05rem; line-height: 1.6;">Parents can apply online or visit the campus to fill out the form. An interview will be scheduled thereafter. We aim to make the process as seamless as possible.</div>
                    </div>
                    <div style="border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; background: white; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                        <h4 style="margin: 0; padding: 20px 24px; background: white; cursor: pointer; color: #0f172a; font-size: 1.1rem; font-weight: 700; border-bottom: 1px solid #f1f5f9;">Do you provide transportation?</h4>
                        <div style="padding: 24px; color: #475569; background: #f8fafc; font-size: 1.05rem; line-height: 1.6;">Yes, we have a fleet of modern, air-conditioned buses covering all major routes in the city with GPS tracking available for parents.</div>
                    </div>
                    <div style="border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; background: white; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
                        <h4 style="margin: 0; padding: 20px 24px; background: white; cursor: pointer; color: #0f172a; font-size: 1.1rem; font-weight: 700; border-bottom: 1px solid #f1f5f9;">What are the school timings?</h4>
                        <div style="padding: 24px; color: #475569; background: #f8fafc; font-size: 1.05rem; line-height: 1.6;">School timings are from 8:00 AM to 2:30 PM, Monday through Friday. Extracurricular activities run from 2:30 PM to 4:00 PM.</div>
                    </div>
                </div>
            </section>`,
            category: 'Interactive'
        });

        editor.BlockManager.add('pricing-cards', {
            label: 'Pricing / Fees',
            content: `
            <section style="padding: 100px 20px; background: #f8fafc;">
                <h2 style="text-align: center; margin-bottom: 20px; font-size: 2.5rem; color: #0f172a; font-weight: 800;">Transparent Fee Structure</h2>
                <p style="text-align: center; margin-bottom: 60px; color: #64748b; font-size: 1.1rem;">Invest in your child's future with our comprehensive annual packages.</p>
                <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 40px;">
                    <div style="background: white; padding: 50px; border-radius: 24px; box-shadow: 0 20px 40px -15px rgba(0,0,0,0.05); width: 340px; text-align: center; border: 1px solid #f1f5f9;">
                        <h3 style="color: #64748b; font-size: 1.25rem; text-transform: uppercase; letter-spacing: 2px;">Pre-Primary</h3>
                        <div style="font-size: 4rem; font-weight: 900; color: #0f172a; margin: 20px 0; letter-spacing: -2px;">$4,500</div>
                        <p style="color: #94a3b8; font-weight: 500; margin-bottom: 30px;">Billed Annually</p>
                        <ul style="list-style: none; padding: 0; color: #475569; margin-bottom: 40px; line-height: 2.5; text-align: left;">
                            <li style="border-bottom: 1px solid #f1f5f9;">✓ Premium Activity Kit</li>
                            <li style="border-bottom: 1px solid #f1f5f9;">✓ Healthy Snacks Provided</li>
                            <li style="border-bottom: 1px solid #f1f5f9;">✓ Half-Day Program (8AM-12PM)</li>
                            <li>✓ Parent App Access</li>
                        </ul>
                        <a href="#" style="display: block; padding: 16px; background: #f1f5f9; color: #0f172a; border-radius: 12px; text-decoration: none; font-weight: bold; transition: all 0.2s;">Apply Now</a>
                    </div>
                    <div style="background: white; padding: 50px; border-radius: 24px; box-shadow: 0 25px 50px -12px rgba(79,70,229,0.25); width: 340px; text-align: center; border: 2px solid #4f46e5; position: relative; transform: scale(1.05);">
                        <div style="position: absolute; top: 0; left: 50%; transform: translate(-50%, -50%); background: #4f46e5; color: white; padding: 8px 20px; border-radius: 20px; font-size: 0.85rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Most Popular</div>
                        <h3 style="color: #4f46e5; font-size: 1.25rem; text-transform: uppercase; letter-spacing: 2px;">Primary (G1-G5)</h3>
                        <div style="font-size: 4rem; font-weight: 900; color: #0f172a; margin: 20px 0; letter-spacing: -2px;">$6,200</div>
                        <p style="color: #94a3b8; font-weight: 500; margin-bottom: 30px;">Billed Annually</p>
                        <ul style="list-style: none; padding: 0; color: #475569; margin-bottom: 40px; line-height: 2.5; text-align: left;">
                            <li style="border-bottom: 1px solid #f1f5f9;">✓ Full Advanced Curriculum</li>
                            <li style="border-bottom: 1px solid #f1f5f9;">✓ Daily Sports & Arts</li>
                            <li style="border-bottom: 1px solid #f1f5f9;">✓ Digital Library Access</li>
                            <li>✓ Hot Lunch Included</li>
                        </ul>
                        <a href="#" style="display: block; padding: 16px; background: #4f46e5; color: white; border-radius: 12px; text-decoration: none; font-weight: bold; box-shadow: 0 10px 15px -3px rgba(79, 70, 229, 0.3);">Apply Now</a>
                    </div>
                </div>
            </section>`,
            category: 'Basic'
        });

        editor.BlockManager.add('timeline-events', {
            label: 'Timeline / Events',
            content: `
            <section style="padding: 100px 20px; max-width: 800px; margin: 0 auto;">
                <h2 style="text-align: center; margin-bottom: 60px; font-size: 2.5rem; color: #0f172a; font-weight: 800;">Upcoming Events</h2>
                <div style="border-left: 4px solid #e2e8f0; padding-left: 30px; margin-left: 20px; position: relative;">
                    <div style="position: relative; margin-bottom: 50px;">
                        <div style="position: absolute; width: 20px; height: 20px; background: white; border: 4px solid #4f46e5; border-radius: 50%; left: -42px; top: 0px;"></div>
                        <h4 style="margin: 0 0 8px 0; color: #0f172a; font-size: 1.4rem; font-weight: 800;">Annual Sports Day</h4>
                        <span style="color: #4f46e5; font-weight: bold; font-size: 1rem; display: inline-block; background: #e0e7ff; padding: 4px 12px; border-radius: 20px; margin-bottom: 15px;">October 15, 2026</span>
                        <p style="color: #475569; margin-top: 5px; font-size: 1.1rem; line-height: 1.6;">Join us for a day of athletic excellence and team spirit on the main campus ground. Parents are highly encouraged to attend and cheer for their children.</p>
                    </div>
                    <div style="position: relative; margin-bottom: 20px;">
                        <div style="position: absolute; width: 20px; height: 20px; background: white; border: 4px solid #ec4899; border-radius: 50%; left: -42px; top: 0px;"></div>
                        <h4 style="margin: 0 0 8px 0; color: #0f172a; font-size: 1.4rem; font-weight: 800;">Science Exhibition</h4>
                        <span style="color: #ec4899; font-weight: bold; font-size: 1rem; display: inline-block; background: #fce7f3; padding: 4px 12px; border-radius: 20px; margin-bottom: 15px;">November 05, 2026</span>
                        <p style="color: #475569; margin-top: 5px; font-size: 1.1rem; line-height: 1.6;">Students will present their innovative science projects in the school auditorium. Awards will be given for the most creative and impactful projects.</p>
                    </div>
                </div>
            </section>`,
            category: 'Basic'
        });

        editor.BlockManager.add('google-map', {
            label: 'Google Map',
            content: `
            <section style="padding: 80px 20px; background: #fff;">
                <h2 style="text-align: center; margin-bottom: 40px; font-size: 2.5rem; color: #0f172a; font-weight: 800;">Find Us on Campus</h2>
                <div style="max-width: 1000px; margin: 0 auto; height: 500px; background: #e5e7eb; display: flex; align-items: center; justify-content: center; border-radius: 24px; overflow: hidden; box-shadow: 0 20px 40px -15px rgba(0,0,0,0.1);">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1000!2d-122.084!3d37.422!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMzc!5e0!3m2!1sen!2sus!4v1600000000000!5m2!1sen!2sus" width="100%" height="100%" frameborder="0" style="border:0;" allowfullscreen="" aria-hidden="false" tabindex="0"></iframe>
                </div>
            </section>`,
            category: 'Media'
        });

        // AI Chatbot Logic
        const chatBtn = document.getElementById('ai-chat-btn');
        const chatWindow = document.getElementById('ai-chat-window');
        const chatClose = document.getElementById('ai-chat-close');
        const chatInput = document.getElementById('ai-chat-input');
        const chatSend = document.getElementById('ai-chat-send');
        const chatMessages = document.getElementById('ai-chat-messages');

        chatBtn.addEventListener('click', () => {
            chatWindow.style.display = chatWindow.style.display === 'flex' ? 'none' : 'flex';
        });

        chatClose.addEventListener('click', () => {
            chatWindow.style.display = 'none';
        });

        function appendMessage(text, sender) {
            const msg = document.createElement('div');
            msg.className = 'ai-chat-msg ' + sender;
            msg.innerHTML = text;
            chatMessages.appendChild(msg);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function sendMessage() {
            const text = chatInput.value.trim();
            if (!text) return;

            appendMessage(text, 'user');
            chatInput.value = '';

            const typingId = 'typing-' + Date.now();
            const typingMsg = document.createElement('div');
            typingMsg.className = 'ai-chat-msg bot';
            typingMsg.id = typingId;
            typingMsg.innerHTML = '<i class="fa-solid fa-ellipsis fa-fade"></i>';
            chatMessages.appendChild(typingMsg);
            chatMessages.scrollTop = chatMessages.scrollHeight;

            fetch('api/ai_helper.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: text })
            })
            .then(r => r.json())
            .then(res => {
                const typingEl = document.getElementById(typingId);
                if (typingEl) typingEl.remove();
                if (res.status === 'success') {
                    let responseHtml = res.response.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
                    appendMessage(responseHtml, 'bot');
                } else {
                    appendMessage('Oops, I encountered an error.', 'bot');
                }
            }).catch(() => {
                const typingEl = document.getElementById(typingId);
                if (typingEl) typingEl.remove();
                appendMessage('Failed to connect to assistant.', 'bot');
            });
        }

        chatSend.addEventListener('click', sendMessage);
        chatInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') sendMessage();
        });
    </script>

    <!-- AI Chatbot Premium UI -->
    <div class="ai-chat-btn" id="ai-chat-btn">
        <i class="fa-solid fa-sparkles"></i>
    </div>
    <div class="ai-chat-window" id="ai-chat-window">
        <div class="ai-chat-header">
            <span style="display: flex; align-items: center; gap: 10px;"><i class="fa-solid fa-wand-magic-sparkles"></i> Design Assistant</span>
            <span class="ai-chat-close" id="ai-chat-close"><i class="fa-solid fa-times"></i></span>
        </div>
        <div class="ai-chat-messages" id="ai-chat-messages">
            <div class="ai-chat-msg bot">Hello! I'm your SchoolOS Design Assistant. How can I help you perfect this page today?</div>
        </div>
        <div class="ai-chat-input-area">
            <input type="text" class="ai-chat-input" id="ai-chat-input" placeholder="Type a message...">
            <button class="ai-chat-send" id="ai-chat-send"><i class="fa-solid fa-paper-plane"></i></button>
        </div>
    </div>
</body>
</html>
