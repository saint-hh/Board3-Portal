"""Helfer fuer die Browser-Tests, siehe README.md in diesem Ordner."""
import subprocess,re,time,sys,os
from playwright.sync_api import sync_playwright
HERE=os.path.dirname(os.path.abspath(__file__))
BOARD=os.environ.get('B3P_BOARD',HERE+'/.board')
DB=os.environ.get('B3P_DB','b3p_test')
B='http://127.0.0.1:'+os.environ.get('B3P_PORT','8098')
TMP=HERE+'/.board/shots'; os.makedirs(TMP,exist_ok=True)
def sql(q):
    r=subprocess.run(['mariadb',DB,'-N','-e',q],capture_output=True,text=True)
    if r.stderr: print('SQL',r.stderr[:300])
    return r.stdout.strip()
def cc():
    import glob
    for f in glob.glob(BOARD+'/cache/production/data_*')+glob.glob(BOARD+'/cache/production/sql_*'):
        try: os.remove(f)
        except OSError: pass
def clear():
    import shutil
    for _ in range(3): shutil.rmtree(BOARD+'/cache/production',ignore_errors=True)
def cfg(k,v): sql("update phpbb_config set config_value='%s' where config_name='%s'"%(v,k)); cc()
def reset(): subprocess.run(f'gzip -dc "{HERE}/fixtures/demo.sql.gz" | mariadb {DB}',shell=True,check=True); clear()
R=[0,0]
def ok(n,c,x=''):
    R[0 if c else 1]+=1; print(('ok   ' if c else 'FAIL '),n,'' if c else str(x)[:300])
p=sync_playwright().start(); br=p.chromium.launch()
errs=[]
def ctx(**k):
    c=br.new_context(viewport={'width':k.pop('w',1300),'height':900},**k); c.set_default_timeout(15000)
    pg=c.new_page(); pg.on('pageerror',lambda e:errs.append(('js',pg.url,str(e))))
    pg.on('response',lambda r: errs.append((r.status,r.url)) if r.status>=400 and '/ext/' not in r.url[-0:] else None)
    return pg
def php(pg):
    t=pg.content(); m=re.findall(r'(PHP (?:Warning|Notice|Deprecated)[^\n]{0,250}|Fatal error[^\n]{0,250}|SQL ERROR[^\n]{0,300}|Uncaught[^\n]{0,250}|Twig\\[^\n]{0,200})',t); 
    if m: errs.append(('php',pg.url,re.sub('<[^>]+>','',m[0])))
    return m
def login(pg,u='Demo',pw='adminadmin1'):
    pg.goto(B+'/ucp.php?mode=login'); pg.fill('#username',u) if pg.locator('#username').count() else None
    pg.fill('#password',pw); time.sleep(1.1); pg.click('input[name=login]')
    try: pg.wait_for_selector('a[href*="mode=logout"]',state='attached',timeout=8000); pg.wait_for_load_state()
    except Exception: return False
    return True
class ACP:
    def __init__(s,pg):
        s.pg=pg; pg.goto(B+'/index.php'); u=pg.locator('a[href*="adm/index.php"]').first.get_attribute('href'); pg.goto(B+'/'+u.lstrip('./')); pg.fill('input[type=password]','adminadmin1'); time.sleep(1.1); pg.click('input[name=login]'); pg.wait_for_url('**/adm/**'); s.sid=re.search(r'sid=(\w+)',pg.url)[1]
    def go(s,q): s.pg.goto(B+'/adm/index.php?sid=%s&i=-board3-portal-acp-portal_module&%s'%(s.sid,q)); s.pg.evaluate("document.querySelectorAll('details').forEach(d=>d.open=true)"); php(s.pg)
    def save(s): 
        time.sleep(1.1); s.pg.click('#submit'); php(s.pg); t=s.pg.inner_text('#main'); return t
    def add(s,col,cls):
        s.go('mode=modules'); s.pg.click(f'[name="add[{col}]"]'); s.pg.select_option('[name=module_classname]',cls); time.sleep(1.1); s.pg.click('[name=submit]'); php(s.pg); return s.pg.inner_text('#main')

# Geraete
IPAD='Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Safari/605.1.15'
IPH='Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1'
WIN='Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36'
def dev(w,h,ua,touch=True): 
    c=br.new_context(viewport={'width':w,'height':h},has_touch=touch,user_agent=ua); c.set_default_timeout(15000); pg=c.new_page()
    pg.on('pageerror',lambda e:errs.append(('js',pg.url,str(e)))); return pg
