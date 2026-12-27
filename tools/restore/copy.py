"""Offline, fixed-location synthetic recovery drill. No general restore interface."""
from pathlib import Path
import hashlib,json,os,re,shutil,subprocess,time
from tempfile import TemporaryDirectory

root=Path('/transfer')
work=Path('/tmp/dry')
public=Path('/tmp/rs2715-content/uploads')
private=Path('/tmp/rs-documents')
sha=os.environ['EXPECTED']
phase=os.environ['PHASE']
mode=os.environ['ORDER_MODE']
client=['--no-defaults','--socket=/tmp/rs2715-db.sock']
db=['mariadb',*client,'-BN','rs2715']
dump=['mariadb-dump',*client,'--single-transaction','--quick','--hex-blob','--skip-comments','--order-by-primary']
def check(ok):
    if not ok: raise ValueError('rejected')
def digest(data):
    return hashlib.sha256(data).hexdigest()
def info(path):
    check(path.is_file() and not path.is_symlink() and path.stat().st_nlink==1)
    return [path.stat().st_size,digest(path.read_bytes())]
def sql(query):
    return subprocess.check_output(db+['-e',query])
def tables(connection=db):
    names=subprocess.check_output(connection+['-e','SHOW TABLES']).decode().splitlines()
    check(all(re.fullmatch('rs2715_[a-zA-Z0-9_]+',n) for n in names))
    return names
def snapshot(connection=db):
    database=connection[-1]
    schema=subprocess.check_output(dump+['--no-data',database])
    rows={}
    for name in tables(connection):
        num=int(subprocess.check_output(connection+['-e','SELECT COUNT(*) FROM '+name]))
        rows[name]=[num,digest(subprocess.check_output(dump+['--no-create-info','--skip-triggers',database,name]))]
    return dict(schema=digest(schema),tables=rows)
def tree(path):
    check(path.resolve()==path and path.is_dir())
    result={}
    for p in path.rglob('*'):
        check(not p.is_symlink())
        if p.is_dir(): continue
        key=p.relative_to(path).as_posix()
        if path==public and phase=='capture' and p.name!='studio.png': continue
        check(re.fullmatch(r'(?:[0-9]{4}/[0-9]{2}/)?studio\.png|[a-f0-9]{48}\.txt',key))
        result[key]=info(p)
    return result
def payload(folder):
    check(folder.resolve()==folder and {x.name for x in folder.iterdir()}=={'db.sql','public','documents','manifest.json'})
    return {'db':info(folder/'db.sql'),'public':tree(folder/'public'),'documents':tree(folder/'documents')}
def empty(target):
    check(phase=='restore' and target==(public,private) and not tables())
    for folder in target:
        check(folder.resolve()==folder and not folder.is_symlink())
        check(not folder.exists() or (folder.is_dir() and not any(folder.iterdir())))
def validate(folder,target,seal):
    empty(target)
    manifest=folder/'manifest.json'
    check(info(manifest)[1]==seal)
    m=json.loads(manifest.read_bytes())
    check(m['mode']==mode and m['sha']==sha and m['format']==1 and all(m['versions']))
    for group in ('public','documents'):
        check(len(m['files'][group])==1)
        for relative in m['files'][group]:
            path=folder/group/relative
            check(path.resolve().is_relative_to(folder/group) and path.resolve()==path)
    check(payload(folder)==m['files'])
    return m
def reject(call):
    try: call()
    except (ValueError,OSError): return
    raise RuntimeError('negative test failed')
def verify_storage(connection,expected):
    def scalar(query):
        return subprocess.check_output(connection+['-e',query]).decode().strip()
    check(expected in ('hpos','posts'))
    enabled=scalar("SELECT option_value FROM rs2715_options WHERE option_name='woocommerce_custom_orders_table_enabled'")
    check(enabled==('yes' if expected=='hpos' else 'no'))
    check(scalar("SELECT COUNT(*) FROM rs2715_posts WHERE post_type='shop_order'")==('0' if expected=='hpos' else '2'))
    if expected=='hpos':
        names=set(scalar('SHOW TABLES').splitlines())
        check({'rs2715_wc_orders','rs2715_wc_order_addresses','rs2715_wc_order_operational_data','rs2715_wc_orders_meta'}<=names)
        check(scalar("SELECT COUNT(*) FROM rs2715_posts WHERE post_type='shop_order_placehold'")=='2')
        orders='rs2715_wc_orders'
    else:
        orders='rs2715_posts'
    check(scalar(f"""SELECT COUNT(DISTINCT o.id) FROM {orders} o
        JOIN rs2715_woocommerce_order_items i ON i.order_id=o.id
        WHERE i.order_item_type='line_item'""")=='2')

