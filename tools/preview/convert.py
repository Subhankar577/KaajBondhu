import datetime
import re, sys
def conv(sql):
    # strip MySQL session/db statements
    sql = re.sub(r'CREATE DATABASE IF NOT EXISTS.*?;', '', sql, flags=re.S)
    sql = re.sub(r'^\s*USE\s+\S+\s*;', '', sql, flags=re.M)
    sql = re.sub(r'SET FOREIGN_KEY_CHECKS\s*=\s*\d+\s*;', '', sql)
    # AUTO_INCREMENT PK
    sql = re.sub(r'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT', 'id INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT', sql)
    sql = re.sub(r'^\s*PRIMARY KEY \(id\),?\s*$', '', sql, flags=re.M)
    # UNIQUE KEY -> UNIQUE constraint; plain KEY -> drop
    sql = re.sub(r'UNIQUE KEY \w+ \(([^)]*)\)', r'UNIQUE (\1)', sql)
    sql = re.sub(r'^\s*(UNIQUE\s+)?KEY \w+ \([^)]*\),?\s*$', '', sql, flags=re.M)
    # ENUM(...)->TEXT (SQLite type args must be numeric)
    sql = re.sub(r"ENUM\([^)]*\)", "TEXT", sql)
    # drop ON UPDATE CURRENT_TIMESTAMP
    sql = re.sub(r'\s*ON UPDATE CURRENT_TIMESTAMP', '', sql)
    # table options
    sql = re.sub(r'\) ENGINE=InnoDB[^;]*;', ');', sql)
    # ON DUPLICATE KEY UPDATE (seeds): upsert without target
    def dup(m):
        body = m.group(1)
        body = re.sub(r'(\w+)\s*=\s*VALUES\((\w+)\)', r'\1 = excluded.\2', body)
        return 'ON CONFLICT DO UPDATE SET ' + body
    sql = re.sub(r'ON DUPLICATE KEY UPDATE\s*(.*?)(?=;)', dup, sql, flags=re.S)
    # cleanup: comma before closing paren
    sql = re.sub(r',(\s*)\)', r'\1)', sql)
    sql = re.sub(r'\(\s*,', '(', sql)

    # MySQL date funcs in seeds -> literal dates
    today = datetime.date.today()
    def dateadd(m):
        n = int(m.group(1))
        return "'" + (today + datetime.timedelta(days=n)).isoformat() + "'"
    sql = re.sub(r"DATE_ADD\(CURDATE\(\), INTERVAL (\d+) DAY\)", dateadd, sql)
    sql = re.sub(r"CURDATE\(\)", "'" + today.isoformat() + "'", sql)
    return sql
src = open(sys.argv[1]).read()
open(sys.argv[2], 'w').write(conv(src))
print('converted ->', sys.argv[2])
