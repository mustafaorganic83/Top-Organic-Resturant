#!/usr/bin/env python3
"""
Fix migration files - remove extra closing braces before Schema::create
"""

import os
import re
from pathlib import Path

def fix_migration_file(filepath):
    """Fix a single migration file"""
    with open(filepath, 'r', encoding='utf-8') as f:
        lines = f.readlines()

    fixed = False
    new_lines = []
    i = 0

    while i < len(lines):
        current_line = lines[i]

        # Check for pattern: "    }" followed by blank lines/comments then "Schema::create"
        if re.match(r'^\s{4}\}\s*$', current_line):
            # Look ahead for Schema::create
            j = i + 1
            found_schema = False
            while j < len(lines) and j < i + 10:
                if 'Schema::create' in lines[j]:
                    found_schema = True
                    break
                if 'public function down' in lines[j]:
                    # Missing closing brace before down()
                    new_lines.append(current_line)
                    new_lines.append('    }\n')
                    new_lines.append('\n')
                    fixed = True
                    i += 1
                    continue
                j += 1

            if found_schema:
                # Remove this extra brace
                fixed = True
                i += 1
                continue

        new_lines.append(current_line)
        i += 1

    if fixed:
        with open(filepath, 'w', encoding='utf-8') as f:
            f.writelines(new_lines)
        return True
    return False

def main():
    migrations_dir = Path(__file__).parent / 'backend' / 'database' / 'migrations'
    
    if not migrations_dir.exists():
        print(f"❌ Migrations directory not found: {migrations_dir}")
        return
    
    print(f"🔍 Scanning migrations in: {migrations_dir}")
    print("-" * 60)
    
    fixed_count = 0
    total_count = 0
    
    for filepath in sorted(migrations_dir.glob('*.php')):
        total_count += 1
        if fix_migration_file(filepath):
            fixed_count += 1
            print(f"✅ Fixed: {filepath.name}")
        else:
            print(f"⏭️  Skipped: {filepath.name}")
    
    print("-" * 60)
    print(f"\n📊 Summary:")
    print(f"   Total files: {total_count}")
    print(f"   Fixed: {fixed_count}")
    print(f"   Skipped: {total_count - fixed_count}")
    print(f"\n{'✅ Done!' if fixed_count > 0 else '✅ No fixes needed'}")

if __name__ == '__main__':
    main()