def order_negatives(seal):
    reject(lambda:verify_storage(db,'posts' if mode=='hpos' else 'hpos'))
    if mode!='hpos': return
    for problem in ('table','item'):
        with TemporaryDirectory(dir=work) as tmp:
            folder=Path(tmp)/'trial'
            shutil.copytree(root,folder)
            export=folder/'db.sql'
            if problem=='table':
                data=export.read_bytes()
                check(b'`rs2715_wc_order_addresses`' in data)
                export.write_bytes(data.replace(b'`rs2715_wc_order_addresses`',b'`rs2715_unused`'))
            else:
                with export.open('ab') as out:
                    out.write(b"\\nUPDATE rs2715_woocommerce_order_items SET order_id=0 WHERE order_item_type='line_item' LIMIT 1;\\n")
            # A correctly resealed package, imported only into a new throwaway DB.
            manifest=folder/'manifest.json'
            m=json.loads(manifest.read_bytes())
            m['files']=payload(folder)
            manifest.write_text(json.dumps(m,sort_keys=True))
            check(info(manifest)[1]!=seal and payload(folder)==json.loads(manifest.read_bytes())['files'])
            scratch='drill_'+os.urandom(10).hex()
            sql('CREATE DATABASE '+scratch)
            isolated=[*db[:-1],scratch]
            with export.open('rb') as stream:
                subprocess.run(isolated,stdin=stream,check=True)
            # Regenerate even the logical reference so only the semantic gate can reject it.
            m['db']=snapshot(isolated)
            manifest.write_text(json.dumps(m,sort_keys=True))
            trial_seal=info(manifest)[1]
            check(info(manifest)[1]==trial_seal and payload(folder)==m['files'] and snapshot(isolated)==m['db'])
            reject(lambda:verify_storage(isolated,'hpos'))
    print('PASS resealed HPOS missing table and broken item rejected')

def negatives(seal):
    target=(public,private)
    reject(lambda:validate(root,(root/'public',root/'documents'),seal))
    reject(lambda:validate(root,(work,private),seal))
    marker=private/'occupied'
    marker.touch(exist_ok=False)
    reject(lambda:validate(root,target,seal))
    marker.unlink()
    sql('CREATE TABLE rs2715_occupied (n INT)')
    reject(lambda:validate(root,target,seal))
    sql('DROP TABLE rs2715_occupied')
    for case in ('dump','missing','manifest','escape','absolute','link','hardlink'):
        with TemporaryDirectory(dir=work) as tmp:
            folder=Path(tmp)/'copy'
            shutil.copytree(root,folder)
            document=next((folder/'documents').iterdir())
            manifest=folder/'manifest.json'
            test_seal=seal
            if case=='dump': (folder/'db.sql').write_bytes(b'broken')
            elif case=='missing': document.unlink()
            elif case=='manifest': manifest.write_bytes(b'{}')
            elif case in ('escape','absolute'):
                m=json.loads(manifest.read_bytes())
                m['files']['documents']={'../db.sql' if case=='escape' else '/invalid':info(document)}
                manifest.write_text(json.dumps(m))
                test_seal=info(manifest)[1]
            elif case=='link':
                document.unlink()
                document.symlink_to(folder/'db.sql')
            else: os.link(document,Path(tmp)/'extra-link')
            reject(lambda:validate(folder,target,test_seal))
            empty(target)
    print('PASS 11 rejections before import')
check(phase in ('capture','restore') and not os.environ.get('PYTHONOPTIMIZE'))
check(Path('/.dockerenv').exists() and Path('/tmp/rs2715-disposable').exists() and root.is_mount()
      and os.listdir('/sys/class/net')==['lo'] and subprocess.check_output(['git','rev-parse','HEAD']).decode().strip()==sha)
start=time.monotonic()
if phase=='capture':
    check(not any(root.iterdir()))
    verify_storage(db,mode)
    before=snapshot()
    originals=[tree(public),tree(private)]
    with (root/'db.sql').open('xb') as out:
        subprocess.run(dump+['rs2715'],stdout=out,check=True)
    for src,name,inventory in zip((public,private),('public','documents'),originals):
        check(len(inventory)==1)
        for item in inventory:
            target=root/name/item
            target.parent.mkdir(parents=True,exist_ok=True)
            shutil.copyfile(src/item,target)
    manifest=root/'manifest.json'
    manifest.touch(exist_ok=False)
    files=payload(root)
    check([files['public'],files['documents']]==originals==[tree(public),tree(private)] and snapshot()==before)
    versions=json.loads((work/'versions').read_text())+[sql('SELECT VERSION()').decode().strip()]
    manifest.write_text(json.dumps(dict(format=1,mode=mode,sha=sha,versions=versions,files=files,db=before),sort_keys=True))
    print('seal',info(manifest)[1])
    print('PASS bytes dump public private manifest',files['db'][0],*[sum(x[0] for x in group.values()) for group in originals],manifest.stat().st_size)
else:
    seal=os.environ['SEAL']
    validate(root,(public,private),seal)
    negatives(seal)
    m=validate(root,(public,private),seal)
    with (root/'db.sql').open('rb') as stream:
        subprocess.run(db,stdin=stream,check=True)
    for name,dest in [('public',public),('documents',private)]:
        shutil.copytree(root/name,dest,dirs_exist_ok=True)
        check(tree(dest)==m['files'][name])
    verify_storage(db,mode)
    order_negatives(seal)
    actual=snapshot()
    check(actual['tables']==m['db']['tables'])
    check(actual['schema']==m['db']['schema'])
    check(payload(root)==m['files'])
    print('PASS before bootstrap tables rows',len(actual['tables']),sum(r[0] for r in actual['tables'].values()))
print('PASS copy phase milliseconds',round((time.monotonic()-start)*1000))
