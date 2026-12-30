import json,os,secrets,subprocess as sp
from pathlib import Path
from common import php,sql
origin='https://stage.raspitajse.com'
pwd=secrets.token_hex(30)
sql(f"""CREATE DATABASE synthetic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'reader'@'localhost' IDENTIFIED BY '{pwd}';
GRANT ALL PRIVILEGES ON synthetic.* TO 'reader'@'localhost';""")
runtime=Path('/private/runtime')
cfg=dict(WP_ENVIRONMENT_TYPE='staging',RS_PRIVATE_PREVIEW=True,WP_HOME=origin,WP_SITEURL=origin,
         DISALLOW_FILE_MODS=True,DISALLOW_FILE_EDIT=True,DISABLE_WP_CRON=True,
         AUTOMATIC_UPDATER_DISABLED=True,WP_AUTO_UPDATE_CORE=False,WP_HTTP_BLOCK_EXTERNAL=True,
         WP_CACHE=False,FORCE_SSL_ADMIN=True,DISALLOW_UNFILTERED_HTML=True,
         DB_NAME='synthetic',DB_USER='reader',DB_HOST='localhost:/sql/mysql.sock',DB_PASSWORD=pwd,
         DB_CHARSET='utf8mb4',WP_TEMP_DIR='/private/docs')
for prefix in ('AUTH','SECURE_AUTH','LOGGED_IN','NONCE'):
    for suffix in ('KEY','SALT'):
        cfg[prefix+'_'+suffix]=secrets.token_hex(48)
opt=['-d','display_errors=0','-d','error_log=/private/error']
runtime.write_text(json.dumps(cfg))
Path('/private/error').touch()
sp.run(php+opt+['/kit/seed.php'],check=True)
sql("""REVOKE ALL PRIVILEGES ON synthetic.* FROM 'reader'@'localhost';
GRANT SELECT,INSERT,UPDATE,DELETE ON synthetic.* TO 'reader'@'localhost';""")
cfg.update(json.loads(Path('/private/pages').read_text()))
runtime.write_text(json.dumps(cfg))
Path('/private/docs/example.txt').write_text('synthetic')
for f in [runtime,Path('/private/error'),Path('/private/docs')]:
    os.chown(f,0,33)
    f.chmod(0o770 if f.is_dir() else 0o660 if f.name=='error' else 0o640)
os.chmod('/private',0o711)
os.chmod('/sql',0o755)
for f in [Path('/www'),*Path('/www').rglob('*')]:
    assert not f.is_symlink()
    f.chmod(0o555 if f.is_dir() else 0o444)
assert 'preview-denied-mail' in Path('/private/error').read_text()
assert 'preview-denied-http' in Path('/private/error').read_text()
assert not sql("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='synthetic' AND TABLE_NAME LIKE '%actionscheduler%'")
print('PASS restricted DB, no Action Scheduler tables')
