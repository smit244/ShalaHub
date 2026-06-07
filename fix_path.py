import os

root_dir = r"c:\xampp\htdocs\shalahub"
search_str = "/../../../includes/EmailTemplate.php"
replace_str = "/../../includes/EmailTemplate.php"

for dirpath, _, filenames in os.walk(root_dir):
    for filename in filenames:
        if filename.endswith(".php"):
            filepath = os.path.join(dirpath, filename)
            try:
                with open(filepath, 'r', encoding='utf-8') as f:
                    content = f.read()
                if search_str in content:
                    content = content.replace(search_str, replace_str)
                    with open(filepath, 'w', encoding='utf-8') as f:
                        f.write(content)
                    print(f"Updated {filepath}")
            except Exception as e:
                print(f"Error {filepath}: {e}")
