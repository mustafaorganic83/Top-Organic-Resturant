#!/usr/bin/env python3
"""
Find duplicate table creations in Laravel migrations
"""

import os
import re
from pathlib import Path
from collections import defaultdict

def find_table_creations(filepath):
    """Find all Schema::create statements in a file"""
    tables = []
    with open(filepath, 'r', encoding='utf-8') as f:
        content = f.read()
        # Pattern: Schema::create('table_name'
        pattern = r"Schema::create\('([^']+)'"
        matches = re.findall(pattern, content)
        tables.extend(matches)
    return tables

def main():
    migrations_dir = Path(__file__).parent / 'backend' / 'database' / 'migrations'
    
    if not migrations_dir.exists():
        print(f"❌ Migrations directory not found: {migrations_dir}")
        return
    
    print(f"🔍 Scanning migrations for duplicate tables...")
    print("-" * 80)
    
    # Map: table_name -> [list of files creating it]
    table_to_files = defaultdict(list)
    
    for filepath in sorted(migrations_dir.glob('*.php')):
        tables = find_table_creations(filepath)
        for table in tables:
            table_to_files[table].append(filepath.name)
    
    # Find duplicates
    duplicates = {table: files for table, files in table_to_files.items() if len(files) > 1}
    
    if not duplicates:
        print("✅ No duplicate table creations found!")
        return
    
    print(f"\n⚠️  Found {len(duplicates)} duplicate table(s):\n")
    
    for table, files in sorted(duplicates.items()):
        print(f"📋 Table: {table}")
        for i, file in enumerate(files, 1):
            marker = "✅ (keep)" if i == 1 else "❌ (duplicate)"
            print(f"   {i}. {file} {marker}")
        print()
    
    print("-" * 80)
    print(f"\n💡 Recommendation:")
    print(f"   - Keep the FIRST occurrence of each table (oldest migration)")
    print(f"   - Remove duplicate creations from LATER migrations")
    print(f"\n📝 Manual action required:")
    print(f"   - Review each duplicate manually")
    print(f"   - Remove Schema::create() calls for duplicates")
    print(f"   - Keep Schema::table() modifications if needed")

if __name__ == '__main__':
    main()
