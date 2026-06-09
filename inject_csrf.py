import os
import re

project_root = r"c:\xampp\htdocs\shalahub"
csrf_input = '\n            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">'

def process_file(filepath):
    with open(filepath, 'r', encoding='utf-8', errors='ignore') as f:
        content = f.read()

    # Find forms with method="POST"
    if '<form' in content.lower() and 'post' in content.lower():
        if 'csrf_token' in content:
            return # already injected

        # Regex to find <form ... method="POST" ...> or similar
        # We'll just find <form and inject the hidden input immediately after if method="post" is in the form tag
        
        def replace_form(match):
            form_tag = match.group(0)
            if 'post' in form_tag.lower():
                return form_tag + csrf_input
            return form_tag
        
        new_content = re.sub(r'<form[^>]*>', replace_form, content, flags=re.IGNORECASE)
        
        if new_content != content:
            with open(filepath, 'w', encoding='utf-8') as f:
                f.write(new_content)
            print(f"Injected CSRF: {filepath}")

for root, dirs, files in os.walk(project_root):
    if '.git' in root or 'PHPMailer-master' in root:
        continue
    for file in files:
        if file.endswith('.php'):
            filepath = os.path.join(root, file)
            process_file(filepath)
