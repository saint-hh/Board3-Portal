"""Anhaenge, Tablet-Einstellung, Export und Kalender"""
from pw import *
reset()
for k,v in dict(board3_mobile_nav=1,board3_show_all_pages=2,board3_show_all_side=2,board3_mobile_post=1).items(): cfg(k,v)
pg=ctx(w=1300); login(pg); a=ACP(pg)
tz=sql("select user_timezone from phpbb_users where username='Demo'"); print(tz, sql("select config_value from phpbb_config where config_name='board_timezone'"))
# Anhaenge
for m,i in(('news',13),('announcements',12)):
    k=f'board3_{m}_attachments_{i}'; get=lambda: sql(f"select config_value from phpbb_config where config_name='{k}'")
    a.go(f'mode=config&module_id={i}'); ok(m+': alle',pg.locator(f'[name="{k}"][value="1"]').is_checked() and pg.input_value(f'[name="{k}_limit"]')=='0')
    pg.fill(f'[name="{k}_limit"]','3'); a.save(); ok('hoechstens 3',get()=='3',get())
    a.go(f'mode=config&module_id={i}'); ok('Anzeige 3',pg.input_value(f'[name="{k}_limit"]')=='3'); pg.check(f'[name="{k}"][value="0"]'); a.save(); ok('keine',get()=='0',get())
    a.go(f'mode=config&module_id={i}'); ok('Anzeige nein',pg.locator(f'[name="{k}"][value="0"]').is_checked()); pg.check(f'[name="{k}"][value="1"]'); a.save(); ok('wieder alle',get()=='-1',get())
a.go('mode=config&module_id=13'); pg.screenshot(path=TMP+'/a1.png',full_page=True)
# Allgemeine Einstellungen speichern
a.go('mode=config'); ok('Tablet-Einstellung',pg.locator('[name="config[board3_mobile_tablet]"]').count()==2); a.save(); pg.screenshot(path=TMP+'/a2.png',full_page=True)
a.go('mode=config'); pg.check('[name="config[board3_mobile_tablet]"][value="0"]'); a.save(); ok('gespeichert',sql("select config_value from phpbb_config where config_name='board3_mobile_tablet'")=='0'); 
t=dev(820,1180,IPAD); t.goto(B+'/index.php'); ok('Tablet ohne Leiste',not t.locator('.portal-bar').is_visible()); ph=dev(390,844,IPH); ph.goto(B+'/index.php'); ok('Handy mit Leiste',ph.locator('.portal-bar').is_visible())
sql("update phpbb_config set config_value=1 where config_name='board3_mobile_tablet'"); cc()
# aufklappbare Abschnitte
a.go('mode=modules'); d=pg.locator('details.portal-tool'); pg.evaluate("document.querySelectorAll('details').forEach(d=>d.open=false)"); ok('vier Abschnitte zu',d.count()==4 and not pg.locator('#export_module').is_visible(),d.count()); pg.screenshot(path=TMP+'/a3.png',full_page=True); d.nth(0).locator('summary').click(); ok('aufgeklappt',pg.locator('#export_module').is_visible())
time.sleep(1.2)
with pg.expect_download() as dl: pg.click('[name=export]')
dl.value.save_as(TMP+'/exp.json'); a.go('mode=modules'); pg.evaluate("document.querySelectorAll('details').forEach(d=>d.open=false)"); d.nth(1).locator('summary').click(); pg.select_option('#import_column','left'); pg.set_input_files('#import_file',TMP+'/exp.json'); time.sleep(1.1); pg.click('[name=import]'); t=pg.inner_text('#main'); ok('Import','imported' in t,t[:200])
a.go('mode=modules&view=mobile'); print('  ',pg.inner_text('#main').split('\n')[3:9]); pg.screenshot(path=TMP+'/a4.png',full_page=True)
c=pg.context.browser.new_context(viewport={'width':390,'height':844},storage_state=pg.context.storage_state(),has_touch=True); q=c.new_page(); q.goto(pg.url.split('&i=')[0].split('?')[0]+f'?sid={a.sid}&i=-board3-portal-acp-portal_module&mode=modules'); s=q.evaluate("[...document.querySelectorAll('.portal-column-toggle')].map(e=>[getComputedStyle(e).textTransform,getComputedStyle(e).fontSize])"); ok('Titel der Spalten auf dem Handy',s and all(x==['none','14px'] for x in s),s); q.screenshot(path=TMP+'/a5.png',full_page=True)
# Kalender
i=18; ev=lambda: sql(f"select config_value from phpbb_config_text where config_name='board3_calendar_events_{i}'") or sql(f"select config_value from phpbb_config where config_name like 'board3_calendar_events%'")
import datetime as D
now=D.datetime.now(); day=lambda n:(now+D.timedelta(days=n)).strftime('%Y-%m-%d')
def add(title,s,e,allday=False):
    a.go(f'mode=config&module_id={i}'); pg.locator('input[name=add], a:has-text("Add")').first.click(); pg.wait_for_selector('[name=event_title]'); pg.fill('[name=event_title]',title); pg.fill('[name=event_start_date]',s); 
    if allday: pg.check('[name=event_all_day][value="1"]') if pg.locator('[name=event_all_day][value="1"]').count() else pg.check('[name=event_all_day]')
    else: pg.fill('[name=event_end_date]',e)
    time.sleep(1.1); pg.click('[name=save], [type=submit]'); php(pg); return pg.inner_text('#main')
for x in(('Heute letzter Tag',day(-2),day(0)),('Drei Tage',day(1),day(3)),('Mit Zeit',day(1)+' 10:00',day(1)+' 12:00'),('Bis Ende',day(1)+' 10:00',day(2))):
    try: r=add(*x); ok('Termin '+x[0],'updated' in r.lower() or 'success' in r.lower() or 'added' in r.lower(),r[:200])
    except Exception as e: ok('Termin '+x[0],False,str(e)[:300]+pg.inner_text('#main')[:300])
r=add('Vorbei',day(-3),day(-1)); ok('vergangener Termin abgelehnt','needs to be in the future' in r,r[:200])
p2=ctx(w=1300); login(p2); p2.goto(B+'/app.php/portal'); e=p2.locator('.portal-calendar-event'); print([x.replace('\n',' | ') for x in e.all_inner_texts()]); php(p2)
ok('Heute noch da','Heute letzter Tag' in p2.inner_text('#portal-body'))
a.go(f'mode=config&module_id={i}'); print(pg.inner_text('#main')[-900:])
print(R,errs[:6])
sys.exit(1 if R[1] else 0)
