"""Isolated HTTP integration test; never contacts production.
Usage: python3 tests/postmo-migration-http.py /path/to/php
"""
import http.client, pathlib, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse

module = pathlib.Path(__file__).resolve().parents[1] / 'public' / 'postmo-migration'
php = str(pathlib.Path(sys.argv[1]).resolve()) if len(sys.argv)>1 else 'php'
with tempfile.TemporaryDirectory(prefix='postmo-http-') as tmp:
    root=pathlib.Path(tmp); public=root/'public'; config=root/'config'
    config.mkdir(); public.mkdir(); shutil.copytree(module,public/module.name)
    (config/'config.php').write_text("<?php session_start();",encoding='utf-8')
    (config/'auth.php').write_text("""<?php
function isAdmin(){return ($_SESSION['role']??'')==='admin';}
function getCurrentUser(){return ['role'=>$_SESSION['database_role']??''];}
function extendSession(){}
""",encoding='utf-8')
    (config/'database.php').write_text("""<?php
class FakeRows extends PDOStatement {
    public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args): array {
        return [['id'=>192,'title'=>'Автор','updated_at'=>'2025-01-01','noindex'=>0],['id'=>193,'title'=>'Текст','updated_at'=>'2025-01-02','noindex'=>0]];
    }
}
class FakeDB extends PDO {
    public function __construct(){}
    public function query(string $query, ?int $fetchMode=null, mixed ...$fetchModeArgs): PDOStatement|false {return new FakeRows();}
}
$pdo=new FakeDB();
""",encoding='utf-8')
    legacy="""<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
echo 'OLD ARTICLE';
"""
    for name in ['article.php','generate_sitemap.php']:(public/name).write_text(legacy)
    (public/'sitemap.xml').write_text('<old/>')
    (public/'fixture-login.php').write_text("""<?php
session_start(); $_SESSION['role']=$_GET['role']??'admin'; $_SESSION['database_role']=$_GET['db']??'admin'; echo 'ok';
""")
    with socket.socket() as s:s.bind(('127.0.0.1',0)); port=s.getsockname()[1]
    proc=subprocess.Popen([php,'-d','session.save_path='+str(root),'-S',f'127.0.0.1:{port}','-t',str(public)],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
    cookies={}
    def request(path, body=None, identity='admin', method=None):
        conn=http.client.HTTPConnection('127.0.0.1',port,timeout=4)
        headers={'Cookie':cookies.get(identity,'')}
        if body is not None: headers['Content-Type']='application/x-www-form-urlencoded'; body=urllib.parse.urlencode(body)
        conn.request(method or ('POST' if body is not None else 'GET'),path,body,headers)
        r=conn.getresponse(); data=r.read().decode(); hs=dict(r.getheaders()); conn.close()
        if 'Set-Cookie' in hs:cookies[identity]=hs['Set-Cookie'].split(';')[0]
        return r.status,hs,data
    def check(ok,name):
        assert ok,name
        print('PASS HTTP:',name)
    try:
        for _ in range(50):
            try: request('/article.php?id=192'); break
            except OSError: time.sleep(.1)
        panel='/postmo-migration/index.php'
        check(request(panel,identity='guest')[0]==403,'anonymous rejected')
        request('/fixture-login.php?role=reader',identity='reader')
        check(request(panel,identity='reader')[0]==403,'reader rejected')
        request('/fixture-login.php?role=admin&db=reader',identity='demoted')
        check(request(panel,identity='demoted')[0]==403,'demoted administrator rejected')
        request('/fixture-login.php')
        status,_,html=request(panel)
        check(status==200 and 'Установка модуля' in html,'admin setup loads')
        token=re.search(r'name="csrf" value="([a-f0-9]+)"',html).group(1)
        check(request(panel,{'action':'install','confirm':'yes','csrf':'wrong'})[0]==403,'CSRF rejected')
        check(request(panel,{'action':'install','confirm':'yes','csrf':token})[0]==303,'install POST')
        check(request(panel)[0]==200,'admin table renders')
        check(request('/article.php?id=192')[2]=='OLD ARTICLE','unmapped legacy article')
        check(request(panel,{'action':'save','csrf':token,'id':192,'url':'https://postmo.space/avtor','enabled':'yes'})[0]==303,'save active')
        status,headers,_=request('/article.php?id=192')
        check(status==301 and headers.get('Location')=='https://postmo.space/avtor','GET is real HTTP 301')
        check(request('/article.php?id=192',method='HEAD')[0]==301,'HEAD is HTTP 301')
        check(request('/article.php?id=192',{})[0]==200,'POST not redirected')
        check(request('/article.php?id=193')[0]==200,'other article still HTTP 200')
        check('id=192' not in request('/sitemap.xml')[2] and 'id=193' in request('/generate_sitemap.php')[2],'static and generator sitemap')
        check(request(panel,{'action':'save','csrf':token,'id':192,'url':'https://postmo.space/avtor'})[0]==303,'disable POST')
        check(request('/article.php?id=192')[0]==200 and 'id=192' in request('/sitemap.xml')[2],'disabled returns article and sitemap')
        check(request(panel,{'action':'export','csrf':token})[1]['Content-Type'].startswith('application/json'),'authorized export')
        check(request(panel,{'action':'uninstall','confirm':'yes','csrf':token})[0]==303,'uninstall POST')
        check((public/'article.php').read_text()==legacy and (public/'generate_sitemap.php').read_text()==legacy,'original source restored')
    finally:
        proc.terminate(); proc.wait(timeout=5)
