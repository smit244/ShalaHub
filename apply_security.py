import os
import re

project_root = r"c:\xampp\htdocs\shalahub"
security_include = "require_once $_SERVER['DOCUMENT_ROOT'] . '/shalahub/includes/security.php';"

def process_file(filepath):
    with open(filepath, 'r', encoding='utf-8', errors='ignore') as f:
        content = f.read()

    if 'session_start(' in content:
        # Avoid replacing if it's already using security.php
        if 'security.php' in content:
            return
        
        # Replace session_start(); with require_once
        new_content = re.sub(r'session_start\(\)\s*;', security_include, content)
        
        if new_content != content:
            with open(filepath, 'w', encoding='utf-8') as f:
                f.write(new_content)
            print(f"Updated: {filepath}")

for root, dirs, files in os.walk(project_root):
    # Exclude vendor directories and git
    if '.git' in root or 'PHPMailer-master' in root:
        continue
    for file in files:
        if file.endswith('.php') and file != 'security.php':
            filepath = os.path.join(root, file)
            process_file(filepath)
