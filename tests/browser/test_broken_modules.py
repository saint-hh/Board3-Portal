"""Defekte Module duerfen weder Portal noch Board stoeren"""
from pw import *
reset()
import shutil
SRC=HERE+'/fixtures/portalexample'; E=BOARD+'/ext/board3/portalexample'
def fresh():
    shutil.rmtree(E,ignore_errors=True); shutil.copytree(SRC,E)
clr=clear
def cli(*a): return subprocess.run(['php','bin/phpbbcli.php',*a],cwd=BOARD,capture_output=True,text=True).stdout
reset(); clr(); fresh(); print(cli('extension:enable','board3/portalexample').strip()[-60:]); clr()
sql("update phpbb_config set config_value=1 where config_name='board3_show_all_pages'"); sql("update phpbb_config set config_value=2 where config_name='board3_show_all_side'"); cc()
pg=ctx(w=1300); ok('login',login(pg)); a=ACP(pg)
for col in('center','left'):
    ok('hinzufuegen '+col,'success' in a.add(col,r'\board3\portalexample\modules\example').lower())
ids=sql("select module_id from phpbb_portal_modules where module_classname like '%example'").split(); print(ids)
M=E+'/modules/example.php'; C=E+'/styles/prosilver/template/example_center.html'; S=E+'/styles/prosilver/template/example_side.html'
def sub(f,x,y,n=1):
    s=open(f).read(); assert x in s,(f,x); open(f,'w').write(s.replace(x,y,n))
F={
 'ok':lambda:None,
 'syntax':lambda:sub(M,'\nclass ',"\n$x = 'a' |> strtoupper(...);\nclass "),
 'klasse fehlt':lambda:sub(M,'class example extends','class beispiel extends'),
 'konstruktor':lambda:sub(M,'		$this->config = $config;',"		throw new \\RuntimeException('Boese');"),
 'anzeige':lambda:sub(M,'	protected function assign($module_id)\n	{','	protected function assign($module_id)\n	{\n		$x = null; $x->foo();'),
 'sql':lambda:sub(M,'	protected function assign($module_id)\n	{','	protected function assign($module_id)\n	{\n		global $db; $r = $db->sql_query("SELECT quatsch FROM gibtesnicht"); $db->sql_fetchrow($r);'),
 'template':lambda:(sub(C,'{{','{% if %}{{'),sub(S,'{{','{% if %}{{')),
 'template fehlt':lambda:(os.remove(C),os.remove(S)),
 'sprachdatei':lambda:[sub(E+f'/language/{l}/example.php','<?php',"<?php\nthrow new \\Exception('Sprache');") for l in('en','de')],
 'name':lambda:sub(M,'	public function get_template_acp',"	public function get_name()\n	{\n		throw new \\LogicException('Name');\n	}\n\n	public function get_template_acp"),
 'acp':lambda:sub(M,"		return [\n			'title'","		intdiv(1, 0);\n		return [\n			'title'"),
}
for n,f in F.items():
    fresh(); f(); clr(); sql("delete from phpbb_log where log_operation='LOG_PORTAL_MODULE_ERROR'")
    g=ctx(w=1300); before=len(errs)
    for u,sel in(('/index.php','#portal-left, .portal-column-left, [data-module-id]'),('/app.php/portal','[data-module-id]')):
        r=g.goto(B+u); t=g.content(); mods=g.locator('[data-module-id]').count(); has=g.locator('[data-module-id="%s"], [data-module-id="%s"]'%tuple(ids)).count()
        want = n in('ok','name','acp')
        ok(f'{n}: {u}',r.status==200 and mods>(5 if 'portal' in u else 3) and (has>0)==want and not php(g),(r.status,mods,has,re.sub('<[^>]+>',' ',t)[:300]))
    a.go('mode=modules'); t=pg.inner_text('#main')
    ok(f'{n}: ACP Uebersicht',pg.locator('.portal-module-row').count()>20 and pg.locator('.portal-module-unavailable').count()==(2 if n in('syntax','klasse fehlt','konstruktor','sprachdatei') else 0),(pg.locator('.portal-module-row').count(),pg.locator('.portal-module-unavailable').count(),t[:200]))
    a.go('mode=config&module_id='+ids[0]); t=pg.inner_text('body'); ok(f'{n}: ACP Einstellungen',('Fatal' not in t) and len(t)>100 and (('Back' in t) or pg.locator('#submit').count()>0),t[:300])
    a.go('mode=modules'); pg.click('[name="add[center]"]'); pg.wait_for_selector('[name=module_classname]',timeout=9000); o=pg.locator('[name=module_classname] option').count(); ok(f'{n}: ACP hinzufuegen',o>10,(o,pg.inner_text('body')[:200]))
    l=sql("select count(*) from phpbb_log where log_operation='LOG_PORTAL_MODULE_ERROR'"); ok(f'{n}: Log',(int(l)>0)==(n!='ok') and int(l)<=3,l)
    if n in('syntax','sql'): print('   ',sql("select log_data from phpbb_log where log_operation='LOG_PORTAL_MODULE_ERROR' limit 1")[:260])
    errs[before:]=[e for e in errs[before:] if e[0] not in(503,500) ]
# loeschen: defekt und Fehler beim Deinstallieren
def loesch(i):
    a.go('mode=modules'); u=pg.locator(f'[data-module-id="{i}"] .portal-action-delete a').get_attribute('href'); pg.goto(B+'/adm/'+u.lstrip('./')); time.sleep(1.1); pg.click('[name=confirm]'); php(pg); return pg.inner_text('#main')
fresh(); F['syntax'](); clr(); r=loesch(ids[0])
ok('defektes Modul loeschen',sql("select count(*) from phpbb_portal_modules where module_id="+ids[0])=='0' and sql(f"select count(*) from phpbb_config where config_name like 'board3\\_example\\_%\\_{ids[0]}'")=='0',r[:200])
fresh(); sub(M,"		$this->config->delete('board3_example_text_'","		throw new \\Exception('x');\n		$this->config->delete('board3_example_text_'"); clr(); r=loesch(ids[1])
ok('Fehler beim Deinstallieren',sql("select count(*) from phpbb_portal_modules where module_id="+ids[1])=='0' and sql("select count(*) from phpbb_config where config_name like 'board3\\_example\\_%'")=='0',r[:200])
fresh(); clr(); cli('extension:disable','board3/portalexample'); shutil.rmtree(E); reset(); clr()
print(R,errs[:6])
sys.exit(1 if R[1] else 0)
